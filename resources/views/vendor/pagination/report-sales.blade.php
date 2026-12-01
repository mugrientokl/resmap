<nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="report-sales-paginator">
        <div class="report-sales-paginator-pages">
            @if (!$paginator->hasPages())
                <span class="report-sales-page report-sales-page-disabled" aria-disabled="true">‹</span>
                <span class="report-sales-page report-sales-page-current" aria-current="page">1</span>
                <span class="report-sales-page report-sales-page-disabled" aria-disabled="true">›</span>
            @else
            @if ($paginator->onFirstPage())
                <span class="report-sales-page report-sales-page-disabled" aria-disabled="true" aria-label="{{ __('pagination.previous') }}">‹</span>
            @else
                <a class="report-sales-page" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}">‹</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="report-sales-page report-sales-page-disabled" aria-disabled="true">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="report-sales-page report-sales-page-current" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="report-sales-page" href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="report-sales-page" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}">›</a>
            @else
                <span class="report-sales-page report-sales-page-disabled" aria-disabled="true" aria-label="{{ __('pagination.next') }}">›</span>
            @endif
            @endif
        </div>
</nav>
