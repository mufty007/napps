@props(['title' => null, 'description' => null, 'image' => null])
@php
    $fullTitle = ($title ? $title.' · ' : '').config('napps.name').' '.__('Member Schools');
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#145533">
<meta name="application-name" content="{{ config('napps.name') }}">
@if ($description)
    {{-- Link previews (WhatsApp, Facebook, X) for shared news and jobs. --}}
    <meta name="description" content="{{ $description }}">
    <meta property="og:type" content="article">
    <meta property="og:site_name" content="{{ config('napps.name') }}">
    <meta property="og:title" content="{{ $title ?? $fullTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($image)
        <meta property="og:image" content="{{ $image }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
@endif
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/favicon-16.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
<title>{{ $fullTitle }}</title>
@fonts
@vite(['resources/css/app.css', 'resources/js/app.js'])
