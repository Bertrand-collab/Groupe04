{{-- Pagination simple, stylée par .pagination dans gestion.css (la pagination fournie par Laravel suppose Tailwind).
     Usage : {{ $lignes->links('partials.pagination') }} --}}
@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="desactive">‹ Précédent</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Précédent</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="points">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="courante">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant ›</a>
        @else
            <span class="desactive">Suivant ›</span>
        @endif
    </nav>
@endif
