<?php

namespace Modules\Complaints\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Modules\Complaints\Models\Complaint;

/**
 * Tells the people involved that a complaint was filed, answered, escalated
 * or closed. Always in-app; SMS for the moments that need action (a new or
 * escalated complaint, a question for the school, the outcome); email when
 * the person has one.
 */
class ComplaintUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    private const SMS_EVENTS = ['opened', 'escalated', 'awaiting_school', 'resolved', 'lawyer', 'unsatisfied'];

    public function __construct(
        public readonly Complaint $complaint,
        public readonly string $event,
        public readonly string $actor,
        public readonly ?string $excerpt = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (in_array($this->event, self::SMS_EVENTS, true) || $this->complaint->urgent) {
            $channels[] = 'sms';
        }

        if (filled($notifiable->email ?? null)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toSms(object $notifiable): string
    {
        return config('napps.name').': '.$this->message().' '.$this->url();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title().' · '.$this->complaint->reference)
            ->line($this->message());

        if (filled($this->excerpt)) {
            $mail->line('“'.Str::limit((string) $this->excerpt, 300).'”');
        }

        return $mail->action(__('Open the complaint'), $this->url());
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->message(),
            'url' => $this->url(),
            'icon' => 'message-square-warning',
        ];
    }

    private function title(): string
    {
        return match ($this->event) {
            'opened' => $this->complaint->urgent ? __('Urgent complaint from a school') : __('New complaint from a school'),
            'reply' => __('New reply on a complaint'),
            'awaiting_school' => __('A complaint needs your answer'),
            'escalated' => __('Complaint escalated'),
            'lawyer' => __('Complaint passed to a lawyer'),
            'claimed' => __('Someone is handling your complaint'),
            'resolved' => __('Complaint resolved'),
            'withdrawn' => __('Complaint withdrawn'),
            'reopened' => __('Complaint reopened'),
            'unsatisfied' => __('School not satisfied with the outcome'),
            default => __('Complaint updated'),
        };
    }

    private function message(): string
    {
        $c = $this->complaint;
        $school = $c->school->name ?? __('A school');
        $subject = Str::limit($c->subject, 60);
        $replacements = ['school' => $school, 'subject' => $subject, 'name' => $this->actor, 'level' => $c->level->handlerLabel(), 'reference' => $c->reference];

        return match ($this->event) {
            'opened' => __(':school filed :reference: “:subject”.', $replacements),
            'reply' => __(':name replied on :reference (“:subject”).', $replacements),
            'awaiting_school' => __(':name needs more information on :reference (“:subject”).', $replacements),
            'escalated' => __(':reference (“:subject”) from :school is now with the :level.', $replacements),
            'lawyer' => __(':reference (“:subject”) from :school is with a panel lawyer.', $replacements),
            'claimed' => __(':name is now handling :reference (“:subject”).', $replacements),
            'resolved' => __(':reference (“:subject”) was resolved. Tell us if it worked for you.', $replacements),
            'withdrawn' => __(':school withdrew :reference (“:subject”).', $replacements),
            'reopened' => __(':school reopened :reference (“:subject”).', $replacements),
            'unsatisfied' => __(':school is not satisfied with how :reference (“:subject”) was resolved.', $replacements),
            default => __(':reference was updated.', $replacements),
        };
    }

    private function url(): string
    {
        return route('complaints.show', $this->complaint);
    }
}
