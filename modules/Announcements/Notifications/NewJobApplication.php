<?php

namespace Modules\Announcements\Notifications;

use App\Models\User;
use App\Support\Notifications\NotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Announcements\Models\JobApplication;

/**
 * Tells whoever posted a job that someone applied. Always in-app; email and
 * SMS follow the person's "Job board" preferences.
 */
class NewJobApplication extends Notification implements ShouldQueue
{
    use Queueable;

    public const CATEGORY = 'jobs';

    public function __construct(public readonly JobApplication $application) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User
            ? app(NotificationPreferences::class)->channelsFor($notifiable, self::CATEGORY)
            : ['database'];
    }

    public function toSms(object $notifiable): string
    {
        $data = $this->toArray($notifiable);

        return config('napps.name').': '.$data['body'].' '.$data['url'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject($data['title'])
            ->line($data['body'])
            ->action(__('Review the application'), $data['url']);
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        $job = $this->application->job;

        return [
            'title' => __('New application: :role', ['role' => $job->title]),
            'body' => __(':name applied for :role.', ['name' => $this->application->name, 'role' => $job->title]),
            'url' => route('jobs.applicants.show', [$job, $this->application]),
            'icon' => 'user-round-plus',
        ];
    }
}
