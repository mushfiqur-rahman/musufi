{{-- Page numbers for every list, in the shop and in the admin. On a phone only the neighbours show. --}}
@if ($paginator->hasPages())
    <nav class="flex flex-col items-center gap-4 border-t border-line pt-6 sm:flex-row sm:justify-between" aria-label="{{ __('Pages') }}">
        <p class="text-sm text-muted">{{ __(':from to :to of :total', ['from' => num($paginator->firstItem()), 'to' => num($paginator->lastItem()), 'total' => num($paginator->total())]) }}</p>
        <ul class="flex flex-wrap items-center justify-center gap-2">
            @if (! $paginator->onFirstPage())
                <li><a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('Previous') }}"><i class="fa-solid fa-chevron-left text-sm" aria-hidden="true"></i></a></li>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="px-1 text-muted" aria-hidden="true">{{ $element }}</li>
                @else
                    @foreach ($element as $page => $url)
                        <li @class(['hidden sm:block' => abs($page - $paginator->currentPage()) > 1])>
                            <a class="page-link" href="{{ $url }}" aria-label="{{ __('Page :n', ['n' => num($page)]) }}" @if ($page === $paginator->currentPage()) aria-current="page" @endif>{{ num($page) }}</a>
                        </li>
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <li><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('Next') }}"><i class="fa-solid fa-chevron-right text-sm" aria-hidden="true"></i></a></li>
            @endif
        </ul>
    </nav>
@endif
