@use('Modules\Complaints\Enums\ComplaintLevel')
@use('Modules\Complaints\Enums\ComplaintStatus')
@php
    $ladder = [ComplaintLevel::Chapter, ComplaintLevel::State, ComplaintLevel::National];
    $onLegal = $complaint->level === ComplaintLevel::Legal;
    $holder = $onLegal
        ? ($complaint->lawyer?->name ?? __('Waiting for the secretariat to pick a lawyer'))
        : ($complaint->handler?->name ?? __('Not yet picked up'));
    $responseTime = $complaint->first_response_at
        ? $complaint->created_at->diffForHumans($complaint->first_response_at, ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2])
        : null;
    $opened = $updates->first(fn ($u) => $u->type === \Modules\Complaints\Enums\UpdateType::Opened);
    $thread = $updates->reject(fn ($u) => $opened && $u->is($opened));
    $hasActions = $canHandle || $canClaim || $canEscalate || $canAssign || $canWithdraw || $canReopen;
@endphp

<x-layouts.app :title="$complaint->reference.' · '.$complaint->subject">
    <nav class="mb-3 flex flex-wrap items-center gap-1 text-sm text-muted" aria-label="{{ __('Breadcrumb') }}">
        <a href="{{ route('complaints.index') }}" class="inline-flex min-h-11 items-center gap-1.5 font-semibold hover:text-ink">
            <x-ui.icon name="arrow-left" size="size-4" /> {{ __('Complaints') }}
        </a>
        <span aria-hidden="true">/</span>
        <span class="font-medium tabular text-ink">{{ $complaint->reference }}</span>
    </nav>

    {{-- Title and the properties strip (Plane / Linear work-item pattern) --}}
    <header data-enter class="mb-6">
        <h1 class="text-[26px] font-bold leading-tight tracking-tight text-ink sm:text-[30px]">{{ $complaint->subject }}</h1>
        <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
            <x-ui.badge :tone="$complaint->status->tone()" dot class="!text-sm">{{ $complaint->status->label() }}</x-ui.badge>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 font-semibold text-ink ring-1 ring-line">
                <x-ui.icon :name="$complaint->level->icon()" size="size-4" class="text-brand-600" />{{ $complaint->level->handlerLabel() }}
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-muted ring-1 ring-line">
                <x-ui.icon :name="$complaint->category->icon()" size="size-4" />{{ $complaint->category->label() }}
            </span>
            @if ($complaint->urgent)
                <x-ui.badge tone="danger" class="!text-sm"><x-ui.icon name="siren" size="size-3.5" />{{ __('Urgent') }}</x-ui.badge>
            @endif
            @if ($complaint->isOverdue())
                <x-ui.badge tone="warning" class="!text-sm"><x-ui.icon name="clock-alert" size="size-3.5" />{{ __('Waiting over :hours h for a reply', ['hours' => \Modules\Complaints\Models\Complaint::RESPONSE_HOURS]) }}</x-ui.badge>
            @endif
        </div>
    </header>

    @if ($complaint->status === ComplaintStatus::AwaitingSchool && $schoolSide)
        <x-ui.alert tone="warning" :title="__('They need something from you')" class="mb-5">
            {{ __('Reply below with the information or files they asked for. The complaint goes back to them as soon as you answer.') }}
        </x-ui.alert>
    @endif

    @if ($canFeedback)
        <div class="mb-6 rounded-2xl border border-naija/25 bg-naija-50 p-5" x-data="{ choice: null }">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-semibold text-ink">{{ __('Did this solve your problem?') }}</p>
                    <p class="text-sm text-muted">{{ __('Your answer helps the association get better at helping schools.') }}</p>
                </div>
                <div class="flex gap-2">
                    <x-ui.button variant="secondary" icon="thumbs-up" x-on:click="choice = 1" x-bind:class="choice === 1 && '!border-naija !bg-white'">{{ __('Yes') }}</x-ui.button>
                    <x-ui.button variant="secondary" icon="thumbs-down" x-on:click="choice = 0" x-bind:class="choice === 0 && '!border-danger !bg-white'">{{ __('Not really') }}</x-ui.button>
                </div>
            </div>
            <form method="POST" action="{{ route('complaints.feedback', $complaint) }}" class="mt-4 space-y-3" x-show="choice !== null" x-cloak>
                @csrf
                <input type="hidden" name="satisfied" x-bind:value="choice">
                <label for="feedback-comment" class="block text-sm font-medium text-ink" x-text="choice === 1 ? @js(__('Anything you want to add? (optional)')) : @js(__('What is still wrong? (optional)'))"></label>
                <textarea id="feedback-comment" name="comment" rows="2" maxlength="2000" class="field bg-white"></textarea>
                <x-ui.button type="submit" variant="brand" size="sm">{{ __('Send feedback') }}</x-ui.button>
            </form>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        {{-- Conversation --}}
        <div class="min-w-0 space-y-6">
            {{-- The complaint itself --}}
            <article class="rounded-2xl border border-line bg-white">
                <header class="flex items-center gap-3 border-b border-line px-5 py-4">
                    <x-ui.avatar :user="$complaint->opener" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-ink">{{ $complaint->opener?->name }} <span class="font-normal text-muted">· {{ $complaint->school?->name }}</span></p>
                        <p class="text-xs text-muted"><time datetime="{{ $complaint->created_at->toIso8601String() }}">{{ $complaint->created_at->format('j M Y, g:i a') }}</time> · {{ $complaint->created_at->diffForHumans() }}</p>
                    </div>
                </header>
                <div class="space-y-5 px-5 py-5">
                    <div class="whitespace-pre-line text-[15px] leading-relaxed text-ink">{{ $complaint->description }}</div>
                    @if ($complaint->desired_outcome)
                        <div class="rounded-xl bg-surface p-4 ring-1 ring-line">
                            <p class="kicker !text-[11px]">{{ __('Outcome the school wants') }}</p>
                            <p class="mt-1.5 whitespace-pre-line text-sm text-ink">{{ $complaint->desired_outcome }}</p>
                        </div>
                    @endif
                    @if ($opened && $opened->media->isNotEmpty())
                        @include('complaints::partials.files', ['media' => $opened->media, 'complaint' => $complaint])
                    @endif
                </div>
            </article>

            {{-- Thread --}}
            <section aria-labelledby="activity-heading">
                <div class="mb-3 flex items-center justify-between">
                    <h2 id="activity-heading" class="text-base font-semibold text-ink">{{ __('Activity') }}</h2>
                    <span class="text-sm text-muted">{{ trans_choice(':count update|:count updates', $thread->count()) }}</span>
                </div>

                @if ($thread->isEmpty())
                    <p class="rounded-2xl border border-dashed border-line px-5 py-8 text-center text-sm text-muted">
                        {{ $schoolSide ? __('No reply yet. You will get an SMS when someone answers.') : __('No one has replied yet. Be the first to answer this school.') }}
                    </p>
                @else
                    <ol class="relative space-y-4 before:absolute before:bottom-2 before:left-[19px] before:top-2 before:w-px before:bg-line">
                        @foreach ($thread as $update)
                            @include('complaints::partials.update', ['update' => $update, 'complaint' => $complaint, 'last' => $loop->last])
                        @endforeach
                    </ol>
                @endif
                <span id="latest"></span>
            </section>

            {{-- Composer --}}
            @if ($canReply || $canNote)
                @php
                    $composerTabs = array_filter([
                        'reply' => $canReply ? ['label' => $schoolSide ? __('Reply') : __('Reply to school'), 'icon' => 'message-circle'] : null,
                        'note' => $canNote ? ['label' => __('Internal note'), 'icon' => 'lock-keyhole'] : null,
                    ]);
                @endphp
                <section class="rounded-2xl border border-line bg-white p-4 sm:p-5" aria-label="{{ __('Write a reply') }}">
                    <x-ui.tabs :tabs="$composerTabs" :active="array_key_first($composerTabs)" :label="__('Write')">
                        @foreach (array_keys($composerTabs) as $kind)
                            <x-ui.tab-panel :name="$kind">
                                <form method="POST" action="{{ route('complaints.reply', $complaint) }}" enctype="multipart/form-data" class="space-y-3" x-data="{ files: [] }">
                                    @csrf
                                    <input type="hidden" name="internal" value="{{ $kind === 'note' ? 1 : 0 }}">
                                    <label for="body-{{ $kind }}" class="sr-only">{{ $kind === 'note' ? __('Internal note') : __('Reply') }}</label>
                                    <textarea id="body-{{ $kind }}" name="body" rows="4" maxlength="8000" required
                                        @class(['field min-h-28', 'bg-gold-50/60 focus:bg-gold-50/60' => $kind === 'note', 'field-error' => $errors->has('body')])
                                        @error('body') aria-invalid="true" @enderror
                                        placeholder="{{ $kind === 'note' ? __('Only executives and the legal panel see notes. The school never does.') : ($schoolSide ? __('Add information, answer a question or share an update…') : __('Write to the school…')) }}">{{ old('body') }}</textarea>
                                    @error('body')<p class="text-sm font-medium text-danger">{{ $message }}</p>@enderror
                                    @error('files.*')<p class="text-sm font-medium text-danger">{{ $message }}</p>@enderror
                                    <ul class="flex flex-wrap gap-1.5" x-show="files.length" x-cloak>
                                        <template x-for="file in files" :key="file">
                                            <li class="inline-flex max-w-full items-center gap-1.5 rounded-full bg-chip px-2.5 py-1 text-xs text-ink"><x-ui.icon name="paperclip" size="size-3.5" /><span class="truncate" x-text="file"></span></li>
                                        </template>
                                    </ul>
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl px-3 text-sm font-semibold text-muted hover:bg-chip hover:text-ink has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-600">
                                            <x-ui.icon name="paperclip" size="size-4" />{{ __('Attach files') }}
                                            <input type="file" name="files[]" multiple accept=".pdf,.doc,.docx,image/jpeg,image/png,image/webp" class="sr-only"
                                                x-on:change="files = [...$event.target.files].map(f => f.name)">
                                        </label>
                                        <x-ui.button type="submit" :variant="$kind === 'note' ? 'primary' : 'brand'" :icon-right="$kind === 'note' ? 'lock-keyhole' : 'send-horizontal'">
                                            {{ $kind === 'note' ? __('Add note') : __('Send reply') }}
                                        </x-ui.button>
                                    </div>
                                </form>
                            </x-ui.tab-panel>
                        @endforeach
                    </x-ui.tabs>
                </section>
            @elseif (! $complaint->isOpen())
                <p class="flex items-center gap-2 rounded-2xl bg-chip px-5 py-4 text-sm text-muted">
                    <x-ui.icon name="lock-keyhole" size="size-4" />
                    {{ $complaint->status === ComplaintStatus::Withdrawn ? __('This complaint was withdrawn.') : __('This complaint is resolved.') }}
                    @if ($canReopen) {{ __('Not fixed after all? Reopen it from the panel.') }} @endif
                </p>
            @endif
        </div>

        {{-- Properties + actions --}}
        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <section class="rounded-2xl border border-line bg-white">
                <h2 class="border-b border-line px-5 py-3.5 text-sm font-semibold text-ink">{{ __('Escalation') }}</h2>
                <ol class="flex items-start justify-between gap-1 px-5 py-4" aria-label="{{ __('Escalation ladder') }}">
                    @foreach ($ladder as $step)
                        @php
                            $reached = ! $onLegal ? $step->rank() <= $complaint->level->rank() : true;
                            $current = $step === $complaint->level;
                        @endphp
                        <li class="flex min-w-0 flex-1 flex-col items-center gap-1.5 text-center" @if ($current) aria-current="step" @endif>
                            <span class="flex w-full items-center">
                                <span @class(['h-0.5 flex-1', 'bg-transparent' => $loop->first, 'bg-brand-600' => ! $loop->first && $reached, 'bg-line' => ! $loop->first && ! $reached])></span>
                                <span @class([
                                    'grid size-9 shrink-0 place-items-center rounded-full ring-4 ring-white',
                                    'bg-brand-600 text-white' => $current,
                                    'bg-brand-100 text-brand-700' => $reached && ! $current,
                                    'bg-chip text-placeholder' => ! $reached,
                                ])><x-ui.icon :name="$step->icon()" size="size-4" /></span>
                                <span @class(['h-0.5 flex-1', 'bg-transparent' => $loop->last, 'bg-brand-600' => ! $loop->last && ($onLegal || $step->rank() < $complaint->level->rank()), 'bg-line' => ! $loop->last && ! ($onLegal || $step->rank() < $complaint->level->rank())])></span>
                            </span>
                            <span @class(['text-xs font-semibold', 'text-ink' => $current, 'text-muted' => ! $current])>{{ $step->label() }}</span>
                        </li>
                    @endforeach
                </ol>
                <div @class(['mx-5 mb-4 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm', 'bg-brand-50 text-brand-800' => $onLegal, 'bg-surface text-muted ring-1 ring-line' => ! $onLegal])>
                    <x-ui.icon name="scale" size="size-4" />
                    <span>{{ $onLegal ? __('With the legal panel') : __('Legal panel available if needed') }}</span>
                </div>
            </section>

            <section class="rounded-2xl border border-line bg-white">
                <h2 class="border-b border-line px-5 py-3.5 text-sm font-semibold text-ink">{{ __('Details') }}</h2>
                <dl class="divide-y divide-line text-sm">
                    @foreach (array_filter([
                        [__('Reference'), $complaint->reference],
                        [__('School'), $complaint->school?->name],
                        [__('Chapter'), $complaint->school?->chapter?->name],
                        [$onLegal ? __('Lawyer') : __('Handled by'), $holder],
                        [__('Filed by'), $complaint->opener?->name],
                        [__('Filed'), $complaint->created_at->format('j M Y')],
                        [__('First reply'), $responseTime ? __('after :time', ['time' => $responseTime]) : __('Not yet')],
                        $complaint->escalated_at ? [__('Escalated'), $complaint->escalated_at->format('j M Y')] : null,
                        $complaint->resolved_at ? [__('Resolved'), $complaint->resolved_at->format('j M Y')] : null,
                        $complaint->satisfied !== null ? [__('School satisfied'), $complaint->satisfied ? __('Yes') : __('No')] : null,
                    ]) as [$term, $value])
                        <div class="flex items-start justify-between gap-4 px-5 py-2.5">
                            <dt class="shrink-0 text-muted">{{ $term }}</dt>
                            <dd class="min-w-0 text-right font-medium text-ink [overflow-wrap:anywhere]">{{ $value ?? '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            @if ($hasActions)
                <section class="rounded-2xl border border-line bg-white p-5" aria-labelledby="actions-heading">
                    <h2 id="actions-heading" class="text-sm font-semibold text-ink">{{ __('Actions') }}</h2>
                    <div class="mt-3 space-y-2">
                        @if ($canClaim)
                            <form method="POST" action="{{ route('complaints.claim', $complaint) }}">
                                @csrf
                                <x-ui.button type="submit" variant="brand" icon="user-check" class="w-full">{{ __('Assign to me') }}</x-ui.button>
                            </form>
                        @endif

                        @if ($canHandle && $complaint->isOpen())
                            @if ($complaint->status !== ComplaintStatus::InProgress)
                                <form method="POST" action="{{ route('complaints.status', $complaint) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ ComplaintStatus::InProgress->value }}">
                                    <x-ui.button type="submit" variant="secondary" icon="refresh-cw" class="w-full">{{ __('Mark in progress') }}</x-ui.button>
                                </form>
                            @endif
                            @if ($complaint->status !== ComplaintStatus::AwaitingSchool)
                                <x-ui.button variant="secondary" icon="message-circle-question" class="w-full" x-data x-on:click="$dispatch('open-modal', 'ask-school')">{{ __('Ask the school for more') }}</x-ui.button>
                            @endif
                            <x-ui.button variant="secondary" icon="circle-check" class="w-full" x-data x-on:click="$dispatch('open-modal', 'resolve')">{{ __('Resolve') }}</x-ui.button>
                        @endif

                        @if ($canEscalate && $targets !== [])
                            <x-ui.button variant="secondary" icon="arrow-up-right" class="w-full" x-data x-on:click="$dispatch('open-modal', 'escalate')">
                                {{ $schoolSide ? __('Escalate') : __('Escalate or refer') }}
                            </x-ui.button>
                        @endif

                        @if ($canAssign && $onLegal)
                            <x-ui.button variant="secondary" icon="scale" class="w-full" x-data x-on:click="$dispatch('open-modal', 'assign')">
                                {{ $complaint->lawyer ? __('Change lawyer') : __('Pick a lawyer') }}
                            </x-ui.button>
                        @endif

                        @if ($canReopen)
                            <x-ui.button variant="secondary" icon="rotate-ccw" class="w-full" x-data x-on:click="$dispatch('open-modal', 'reopen')">{{ __('Reopen') }}</x-ui.button>
                        @endif

                        @if ($canWithdraw)
                            <form method="POST" action="{{ route('complaints.withdraw', $complaint) }}"
                                data-confirm="{{ __('The people handling it will be told you withdrew it. You can file a new complaint later.') }}"
                                data-confirm-title="{{ __('Withdraw this complaint?') }}"
                                data-confirm-action="{{ __('Withdraw') }}">
                                @csrf
                                <x-ui.button type="submit" variant="ghost" icon="circle-x" class="w-full !text-danger">{{ __('Withdraw complaint') }}</x-ui.button>
                            </form>
                        @endif
                    </div>
                </section>
            @endif

            @if ($complaint->resolution && ! $complaint->isOpen())
                <section class="rounded-2xl border border-naija/25 bg-naija-50 p-5">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-naija-700"><x-ui.icon name="circle-check" size="size-4" />{{ __('Outcome') }}</h2>
                    <p class="mt-2 whitespace-pre-line text-sm text-ink">{{ $complaint->resolution }}</p>
                </section>
            @endif
        </aside>
    </div>

    {{-- Dialogs --}}
    @if ($canHandle && $complaint->isOpen())
        <x-ui.modal name="ask-school" :title="__('Ask the school for more')">
            <form method="POST" action="{{ route('complaints.status', $complaint) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="status" value="{{ ComplaintStatus::AwaitingSchool->value }}">
                <div class="space-y-1.5">
                    <label for="ask-message" class="block text-sm font-medium text-ink">{{ __('What do you need?') }}</label>
                    <textarea id="ask-message" name="message" rows="4" required maxlength="4000" class="field" placeholder="{{ __('e.g. Please upload the demand notice and the receipt you were given.') }}"></textarea>
                    <p class="text-xs text-muted">{{ __('The school gets an SMS and sees this at the top of the complaint.') }}</p>
                </div>
                <div class="flex justify-end gap-2">
                    <x-ui.button variant="ghost" x-on:click="$dispatch('close-modal', 'ask-school')">{{ __('Cancel') }}</x-ui.button>
                    <x-ui.button type="submit" variant="brand" icon-right="send-horizontal">{{ __('Send to school') }}</x-ui.button>
                </div>
            </form>
        </x-ui.modal>

        <x-ui.modal name="resolve" :title="__('Resolve this complaint')">
            <form method="POST" action="{{ route('complaints.resolve', $complaint) }}" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label for="resolution" class="block text-sm font-medium text-ink">{{ __('What was done?') }}</label>
                    <textarea id="resolution" name="resolution" rows="4" required minlength="10" maxlength="4000" class="field" placeholder="{{ __('e.g. The LGA withdrew the second levy after our meeting on Monday. Letter attached in the thread.') }}"></textarea>
                    <p class="text-xs text-muted">{{ __('The school sees this, can say whether it worked, and can reopen it for :days days.', ['days' => \Modules\Complaints\Models\Complaint::REOPEN_DAYS]) }}</p>
                </div>
                <div class="flex justify-end gap-2">
                    <x-ui.button variant="ghost" x-on:click="$dispatch('close-modal', 'resolve')">{{ __('Cancel') }}</x-ui.button>
                    <x-ui.button type="submit" variant="brand" icon="circle-check">{{ __('Resolve') }}</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endif

    @if ($canEscalate && $targets !== [])
        <x-ui.modal name="escalate" :title="$schoolSide ? __('Escalate this complaint') : __('Escalate or refer')" max-width="max-w-xl">
            <form method="POST" action="{{ route('complaints.escalate', $complaint) }}" class="space-y-5" x-data="{ level: @js(old('level', $targets[0]->value)) }">
                @csrf
                <fieldset>
                    <legend class="text-sm font-medium text-ink">{{ __('Send it to') }}</legend>
                    <div class="mt-2 grid gap-2">
                        @foreach ($targets as $target)
                            <label class="group flex cursor-pointer items-start gap-3 rounded-2xl border border-line p-3.5 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/60 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-600">
                                <input type="radio" name="level" value="{{ $target->value }}" x-model="level" class="mt-1 size-4 border-line text-brand-600 focus:ring-brand-600">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-chip text-muted group-has-[:checked]:bg-brand-600 group-has-[:checked]:text-white"><x-ui.icon :name="$target->icon()" size="size-[18px]" /></span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-ink">{{ $target->handlerLabel() }}</span>
                                    <span class="block text-xs text-muted">{{ $target->hint() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                @if ($canAssign && $lawyers->isNotEmpty())
                    <div x-show="level === @js(ComplaintLevel::Legal->value)" x-cloak>
                        <x-ui.select name="lawyer_id" :label="__('Lawyer (optional)')" :options="$lawyers->all()" :placeholder="__('Let the secretariat choose')" />
                    </div>
                @endif

                <div class="space-y-1.5">
                    <label for="escalate-reason" class="block text-sm font-medium text-ink">{{ __('Why?') }}</label>
                    <textarea id="escalate-reason" name="reason" rows="3" required minlength="10" maxlength="4000" class="field"
                        placeholder="{{ $schoolSide ? __('e.g. No reply from the chapter after a week, and the closure deadline is Friday.') : __('e.g. The LGA will only deal with the state executive on levies.') }}">{{ old('reason') }}</textarea>
                    <p class="text-xs text-muted">{{ __('Everyone on the complaint sees the reason, and the new handlers get an SMS.') }}</p>
                </div>
                <div class="flex justify-end gap-2">
                    <x-ui.button variant="ghost" x-on:click="$dispatch('close-modal', 'escalate')">{{ __('Cancel') }}</x-ui.button>
                    <x-ui.button type="submit" variant="brand" icon="arrow-up-right">{{ __('Escalate') }}</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endif

    @if ($canAssign && $onLegal)
        <x-ui.modal name="assign" :title="__('Pick a lawyer')">
            <form method="POST" action="{{ route('complaints.assign', $complaint) }}" class="space-y-4">
                @csrf
                <x-ui.select name="lawyer_id" :label="__('Panel lawyer')" :options="$lawyers->all()" :value="$complaint->lawyer_id" :placeholder="__('Choose…')" required />
                <p class="text-xs text-muted">{{ __('The lawyer and the school are told by SMS.') }}</p>
                <div class="flex justify-end gap-2">
                    <x-ui.button variant="ghost" x-on:click="$dispatch('close-modal', 'assign')">{{ __('Cancel') }}</x-ui.button>
                    <x-ui.button type="submit" variant="brand" icon="scale">{{ __('Assign') }}</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endif

    @if ($canReopen)
        <x-ui.modal name="reopen" :title="__('Reopen this complaint')">
            <form method="POST" action="{{ route('complaints.reopen', $complaint) }}" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label for="reopen-reason" class="block text-sm font-medium text-ink">{{ __('What is still wrong?') }}</label>
                    <textarea id="reopen-reason" name="reason" rows="3" required minlength="10" maxlength="4000" class="field"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <x-ui.button variant="ghost" x-on:click="$dispatch('close-modal', 'reopen')">{{ __('Cancel') }}</x-ui.button>
                    <x-ui.button type="submit" variant="brand" icon="rotate-ccw">{{ __('Reopen') }}</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</x-layouts.app>
