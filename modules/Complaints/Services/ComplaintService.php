<?php

namespace Modules\Complaints\Services;

use App\Enums\Role;
use App\Enums\ScopeLevel;
use App\Models\School;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Modules\Complaints\Enums\ComplaintCategory;
use Modules\Complaints\Enums\ComplaintLevel;
use Modules\Complaints\Enums\ComplaintStatus;
use Modules\Complaints\Enums\UpdateType;
use Modules\Complaints\Models\Complaint;
use Modules\Complaints\Models\ComplaintUpdate;
use Modules\Complaints\Notifications\ComplaintUpdated;

/**
 * Everything that changes a complaint goes through here, so each change lands
 * on its thread (complaint_updates), in the audit log, and with the people
 * who need to know.
 */
class ComplaintService
{
    /**
     * A school files a complaint. It starts with the level the school chose
     * (the chapter unless they asked for the state or the legal panel).
     *
     * @param  array{category: string, subject: string, description: string, desired_outcome?: ?string, urgent?: bool, level?: ?string}  $data
     * @param  list<UploadedFile>  $files
     */
    public function file(User $by, School $school, array $data, array $files = []): Complaint
    {
        $level = ComplaintLevel::tryFrom((string) ($data['level'] ?? '')) ?? ComplaintLevel::Chapter;

        if ($level === ComplaintLevel::National) {
            $level = ComplaintLevel::State; // schools go through their state first
        }

        $complaint = DB::transaction(function () use ($by, $school, $data, $files, $level) {
            $complaint = Complaint::query()->create([
                'reference' => $this->nextReference($school),
                'school_id' => $school->getKey(),
                'opened_by' => $by->getKey(),
                'category' => ComplaintCategory::from($data['category']),
                'subject' => trim($data['subject']),
                'description' => trim($data['description']),
                'desired_outcome' => $this->nullIfBlank($data['desired_outcome'] ?? null),
                'urgent' => (bool) ($data['urgent'] ?? false),
                'level' => $level,
                'status' => ComplaintStatus::Open,
                'last_activity_at' => now(),
            ]);

            $update = $this->record($complaint, UpdateType::Opened, $by, null, ['level' => $level->value]);
            $this->attach($update, $by, $files);

            activity('complaints')->performedOn($complaint)->causedBy($by)->event('opened')
                ->withProperties(['reference' => $complaint->reference, 'level' => $level->value, 'category' => $complaint->category->value])
                ->log("Complaint {$complaint->reference} filed");

            return $complaint;
        });

        $this->notify($this->handlersAt($complaint, $level), $complaint, 'opened', $by);

        return $complaint;
    }

    /**
     * A reply on the thread. The first answer from the association side starts
     * the clock on the complaint ("in progress"); an answer from the school to
     * a question puts it back with the handler.
     *
     * @param  list<UploadedFile>  $files
     */
    public function reply(Complaint $complaint, User $by, string $body, bool $fromSchool, array $files = []): ComplaintUpdate
    {
        if (! $complaint->isOpen()) {
            throw new DomainException(__('This complaint is closed. Reopen it to reply.'));
        }

        $update = DB::transaction(function () use ($complaint, $by, $body, $fromSchool, $files) {
            $update = $this->record($complaint, UpdateType::Reply, $by, trim($body), ['side' => $fromSchool ? 'school' : 'association']);
            $this->attach($update, $by, $files);

            $changes = ['last_activity_at' => now()];

            if (! $fromSchool) {
                $changes['first_response_at'] = $complaint->first_response_at ?? now();

                if ($complaint->status === ComplaintStatus::Open) {
                    $changes['status'] = ComplaintStatus::InProgress;
                }

                if ($complaint->handler_id === null && $complaint->level !== ComplaintLevel::Legal) {
                    $changes['handler_id'] = $by->getKey();
                }
            } elseif ($complaint->status === ComplaintStatus::AwaitingSchool) {
                $changes['status'] = ComplaintStatus::InProgress;
            }

            $complaint->forceFill($changes)->save();

            return $update;
        });

        $recipients = $fromSchool ? $this->workingSide($complaint) : $this->schoolSide($complaint);
        $this->notify($recipients, $complaint, 'reply', $by, $update);

        return $update;
    }

    /**
     * An internal note: seen by executives and the legal panel, never the school.
     *
     * @param  list<UploadedFile>  $files
     */
    public function note(Complaint $complaint, User $by, string $body, array $files = []): ComplaintUpdate
    {
        return DB::transaction(function () use ($complaint, $by, $body, $files) {
            $update = $this->record($complaint, UpdateType::Note, $by, trim($body), internal: true);
            $this->attach($update, $by, $files);
            $complaint->forceFill(['last_activity_at' => now()])->save();

            return $update;
        });
    }

