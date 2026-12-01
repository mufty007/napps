<?php

namespace Modules\Announcements\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Modules\Announcements\Models\JobApplication;

/**
 * What a job applicant hears, by SMS (and email when they gave one): the
 * application arrived, or the employer moved it on. Applicants usually have
 * no account, so this goes to the phone/email on the application
 * (Notification::route), with their private status link.
 */
class ApplicationUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    public const RECEIVED = 'received';

    public const STATUS = 'status';

    /** Termii: send on the transactional route, so DND numbers still get it. */
    public bool $transactional = true;

    public function __construct(
        public readonly JobApplication $application,
        public readonly string $kind = self::RECEIVED,
        public readonly ?string $note = null,
    ) {}

    /** Where to reach the applicant: the phone (and email) on the application. */
    public static function routesFor(JobApplication $application): AnonymousNotifiable
    {
        $notifiable = (new AnonymousNotifiable)->route('sms', $application->phone);

        if ($application->email) {
            $notifiable->route('mail', [$application->email => $application->name]);
        }

        return $notifiable;
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return array_values(array_intersect(['sms', 'mail'], array_keys($notifiable->routes)));
        }

        return ['sms'];
    }

    public function toSms(object $notifiable): string
    {
        $job = $this->application->job;

        $text = $this->kind === self::RECEIVED
            ? __(':napps: we got your application for :role at :employer (ref :ref). Track it: :url', [
                'napps' => config('napps.name'),
                'role' => Str::limit($job->title, 40),
                'employer' => Str::limit($job->employerName(), 40),
                'ref' => $this->application->reference,
                'url' => $this->application->statusUrl(),
            ])
            : __(':napps: :role at :employer – :status.', [
                'napps' => config('napps.name'),
                'role' => Str::limit($job->title, 40),
                'employer' => Str::limit($job->employerName(), 40),
                'status' => $this->application->statusLabel(),
            ]).($this->note ? ' '.Str::limit($this->note, 300) : '').' '.$this->application->statusUrl();

        return $text;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $job = $this->application->job;
        $mail = (new MailMessage)->greeting(__('Hello :name,', ['name' => Str::before($this->application->name, ' ')]));

        if ($this->kind === self::RECEIVED) {
            return $mail
                ->subject(__('Application received: :role', ['role' => $job->title]))
                ->line(__('Thank you for applying for :role at :employer.', ['role' => $job->title, 'employer' => $job->employerName()]))
                ->line(__('Your reference is :ref. The employer will review your application and contact you if they want to take it further.', ['ref' => $this->application->reference]))
                ->action(__('Track your application'), $this->application->statusUrl());
        }

        $mail->subject(__(':role: :status', ['role' => $job->title, 'status' => $this->application->statusLabel()]))
            ->line($this->application->applicantMessage());

        if ($this->note) {
            $mail->line(__('Message from :employer:', ['employer' => $job->employerName()]))->line($this->note);
        }

        return $mail->action(__('See your application'), $this->application->statusUrl());
    }
}
