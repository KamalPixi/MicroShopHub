@php
if (! isset($scrollTo)) {
    $scrollTo = 'body';
}

$scrollIntoViewJsSnippet = ($scrollTo !== false)
    ? <<<JS
       (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
    JS
    : '';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center justify-between gap-2">
            <div class="flex items-center justify-between flex-1 sm:hidden gap-2">
                <div class="inline-flex items-center gap-1">
                    @if ($paginator->onFirstPage())
                        <span class="inline-flex items-center justify-center w-7 h-7 text-[11px] text-gray-300 bg-gray-50 border border-gray-200 rounded-md cursor-not-allowed">&laquo;</span>
                        <span class="inline-flex items-center px-2.5 h-7 text-[11px] font-medium text-gray-400 bg-gray-50 border border-gray-200 rounded-md cursor-not-allowed">
                            {!! __('pagination.previous') !!}
                        </span>
                    @else
                        <button type="button" wire:click="gotoPage(1, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" class="cursor-pointer inline-flex items-center justify-center w-7 h-7 text-[11px] font-semibold text-gray-600 bg-white border border-gray-200 rounded-md hover:bg-gray-50 transition" aria-label="First page">&laquo;</button>
                        <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.before" class="cursor-pointer inline-flex items-center px-2.5 h-7 text-[11px] font-semibold text-gray-700 bg-white border border-gray-200 rounded-md hover:bg-gray-50 transition">
                            {!! __('pagination.previous') !!}
                        </button>
                    @endif
                </div>

                <span class="text-[11px] text-gray-500 font-medium">
                    {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
                </span>

                <div class="inline-flex items-center gap-1">
                    @if ($paginator->hasMorePages())
                        <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.before" class="cursor-pointer inline-flex items-center px-2.5 h-7 text-[11px] font-semibold text-gray-700 bg-white border border-gray-200 rounded-md hover:bg-gray-50 transition">
                            {!! __('pagination.next') !!}
                        </button>
                        <button type="button" wire:click="gotoPage({{ $paginator->lastPage() }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" class="cursor-pointer inline-flex items-center justify-center w-7 h-7 text-[11px] font-semibold text-gray-600 bg-white border border-gray-200 rounded-md hover:bg-gray-50 transition" aria-label="Last page">&raquo;</button>
                    @else
                        <span class="inline-flex items-center px-2.5 h-7 text-[11px] font-medium text-gray-400 bg-gray-50 border border-gray-200 rounded-md cursor-not-allowed">
                            {!! __('pagination.next') !!}
                        </span>
                        <span class="inline-flex items-center justify-center w-7 h-7 text-[11px] text-gray-300 bg-gray-50 border border-gray-200 rounded-md cursor-not-allowed">&raquo;</span>
                    @endif
                </div>
            </div>

            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between gap-2">
                <p class="text-[11px] text-gray-500">
                    Showing <span class="font-semibold text-gray-800">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-gray-800">{{ $paginator->lastItem() }}</span> of <span class="font-semibold text-gray-800">{{ $paginator->total() }}</span>
                </p>

                <div class="inline-flex rtl:flex-row-reverse items-center gap-1">
                    {{-- First Page --}}
                    @if ($paginator->onFirstPage())
                        <span class="inline-flex items-center justify-center w-7 h-7 text-[11px] text-gray-300 bg-gray-50 border border-gray-200 rounded-md cursor-not-allowed" title="First page" aria-disabled="true">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" /></svg>
                        </span>
                    @else
                        <button type="button" wire:click="gotoPage(1, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" class="cursor-pointer inline-flex items-center justify-center w-7 h-7 text-[11px] text-gray-600 bg-white border border-gray-200 rounded-md hover:bg-gray-50 hover:text-gray-900 transition" title="First page" aria-label="First page">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" /></svg>
                        </button>
                    @endif

                    {{-- Previous Page --}}
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                            <span class="inline-flex items-center justify-center w-7 h-7 text-[11px] text-gray-300 bg-gray-50 border border-gray-200 rounded-md cursor-not-allowed" aria-hidden="true">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </span>
                    @else
                        <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.after" class="cursor-pointer inline-flex items-center justify-center w-7 h-7 text-[11px] text-gray-600 bg-white border border-gray-200 rounded-md hover:bg-gray-50 hover:text-gray-900 transition" title="Previous page" aria-label="{{ __('pagination.previous') }}">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    @endif

                    {{-- Page Numbers --}}
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span aria-disabled="true">
                                <span class="inline-flex items-center justify-center w-6 h-7 text-[11px] font-medium text-gray-400 cursor-default">{{ $element }}</span>
                            </span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                <span wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}">
                                    @if ($page == $paginator->currentPage())
                                        <span aria-current="page">
                                            <span class="inline-flex items-center justify-center h-7 px-2 text-[11px] font-bold text-white bg-primary border border-primary rounded-md shadow-xs cursor-default">{{ $page }}</span>
                                        </span>
                                    @else
                                        <button type="button" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" class="cursor-pointer inline-flex items-center justify-center h-7 px-2 text-[11px] font-semibold text-gray-700 bg-white border border-gray-200 rounded-md hover:bg-gray-50 hover:text-gray-900 transition" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">
                                            {{ $page }}
                                        </button>
                                    @endif
                                </span>
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next Page --}}
                    @if ($paginator->hasMorePages())
                        <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.after" class="cursor-pointer inline-flex items-center justify-center w-7 h-7 text-[11px] text-gray-600 bg-white border border-gray-200 rounded-md hover:bg-gray-50 hover:text-gray-900 transition" title="Next page" aria-label="{{ __('pagination.next') }}">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    @else
                        <span aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                            <span class="inline-flex items-center justify-center w-7 h-7 text-[11px] text-gray-300 bg-gray-50 border border-gray-200 rounded-md cursor-not-allowed" aria-hidden="true">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </span>
                    @endif

                    {{-- Last Page --}}
                    @if ($paginator->hasMorePages())
                        <button type="button" wire:click="gotoPage({{ $paginator->lastPage() }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" class="cursor-pointer inline-flex items-center justify-center w-7 h-7 text-[11px] text-gray-600 bg-white border border-gray-200 rounded-md hover:bg-gray-50 hover:text-gray-900 transition" title="Last page" aria-label="Last page">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7" /></svg>
                        </button>
                    @else
                        <span class="inline-flex items-center justify-center w-7 h-7 text-[11px] text-gray-300 bg-gray-50 border border-gray-200 rounded-md cursor-not-allowed" title="Last page" aria-disabled="true">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7" /></svg>
                        </span>
                    @endif
                </div>
            </div>
        </nav>
    @endif
</div>
