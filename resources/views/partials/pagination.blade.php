@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pages" class="flex flex-col sm:flex-row items-center justify-between gap-4">
        <p class="text-sm text-[#667189] tabular">
            Showing {{ number_format($paginator->firstItem()) }}–{{ number_format($paginator->lastItem()) }} of {{ number_format($paginator->total()) }}
        </p>

        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="flex items-center gap-1 px-3 h-10 rounded-[10px] text-[#98A3B5] cursor-not-allowed" aria-disabled="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="m15 5-7 7 7 7"/></svg>
                        <span class="hidden sm:inline">Previous</span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex items-center gap-1 px-3 h-10 rounded-[10px] text-neem font-semibold hover:bg-white border border-transparent hover:border-mist">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="m15 5-7 7 7 7"/></svg>
                        <span class="hidden sm:inline">Previous</span>
                    </a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="px-2 h-10 flex items-center text-[#667189]">…</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li class="{{ abs($page - $paginator->currentPage()) > 1 && $page !== 1 && $page !== $paginator->lastPage() ? 'hidden md:block' : '' }}">
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="min-w-10 h-10 px-2 flex items-center justify-center rounded-[10px] bg-neem text-white font-semibold tabular">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="min-w-10 h-10 px-2 flex items-center justify-center rounded-[10px] text-neem font-medium tabular hover:bg-white border border-transparent hover:border-mist" aria-label="Page {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex items-center gap-1 px-3 h-10 rounded-[10px] text-neem font-semibold hover:bg-white border border-transparent hover:border-mist">
                        <span class="hidden sm:inline">Next</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="m9 5 7 7-7 7"/></svg>
                    </a>
                @else
                    <span class="flex items-center gap-1 px-3 h-10 rounded-[10px] text-[#98A3B5] cursor-not-allowed" aria-disabled="true">
                        <span class="hidden sm:inline">Next</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="m9 5 7 7-7 7"/></svg>
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
