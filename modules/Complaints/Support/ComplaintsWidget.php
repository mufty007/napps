<?php

namespace Modules\Complaints\Support;

use App\Enums\Role;
use App\Support\Scope\ActiveContext;
use Illuminate\View\View;
use Modules\Complaints\Enums\ComplaintLevel;
use Modules\Complaints\Enums\ComplaintStatus;
use Modules\Complaints\Models\Complaint;

/**
 * Feeds the dashboard cards: the executive / legal inbox and the school's own list.
 */
class ComplaintsWidget
{
    public function __construct(private readonly ActiveContext $context) {}

    public function compose(View $view): void
    {
        $visible = fn () => Complaint::query()->visibleTo($this->context);
        $level = ComplaintLevel::forRole($this->context->role());

        $waiting = $visible()
            ->whereIn('status', [ComplaintStatus::Open->value, ComplaintStatus::InProgress->value])
            ->when($level !== null && ! $this->context->is(Role::LegalPanel), fn ($q) => $q->where(function ($q) use ($level) {
                $q->where('level', $level->value);

                if ($this->context->is(Role::Secretariat)) {
                    $q->orWhere(fn ($legal) => $legal->where('level', ComplaintLevel::Legal->value)->whereNull('lawyer_id'));
                }
            }));

        $view->with('complaintsOverview', [
            'waiting' => (clone $waiting)->count(),
            'urgent' => (clone $waiting)->where('urgent', true)->count(),
            'overdue' => (clone $waiting)->where('status', ComplaintStatus::Open->value)
                ->whereNull('first_response_at')
                ->where('created_at', '<', now()->subHours(Complaint::RESPONSE_HOURS))
                ->count(),
            'open' => $visible()->open()->count(),
            'resolved' => $visible()->where('status', ComplaintStatus::Resolved->value)->where('resolved_at', '>=', now()->subDays(30))->count(),
            'latest' => $visible()->open()->with('school')->orderByDesc('urgent')->orderByDesc('last_activity_at')->limit(4)->get(),
        ]);
    }
}
