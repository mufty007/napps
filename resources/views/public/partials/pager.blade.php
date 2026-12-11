{{--
    Pager for public directories: "Showing 1–12 of 37" with previous / next
    and page numbers. Shown whenever there are results, even on one page, so
    visitors always see how much there is. Use: $items->links('public.partials.pager').
    The label is "Page navigation", not "Pagination": __('Pagination') loads
    Laravel's pagination.php array on case-insensitive filesystems.
--}}
@if ($paginator->total() > 0)
    <nav role="navigation" aria-label="{{ __('Page navigation') }}" class="flex flex-col gap-4 border-t border-line pt-6 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-muted">
            {!! __('Showing :from–:to of :total', [
                'from' => '<span class="font-semibold text-ink tabular">'.$paginator->firstItem().'</span>',
                'to' => '<span class="font-semibold text-ink tabular">'.$paginator->lastItem().'</span>',
                'total' => '<span class="font-semibold text-ink tabular">'.number_format($paginator->total()).'</span>',
            ]) !!}
        </p>

        <div class="flex items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-line px-3.5 text-sm font-semibold text-ink-300" aria-disabled="true">
                    <x-ui.icon name="arrow-left" size="size-4" /><span class="max-sm:sr-only">{{ __('Previous') }}</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-line bg-white px-3.5 text-sm font-semibold text-ink hover:border-ink">
                    <x-ui.icon name="arrow-left" size="size-4" /><span class="max-sm:sr-only">{{ __('Previous') }}</span>
                </a>
            @endif

            <span class="flex items-center gap-1 max-sm:hidden">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-1.5 text-sm text-muted" aria-hidden="true">{{ $element }}</span>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex size-11 items-center justify-center rounded-xl bg-ink text-sm font-semibold text-white tabular">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="inline-flex size-11 items-center justify-center rounded-xl text-sm font-medium text-muted tabular hover:bg-chip hover:text-ink" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </span>
            <span class="px-2 text-sm font-medium text-muted tabular sm:hidden">{{ __(':page of :last', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-line bg-white px-3.5 text-sm font-semibold text-ink hover:border-ink">
                    <span class="max-sm:sr-only">{{ __('Next') }}</span><x-ui.icon name="arrow-right" size="size-4" />
                </a>
            @else
                <span class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-line px-3.5 text-sm font-semibold text-ink-300" aria-disabled="true">
                    <span class="max-sm:sr-only">{{ __('Next') }}</span><x-ui.icon name="arrow-right" size="size-4" />
                </span>
            @endif
        </div>
    </nav>
@endif