    /**
     * Mark it in progress, or ask the school for something (waiting for school).
     */
    public function setStatus(Complaint $complaint, ComplaintStatus $to, User $by, ?string $message = null): Complaint
    {
        if (! in_array($to, [ComplaintStatus::InProgress, ComplaintStatus::AwaitingSchool], true)) {
            throw new DomainException(__('Use resolve or withdraw to close a complaint.'));
        }

        if (! $complaint->isOpen()) {
            throw new DomainException(__('This complaint is closed.'));
        }

        $from = $complaint->status;

        if ($from === $to && blank($message)) {
            return $complaint;
        }

        DB::transaction(function () use ($complaint, $to, $by, $message, $from) {
            $complaint->forceFill([
                'status' => $to,
                'first_response_at' => $complaint->first_response_at ?? now(),
                'last_activity_at' => now(),
            ])->save();

            $this->record($complaint, UpdateType::Status, $by, $this->nullIfBlank($message), ['from' => $from->value, 'to' => $to->value]);

            activity('complaints')->performedOn($complaint)->causedBy($by)->event('status_changed')
                ->withProperties(['from' => $from->value, 'to' => $to->value])
                ->log("Complaint {$complaint->reference} moved from {$from->value} to {$to->value}");
        });

        if ($to === ComplaintStatus::AwaitingSchool) {
            $this->notify($this->schoolSide($complaint), $complaint, 'awaiting_school', $by);
        }

        return $complaint;
    }

    /**
     * Send it up the ladder (chapter → state → national) or to the legal panel.
     * The new level starts fresh: status "new", nobody holding it yet.
     */
    public function escalate(Complaint $complaint, ComplaintLevel $to, User $by, string $reason, ?User $lawyer = null): Complaint
    {
        if (! $complaint->isOpen()) {
            throw new DomainException(__('This complaint is closed.'));
        }

        if ($to->rank() <= $complaint->level->rank()) {
            throw new DomainException(__('A complaint can only be escalated to a higher level.'));
        }

        if ($lawyer !== null && ($to !== ComplaintLevel::Legal || ! $lawyer->holdsRole(Role::LegalPanel))) {
            throw new DomainException(__(':name is not on the legal panel.', ['name' => $lawyer->name]));
        }

        $from = $complaint->level;

        DB::transaction(function () use ($complaint, $to, $by, $reason, $lawyer, $from) {
            $complaint->forceFill([
                'level' => $to,
                'status' => ComplaintStatus::Open,
                'handler_id' => null,
                'lawyer_id' => $lawyer?->getKey() ?? ($to === ComplaintLevel::Legal ? $complaint->lawyer_id : null),
                'escalated_at' => now(),
                'last_activity_at' => now(),
            ])->save();

            $this->record($complaint, UpdateType::Escalated, $by, trim($reason), [
                'from' => $from->value,
                'to' => $to->value,
                'lawyer_id' => $complaint->lawyer_id,
            ]);

            activity('complaints')->performedOn($complaint)->causedBy($by)->event('escalated')
                ->withProperties(['from' => $from->value, 'to' => $to->value, 'lawyer_id' => $complaint->lawyer_id])
                ->log("Complaint {$complaint->reference} escalated from {$from->value} to {$to->value}");
        });

        $complaint->unsetRelation('lawyer');

        $this->notify(
            $this->handlersAt($complaint, $to)->merge($this->schoolSide($complaint)),
            $complaint,
            'escalated',
            $by,
        );

        return $complaint;
    }

    /**
     * Put the complaint in a panel lawyer's hands (moving it to the legal panel if needed).
     */
    public function assignLawyer(Complaint $complaint, User $lawyer, User $by): Complaint
    {
        if (! $lawyer->holdsRole(Role::LegalPanel)) {
            throw new DomainException(__(':name is not on the legal panel.', ['name' => $lawyer->name]));
        }

        if ($complaint->level !== ComplaintLevel::Legal) {
            return $this->escalate($complaint, ComplaintLevel::Legal, $by, __('Passed to :name on the legal panel.', ['name' => $lawyer->name]), $lawyer);
        }

        if ($complaint->lawyer_id === $lawyer->getKey()) {
            return $complaint;
        }

        $previous = $complaint->lawyer_id;

        DB::transaction(function () use ($complaint, $lawyer, $by, $previous) {
            $complaint->forceFill(['lawyer_id' => $lawyer->getKey(), 'last_activity_at' => now()])->save();

            $this->record($complaint, UpdateType::Assigned, $by, null, [
                'lawyer_id' => $lawyer->getKey(),
                'name' => $lawyer->name,
                'previous_lawyer_id' => $previous,
            ]);

            activity('complaints')->performedOn($complaint)->causedBy($by)->event('lawyer_assigned')
                ->withProperties(['lawyer_id' => $lawyer->getKey(), 'previous_lawyer_id' => $previous])
                ->log("Complaint {$complaint->reference} assigned to {$lawyer->name}");
        });

        $this->notify(collect([$lawyer])->merge($this->schoolSide($complaint)), $complaint, 'lawyer', $by);

        return $complaint;
    }

