<?php

namespace Modules\Complaints\Http\Controllers;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;
use App\Support\Scope\ActiveContext;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Complaints\Enums\ComplaintCategory;
use Modules\Complaints\Enums\ComplaintLevel;
use Modules\Complaints\Enums\ComplaintStatus;
use Modules\Complaints\Models\Complaint;
use Modules\Complaints\Models\ComplaintUpdate;
use Modules\Complaints\Services\ComplaintService;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Complaints and requests for help from member schools: the school files and
 * follows them; chapter, state and national executives answer and escalate;
 * the legal panel takes the ones passed to it.
 */
class ComplaintController extends Controller
{
    public function __construct(private readonly ComplaintService $complaints) {}

    public function index(Request $request, ActiveContext $context): View
    {
        Gate::authorize('viewAny', Complaint::class);

        $schoolSide = $context->allows('complaints.file');
        $tabs = $schoolSide ? ['open', 'closed'] : ['action', 'open', 'closed'];
        $tab = in_array($request->query('tab'), $tabs, true) ? $request->query('tab') : $tabs[0];
        $search = trim((string) $request->query('q', ''));
        $category = ComplaintCategory::tryFrom((string) $request->query('category'));
        $level = ComplaintLevel::tryFrom((string) $request->query('level'));

        $visible = fn () => Complaint::query()->visibleTo($context);
        $needsUs = fn (Builder $q) => $this->needsAttention($q, $context);

        $complaints = $visible()
            ->when($tab === 'action', $needsUs)
            ->when($tab === 'open', fn ($q) => $q->open())
            ->when($tab === 'closed', fn ($q) => $q->closed())
            ->when($category, fn ($q) => $q->where('category', $category->value))
            ->when($level, fn ($q) => $q->where('level', $level->value))
            ->search($search)
            ->with(['school', 'opener', 'handler', 'lawyer'])
            ->withCount(['updates as replies_count' => fn ($q) => $q->where('type', 'reply')])
            ->orderByRaw("case when status in ('open', 'in_progress', 'awaiting_school') then 0 else 1 end")
            ->orderByDesc('urgent')
            ->orderByDesc('last_activity_at')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'action' => $schoolSide ? 0 : $visible()->where($needsUs)->count(),
            'open' => $visible()->open()->count(),
            'closed' => $visible()->closed()->count(),
        ];

