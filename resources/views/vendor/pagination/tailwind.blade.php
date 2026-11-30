{{--
    Compact pager: "1–15 of 42" with previous / next, page numbers from sm up.
    The label is "Page navigation", not "Pagination": __('Pagination') loads
    Laravel's pagination.php array on case-insensitive filesystems (Windows, macOS).
--}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Page navigation') }}" class="flex items-center justify-between gap-3 text-sm">
        <p class="text-muted">
            @if ($paginator->firstItem())
                {!! __(':from–:to of :total', ['from' => '<span class="font-semibold text-ink tabular">'.$paginator->firstItem().'</span>', 'to' => '<span class="font-semibold text-ink tabular">'.$paginator->lastItem().'</span>', 'total' => '<span class="font-semibold text-ink tabular">'.$paginator->total().'</span>']) !!}
            @else
                {{ __('Page :page', ['page' => $paginator->currentPage()]) }}
            @endif
        </p>

        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="inline-flex size-11 items-center justify-center rounded-xl text-ink-300" aria-disabled="true"><x-ui.icon name="chevron-left" size="size-4" /><span class="sr-only">{{ __('Previous') }}</span></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex size-11 items-center justify-center rounded-xl text-muted border border-line hover:bg-chip"><x-ui.icon name="chevron-left" size="size-4" /><span class="sr-only">{{ __('Previous') }}</span></a>
            @endif

            <span class="hidden items-center gap-1 sm:flex">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-2 text-muted">{{ $element }}</span>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex h-11 min-w-11 items-center justify-center rounded-xl bg-brand-700 px-3 font-semibold text-white tabular">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="inline-flex h-11 min-w-11 items-center justify-center rounded-xl px-3 font-medium text-muted tabular hover:bg-chip" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex size-11 items-center justify-center rounded-xl text-muted border border-line hover:bg-chip"><x-ui.icon name="chevron-right" size="size-4" /><span class="sr-only">{{ __('Next') }}</span></a>
            @else
                <span class="inline-flex size-11 items-center justify-center rounded-xl text-ink-300" aria-disabled="true"><x-ui.icon name="chevron-right" size="size-4" /><span class="sr-only">{{ __('Next') }}</span></span>
            @endif
        </div>
    </nav>
@endif