    /** "Assign to me". */
    public function claim(Complaint $complaint, User $by): Complaint
    {
        DB::transaction(function () use ($complaint, $by) {
            $complaint->forceFill([
                'handler_id' => $by->getKey(),
                'status' => $complaint->status === ComplaintStatus::Open ? ComplaintStatus::InProgress : $complaint->status,
                'first_response_at' => $complaint->first_response_at ?? now(),
                'last_activity_at' => now(),
            ])->save();

            $this->record($complaint, UpdateType::Assigned, $by, null, ['handler_id' => $by->getKey(), 'name' => $by->name]);
        });

        $this->notify($this->schoolSide($complaint), $complaint, 'claimed', $by);

        return $complaint;
    }

    public function resolve(Complaint $complaint, User $by, string $resolution): Complaint
    {
        if (! $complaint->isOpen()) {
            return $complaint;
        }

        DB::transaction(function () use ($complaint, $by, $resolution) {
            $complaint->forceFill([
                'status' => ComplaintStatus::Resolved,
                'resolution' => trim($resolution),
                'resolved_at' => now(),
                'satisfied' => null,
                'first_response_at' => $complaint->first_response_at ?? now(),
                'last_activity_at' => now(),
            ])->save();

            $this->record($complaint, UpdateType::Resolved, $by, trim($resolution));

            activity('complaints')->performedOn($complaint)->causedBy($by)->event('resolved')
                ->withProperties(['level' => $complaint->level->value])
                ->log("Complaint {$complaint->reference} resolved");
        });

        $this->notify($this->schoolSide($complaint), $complaint, 'resolved', $by);

        return $complaint;
    }

    public function withdraw(Complaint $complaint, User $by, ?string $reason = null): Complaint
    {
        if (! $complaint->isOpen()) {
            return $complaint;
        }

        DB::transaction(function () use ($complaint, $by, $reason) {
            $complaint->forceFill(['status' => ComplaintStatus::Withdrawn, 'last_activity_at' => now()])->save();
            $this->record($complaint, UpdateType::Withdrawn, $by, $this->nullIfBlank($reason));

            activity('complaints')->performedOn($complaint)->causedBy($by)->event('withdrawn')
                ->log("Complaint {$complaint->reference} withdrawn");
        });

        $this->notify($this->workingSide($complaint), $complaint, 'withdrawn', $by);

        return $complaint;
    }

    public function reopen(Complaint $complaint, User $by, string $reason): Complaint
    {
        if (! $complaint->canBeReopened()) {
            throw new DomainException(__('This complaint can no longer be reopened. File a new one and mention :reference.', ['reference' => $complaint->reference]));
        }

        DB::transaction(function () use ($complaint, $by, $reason) {
            $complaint->forceFill([
                'status' => ComplaintStatus::InProgress,
                'resolved_at' => null,
                'satisfied' => null,
                'last_activity_at' => now(),
            ])->save();

            $this->record($complaint, UpdateType::Reopened, $by, trim($reason));

            activity('complaints')->performedOn($complaint)->causedBy($by)->event('reopened')
                ->log("Complaint {$complaint->reference} reopened");
        });

        $this->notify($this->workingSide($complaint), $complaint, 'reopened', $by);

        return $complaint;
    }

    /** The school says whether the outcome worked for them. */
    public function feedback(Complaint $complaint, User $by, bool $satisfied, ?string $comment = null): Complaint
    {
        DB::transaction(function () use ($complaint, $by, $satisfied, $comment) {
            $complaint->forceFill(['satisfied' => $satisfied])->save();
            $this->record($complaint, UpdateType::Feedback, $by, $this->nullIfBlank($comment), ['satisfied' => $satisfied]);
        });

        if (! $satisfied) {
            $this->notify($this->workingSide($complaint), $complaint, 'unsatisfied', $by);
        }

        return $complaint;
    }

