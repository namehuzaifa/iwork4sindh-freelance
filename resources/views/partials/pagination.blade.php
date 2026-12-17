@if ($paginator->hasPages())
  <nav class="pagination" aria-label="Pages">
    @if ($paginator->onFirstPage())<span class="is-disabled" aria-hidden="true"><i class="bi bi-chevron-left"></i></span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a>@endif
    @foreach ($elements as $element)
      @if (is_string($element))<span class="pagination__gap">…</span>@else
        @foreach ($element as $page => $url)
          @if ($page === $paginator->currentPage())<span class="is-active" aria-current="page">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
        @endforeach
      @endif
    @endforeach
    @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page"><i class="bi bi-chevron-right"></i></a>@else<span class="is-disabled" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>@endif
  </nav>
@endif