        return view('complaints::index', [
            'complaints' => $complaints,
            'tab' => $tab,
            'tabs' => $tabs,
            'counts' => $counts,
            'search' => $search,
            'category' => $category,
            'level' => $level,
            'schoolSide' => $schoolSide,
            'canCreate' => Gate::allows('create', Complaint::class),
            'overdue' => $schoolSide ? 0 : $visible()->where('status', ComplaintStatus::Open->value)
                ->whereNull('first_response_at')
                ->where('created_at', '<', now()->subHours(Complaint::RESPONSE_HOURS))
                ->count(),
        ]);
    }

    public function create(ActiveContext $context): View
    {
        Gate::authorize('create', Complaint::class);

        $school = School::withoutGlobalScopes()->with(['chapter', 'state'])->findOrFail($context->schoolId());

        return view('complaints::create', [
            'school' => $school,
            'categories' => ComplaintCategory::cases(),
            'levels' => [ComplaintLevel::Chapter, ComplaintLevel::State, ComplaintLevel::Legal],
        ]);
    }

    public function store(Request $request, ActiveContext $context): RedirectResponse
    {
        Gate::authorize('create', Complaint::class);

        $validated = $request->validate([
            'category' => ['required', Rule::enum(ComplaintCategory::class)],
            'subject' => ['required', 'string', 'min:5', 'max:160'],
            'description' => ['required', 'string', 'min:20', 'max:8000'],
            'desired_outcome' => ['nullable', 'string', 'max:2000'],
            'level' => ['required', Rule::in([ComplaintLevel::Chapter->value, ComplaintLevel::State->value, ComplaintLevel::Legal->value])],
            'urgent' => ['nullable', 'boolean'],
            ...$this->fileRules(),
        ], [], [
            'description' => __('details'),
            'desired_outcome' => __('outcome'),
            'level' => __('who should handle it'),
        ]);

        $school = School::withoutGlobalScopes()->with('state')->findOrFail($context->schoolId());

        $complaint = $this->complaints->file($request->user(), $school, $validated, $request->file('files', []));

        return redirect()->route('complaints.show', $complaint)
            ->with('status', __('Complaint :reference filed. The :level have been told.', [
                'reference' => $complaint->reference,
                'level' => mb_strtolower($complaint->level->handlerLabel()),
            ]));
    }

    public function show(Request $request, Complaint $complaint, ActiveContext $context): View
    {
        Gate::authorize('view', $complaint);

        $complaint->load(['school.chapter', 'school.state', 'opener', 'handler', 'lawyer']);

        $internal = Gate::allows('viewInternal', $complaint);
        $updates = $complaint->updates()
            ->with(['author', 'media'])
            ->when(! $internal, fn ($q) => $q->where('internal', false))
            ->get();

        $canEscalate = Gate::allows('escalate', $complaint);
        $canAssign = Gate::allows('assignLawyer', $complaint);

        return view('complaints::show', [
            'complaint' => $complaint,
            'updates' => $updates,
            'schoolSide' => $context->allows('complaints.file'),
            'canHandle' => Gate::allows('handle', $complaint),
            'canReply' => Gate::allows('reply', $complaint),
            'canNote' => Gate::allows('note', $complaint),
            'canEscalate' => $canEscalate,
            'targets' => $canEscalate ? $this->complaints->escalationTargets($complaint, $context->role()) : [],
            'canAssign' => $canAssign,
            'lawyers' => $canAssign ? User::query()->holdingRole(Role::LegalPanel)->orderBy('name')->pluck('name', 'id') : collect(),
            'canClaim' => Gate::allows('claim', $complaint),
            'canWithdraw' => Gate::allows('withdraw', $complaint),
            'canReopen' => Gate::allows('reopen', $complaint),
            'canFeedback' => Gate::allows('feedback', $complaint),
        ]);
    }

    public function reply(Request $request, Complaint $complaint, ActiveContext $context): RedirectResponse
    {
        $internal = $request->boolean('internal');
        Gate::authorize($internal ? 'note' : 'reply', $complaint);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:8000'],
            ...$this->fileRules(),
        ], [], ['body' => __('message')]);

        $files = $request->file('files', []);

        try {
            $internal
                ? $this->complaints->note($complaint, $request->user(), $validated['body'], $files)
                : $this->complaints->reply($complaint, $request->user(), $validated['body'], $context->allows('complaints.file'), $files);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(route('complaints.show', $complaint).'#latest')
            ->with('status', $internal ? __('Internal note added.') : __('Reply sent.'));
    }

    public function status(Request $request, Complaint $complaint): RedirectResponse
    {
        Gate::authorize('handle', $complaint);

        $validated = $request->validate([
            'status' => ['required', Rule::in([ComplaintStatus::InProgress->value, ComplaintStatus::AwaitingSchool->value])],
            'message' => [Rule::requiredIf($request->input('status') === ComplaintStatus::AwaitingSchool->value), 'nullable', 'string', 'max:4000'],
        ], [
            'message.required' => __('Say what you need from the school.'),
        ]);

        try {
            $this->complaints->setStatus($complaint, ComplaintStatus::from($validated['status']), $request->user(), $validated['message'] ?? null);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', $validated['status'] === ComplaintStatus::AwaitingSchool->value
            ? __('The school has been asked for more information.')
            : __('Marked as in progress.'));
    }

    public function escalate(Request $request, Complaint $complaint, ActiveContext $context): RedirectResponse
    {
        Gate::authorize('escalate', $complaint);

        $targets = array_map(fn (ComplaintLevel $level) => $level->value, $this->complaints->escalationTargets($complaint, $context->role()));

        $validated = $request->validate([
            'level' => ['required', Rule::in($targets)],
            'reason' => ['required', 'string', 'min:10', 'max:4000'],
            'lawyer_id' => ['nullable', 'integer', 'exists:users,id'],
        ], [], ['level' => __('where to send it'), 'reason' => __('reason')]);

        $to = ComplaintLevel::from($validated['level']);
        $lawyer = $to === ComplaintLevel::Legal && filled($validated['lawyer_id'] ?? null) && Gate::allows('assignLawyer', $complaint)
            ? User::query()->findOrFail($validated['lawyer_id'])
            : null;

        try {
            $this->complaints->escalate($complaint, $to, $request->user(), $validated['reason'], $lawyer);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // The person may no longer see it (a school leader still does; a chapter executive still does in scope).
        return Gate::allows('view', $complaint->refresh())
            ? redirect()->route('complaints.show', $complaint)->with('status', __('Escalated to the :level.', ['level' => mb_strtolower($to->handlerLabel())]))
            : redirect()->route('complaints.index')->with('status', __('Escalated to the :level.', ['level' => mb_strtolower($to->handlerLabel())]));
    }

    public function assign(Request $request, Complaint $complaint): RedirectResponse
    {
        Gate::authorize('assignLawyer', $complaint);

        $validated = $request->validate(['lawyer_id' => ['required', 'integer', 'exists:users,id']], [], ['lawyer_id' => __('lawyer')]);

        try {
            $this->complaints->assignLawyer($complaint, User::query()->findOrFail($validated['lawyer_id']), $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('Passed to the lawyer.'));
    }

    public function claim(Request $request, Complaint $complaint): RedirectResponse
    {
        Gate::authorize('claim', $complaint);

        $this->complaints->claim($complaint, $request->user());

        return back()->with('status', __('You are now handling this complaint.'));
    }

    public function resolve(Request $request, Complaint $complaint): RedirectResponse
    {
        Gate::authorize('handle', $complaint);

        $validated = $request->validate(['resolution' => ['required', 'string', 'min:10', 'max:4000']], [], ['resolution' => __('outcome')]);

        $this->complaints->resolve($complaint, $request->user(), $validated['resolution']);

        return back()->with('status', __('Complaint resolved. The school can tell you whether it worked for them.'));
    }

    public function withdraw(Request $request, Complaint $complaint): RedirectResponse
    {
        Gate::authorize('withdraw', $complaint);

        $validated = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);

        $this->complaints->withdraw($complaint, $request->user(), $validated['reason'] ?? null);

        return back()->with('status', __('Complaint withdrawn.'));
    }

    public function reopen(Request $request, Complaint $complaint): RedirectResponse
    {
        Gate::authorize('reopen', $complaint);

        $validated = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:4000']], [], ['reason' => __('reason')]);

        try {
            $this->complaints->reopen($complaint, $request->user(), $validated['reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('Complaint reopened.'));
    }

    public function feedback(Request $request, Complaint $complaint): RedirectResponse
    {
        Gate::authorize('feedback', $complaint);

        $validated = $request->validate([
            'satisfied' => ['required', 'boolean'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->complaints->feedback($complaint, $request->user(), (bool) $validated['satisfied'], $validated['comment'] ?? null);

        return back()->with('status', __('Thank you. Your feedback was recorded.'));
    }

    public function file(Complaint $complaint, Media $media): BinaryFileResponse
    {
        Gate::authorize('view', $complaint);

        $update = $media->model;

        abort_unless(
            $update instanceof ComplaintUpdate && $update->complaint_id === $complaint->getKey(),
            404,
        );

        abort_if($update->internal && Gate::denies('viewInternal', $complaint), 404);

        return response()->download($media->getPath(), $media->file_name);
    }

    /**
     * Complaints waiting on the active role: at their level and not waiting
     * for the school. The secretariat also gets legal requests with no lawyer.
     *
     * @param  Builder<Complaint>  $query
     */
    private function needsAttention(Builder $query, ActiveContext $context): void
    {
        $query->whereIn('status', [ComplaintStatus::Open->value, ComplaintStatus::InProgress->value]);

        if ($context->is(Role::LegalPanel)) {
            return; // visibleTo already narrowed it to their files
        }

        $level = ComplaintLevel::forRole($context->role());

        $query->where(function (Builder $q) use ($level, $context) {
            $q->where('level', $level->value ?? '');

            if ($context->is(Role::Secretariat)) {
                $q->orWhere(fn (Builder $legal) => $legal->where('level', ComplaintLevel::Legal->value)->whereNull('lawyer_id'));
            }
        });
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function fileRules(): array
    {
        return [
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['file', 'max:'.ComplaintUpdate::FILE_MAX_KB, 'mimes:'.implode(',', ComplaintUpdate::FILE_MIMES)],
        ];
    }
}
