<?php

namespace Modules\Complaints\Providers;

use App\Enums\Role;
use App\Support\Dashboard\DashboardWidgets;
use App\Support\Modules\ModuleServiceProvider;
use App\Support\Navigation\Navigation;
use App\Support\Navigation\NavItem;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Modules\Complaints\Models\Complaint;
use Modules\Complaints\Policies\ComplaintPolicy;
use Modules\Complaints\Support\ComplaintsWidget;

/**
 * Complaints and requests for help from member schools, escalated chapter →
 * state → national, or passed to the legal panel.
 */
class ComplaintsServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Complaints';

    protected function navigation(Navigation $navigation): void
    {
        $navigation->add(new NavItem(
            key: 'complaints',
            label: 'Complaints',
            route: 'complaints.index',
            icon: 'message-square-warning',
            roles: [
                Role::Secretariat,
                Role::NationalExecutive,
                Role::StateExecutive,
                Role::ChapterExecutive,
                Role::Proprietor,
                Role::Bursar,
                Role::Staff,
                Role::LegalPanel,
            ],
            order: 44,
            active: 'complaints.*',
            section: 'Association',
        ));
    }

    protected function bootModule(): void
    {
        Gate::policy(Complaint::class, ComplaintPolicy::class);

        $this->app->make(DashboardWidgets::class)
            ->add(['secretariat', 'executive'], 'complaints::widgets.inbox', order: 15, permission: 'complaints.handle')
            ->add('legal', 'complaints::widgets.inbox', order: 15)
            ->add('school', 'complaints::widgets.school', order: 45, permission: 'complaints.file');

        View::composer(['complaints::widgets.inbox', 'complaints::widgets.school'], ComplaintsWidget::class);
    }
}
