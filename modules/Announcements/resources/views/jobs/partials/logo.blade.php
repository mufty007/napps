{{-- Employer tile: initials on a tint. $job, $size ('md' 48px | 'lg' 64px). --}}
@php
    $sizes = ['md' => 'size-12 rounded-2xl text-sm', 'lg' => 'size-16 rounded-2xl text-lg', 'sm' => 'size-10 rounded-xl text-xs'];
    $tints = ['bg-brand-50 text-brand-700', 'bg-sky-50 text-sky', 'bg-gold-50 text-gold', 'bg-naija-50 text-naija-700', 'bg-chip text-ink'];
    $tint = $tints[crc32($job->employerName()) % count($tints)];
@endphp
<span class="flex shrink-0 items-center justify-center font-bold tracking-tight {{ $sizes[$size ?? 'md'] }} {{ $tint }}" aria-hidden="true">{{ $job->initials() }}</span>
