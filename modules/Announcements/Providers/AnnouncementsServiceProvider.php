<?php

namespace Modules\Announcements\Providers;

use App\Enums\Role;
use App\Support\Modules\ModuleServiceProvider;
use App\Support\Navigation\Navigation;
use App\Support\Navigation\NavItem;
use App\Support\Notifications\NotificationPreferences;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Modules\Announcements\Http\Composers\HomeHighlights;
use Modules\Announcements\Models\Election;
use Modules\Announcements\Models\Event;
use Modules\Announcements\Models\JobApplication;
use Modules\Announcements\Models\JobListing;
use Modules\Announcements\Models\NewsPost;
use Modules\Announcements\Notifications\EventNotice;
use Modules\Announcements\Notifications\NewJobApplication;
use Modules\Announcements\Policies\ElectionPolicy;
use Modules\Announcements\Policies\EventPolicy;
use Modules\Announcements\Policies\JobListingPolicy;
use Modules\Announcements\Policies\NewsPostPolicy;

/**
 * News & updates, events/webinars, job board, plus (later) circulars,
 * RSVP/QR check-in, event agenda and minutes, elections, directory and benefits. Story: ANN-1.
 */
class AnnouncementsServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Announcements';

    private const EXECUTIVES = [Role::Secretariat, Role::NationalExecutive, Role::StateExecutive, Role::ChapterExecutive];

    protected function navigation(Navigation $navigation): void
    {
        $navigation
            ->add(new NavItem(
                key: 'news.manage',
                label: 'News',
                route: 'news.manage',
                icon: 'newspaper',
                roles: self::EXECUTIVES,
                order: 55,
                active: 'news.*',
                permission: 'announcements.send',
                mobile: false,
            ))
            ->add(new NavItem(
                key: 'events.manage',
                label: 'Events',
                route: 'events.manage',
                icon: 'calendar-days',
                roles: self::EXECUTIVES,
                order: 56,
                active: 'events.*',
                permission: 'events.manage',
                mobile: false,
            ))
            ->add(new NavItem(
                key: 'jobs.manage',
                label: 'Jobs',
                route: 'jobs.manage',
                icon: 'briefcase',
                // Schools post their own vacancies and review applicants.
                roles: [...self::EXECUTIVES, Role::Proprietor],
                order: 57,
                active: 'jobs.*',
                permission: 'jobs.manage',
                mobile: false,
            ))
            ->add(new NavItem(
                key: 'events.elections',
                label: 'Elections',
                route: 'elections.index',
                icon: 'vote',
                roles: self::EXECUTIVES,
                order: 59,
                active: 'elections.*',
                permission: 'events.manage',
                mobile: false,
            ))
            ->add(new NavItem(
                key: 'events.ballots',
                label: 'Elections',
                route: 'elections.index',
                icon: 'vote',
                roles: [Role::Proprietor],
                order: 59,
                active: 'elections.*',
                permission: 'elections.vote',
                mobile: false,
            ))
            ->add(new NavItem(
                key: 'announcements.directory',
                label: 'Member directory',
                route: 'directory.index',
                icon: 'contact',
                roles: [...self::EXECUTIVES, Role::Proprietor],
                order: 60,
                active: 'directory.*',
                permission: 'directory.view',
                mobile: false,
            ))
            ->add(new NavItem(
                key: 'announcements.benefits',
                label: 'Member benefits',
                route: 'benefits',
                icon: 'gift',
                roles: [...self::EXECUTIVES, Role::Proprietor, Role::Bursar, Role::Staff],
                order: 61,
                active: 'benefits',
                mobile: false,
            ));
    }

    protected function bootModule(): void
    {
        $this->app->make(NotificationPreferences::class)
            ->register(EventNotice::CATEGORY, 'Events', 'Cancellations, a place opening up on a waitlist, and check-in duties.', ['sms' => true, 'mail' => true], order: 15)
            ->register(NewJobApplication::CATEGORY, 'Job board', 'Someone applied for a role you posted.', ['sms' => false, 'mail' => true], order: 16);

        View::composer('announcements::home.highlights', HomeHighlights::class);

        Gate::policy(Event::class, EventPolicy::class);
        Gate::policy(Election::class, ElectionPolicy::class);
        Gate::policy(NewsPost::class, NewsPostPolicy::class);
        Gate::policy(JobListing::class, JobListingPolicy::class);

        // Applications are kept for a year after the role closes (NDPA), then removed with their CVs.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('model:prune', ['--model' => [JobApplication::class]])->dailyAt('03:15')->withoutOverlapping()->onOneServer();
        });
    }
}
