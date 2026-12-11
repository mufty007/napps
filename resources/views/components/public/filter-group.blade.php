@props(['title', 'id' => null])
{{-- One block of the public filter column: a small heading over its options. --}}
@php $id ??= 'filter-'.\Illuminate\Support\Str::slug($title); @endphp
<div {{ $attributes->class('py-5 first:pt-3 lg:first:pt-4') }} role="group" aria-labelledby="{{ $id }}">
    <p id="{{ $id }}" class="mb-2 text-xs font-semibold tracking-kicker text-muted uppercase">{{ $title }}</p>
    {{ $slot }}
</div>