    /**
     * Levels this person could send the complaint to from where it is now:
     * the next rung up and the legal panel; an executive above the current
     * level may also pull it straight up to their own level; the secretariat
     * may send it anywhere higher.
     *
     * @return list<ComplaintLevel>
     */
    public function escalationTargets(Complaint $complaint, ?Role $role): array
    {
        $current = $complaint->level;
        $above = collect($current->above());

        $targets = $role === Role::Secretariat
            ? $above
            : collect([$above->first(fn (ComplaintLevel $level) => $level !== ComplaintLevel::Legal), ComplaintLevel::Legal]);

        $mine = ComplaintLevel::forRole($role);

        if ($mine !== null && $mine !== ComplaintLevel::Legal && $mine->rank() > $current->rank()) {
            $targets->push($mine);
        }

        return $targets
            ->filter(fn (?ComplaintLevel $level) => $level !== null && $level->rank() > $current->rank())
            ->unique(fn (ComplaintLevel $level) => $level->value)
            ->sortBy(fn (ComplaintLevel $level) => $level->rank())
            ->values()
            ->all();
    }

    /**
     * People who work complaints at a level for this school.
     *
     * @return Collection<int, User>
     */
    public function handlersAt(Complaint $complaint, ComplaintLevel $level): Collection
    {
        $school = $complaint->school ?? School::withoutGlobalScopes()->find($complaint->school_id);

        $users = match ($level) {
            ComplaintLevel::Chapter => $school?->chapter_id
                ? User::query()->holdingRole(Role::ChapterExecutive, ScopeLevel::Chapter, (int) $school->chapter_id)->get()
                : collect(),
            ComplaintLevel::State => $school?->state_id
                ? User::query()->holdingRole(Role::StateExecutive, ScopeLevel::State, (int) $school->state_id)->get()
                : collect(),
            ComplaintLevel::National => User::query()->holdingRole(Role::NationalExecutive)->get()
                ->merge(User::query()->holdingRole(Role::Secretariat)->get()),
            // Without a lawyer yet, the secretariat picks one.
            ComplaintLevel::Legal => $complaint->lawyer_id
                ? User::query()->whereKey($complaint->lawyer_id)->get()
                : User::query()->holdingRole(Role::Secretariat)->get(),
        };

        return collect($users)->unique('id')->values();
    }

    /**
     * The school's people: whoever filed it and the school's proprietors.
     *
     * @return Collection<int, User>
     */
    public function schoolSide(Complaint $complaint): Collection
    {
        return collect([$complaint->opener])
            ->merge(User::query()->holdingRole(Role::Proprietor, ScopeLevel::School, $complaint->school_id)->get())
            ->filter()
            ->unique('id')
            ->values();
    }

    /**
     * Whoever is working it now: the named handler or lawyer, else everyone at the level.
     *
     * @return Collection<int, User>
     */
    public function workingSide(Complaint $complaint): Collection
    {
        if ($complaint->level === ComplaintLevel::Legal && $complaint->lawyer) {
            return collect([$complaint->lawyer]);
        }

        if ($complaint->level !== ComplaintLevel::Legal && $complaint->handler) {
            return collect([$complaint->handler]);
        }

        return $this->handlersAt($complaint, $complaint->level);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function record(Complaint $complaint, UpdateType $type, ?User $by, ?string $body = null, array $meta = [], bool $internal = false): ComplaintUpdate
    {
        return $complaint->updates()->create([
            'user_id' => $by?->getKey(),
            'type' => $type,
            'body' => $body,
            'internal' => $internal,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }

    /**
     * @param  list<UploadedFile>  $files
     */
    private function attach(ComplaintUpdate $update, User $by, array $files): void
    {
        foreach ($files as $file) {
            $update->addMedia($file)
                ->withCustomProperties(['uploaded_by' => $by->getKey()])
                ->toMediaCollection('files');
        }
    }

    /**
     * @param  iterable<int, ?User>  $recipients
     */
    private function notify(iterable $recipients, Complaint $complaint, string $event, User $by, ?ComplaintUpdate $update = null): void
    {
        $people = collect($recipients)
            ->filter(fn (?User $user) => $user !== null && $user->isNot($by))
            ->unique('id')
            ->values();

        if ($people->isEmpty()) {
            return;
        }

        $complaint->loadMissing('school');

        Notification::send($people, new ComplaintUpdated($complaint, $event, $by->name, $update?->body));
    }

    private function nextReference(School $school): string
    {
        $code = $school->state->code ?? 'NG';
        $prefix = sprintf('CMP-%s-%d-', $code, now()->year);

        $last = Complaint::query()
            ->where('reference', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('reference');

        $next = $last ? ((int) substr((string) $last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function nullIfBlank(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}
