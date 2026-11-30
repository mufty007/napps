<?php

namespace Modules\Announcements\Notifications;

use App\Models\User;
use App\Support\Notifications\NotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Announcements\Models\Event;

/**
 * What attendees and helpers hear about an event: a place opened up for
 * them, the event was cancelled, or they were asked to help with check-in.
 * Always in-app; SMS and email follow the person's "Events" preferences.
 */
class EventNotice extends Notification implements ShouldQueue
{
    use Queueable;

    public const CATEGORY = 'events';

    public const SPOT_OPENED = 'spot_opened';

    public const CANCELLED = 'cancelled';

    public const HELPER_ADDED = 'helper_added';

    public function __construct(public readonly Event $event, public readonly string $kind) {}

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
            ->action(__('View the event'), $data['url']);
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        $when = $this->event->whenLabel();

        [$title, $body, $icon, $url] = match ($this->kind) {
            self::SPOT_OPENED => [
                __('A place opened up for you'),
                __('You are now going to :event (:when).', ['event' => $this->event->title, 'when' => $when]),
                'calendar-check',
                route('events.show', $this->event),
            ],
            self::CANCELLED => [
                __(':event is cancelled', ['event' => $this->event->title]),
                __(':event (:when) has been cancelled.', ['event' => $this->event->title, 'when' => $when])
                    .($this->event->cancellation_reason ? ' '.$this->event->cancellation_reason : ''),
                'calendar-x',
                route('events.show', $this->event),
            ],
            default => [
                __('You are helping with check-in'),
                __('You can check people in at :event (:when).', ['event' => $this->event->title, 'when' => $when]),
                'scan-line',
                route('events.desk', $this->event),
            ],
        };

        return ['title' => $title, 'body' => $body, 'url' => $url, 'icon' => $icon];
    }
}
