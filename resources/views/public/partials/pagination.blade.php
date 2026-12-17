@if ($paginator->hasPages())
  <nav class="blog-pagination" role="navigation" aria-label="{{ \App\Support\Teks::get('blog.navigasi_halaman') }}">
    @if ($paginator->onFirstPage())
      <span class="blog-page-link disabled" aria-disabled="true">← {{ \App\Support\Teks::get('blog.sebelumnya') }}</span>
    @else
      <a class="blog-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">← {{ \App\Support\Teks::get('blog.sebelumnya') }}</a>
    @endif

    @foreach ($elements as $element)
      @if (is_string($element))
        <span class="blog-page-link disabled" aria-disabled="true">{{ $element }}</span>
      @endif

      @if (is_array($element))
        @foreach ($element as $halaman => $url)
          @if ($halaman == $paginator->currentPage())
            <span class="blog-page-link active" aria-current="page">{{ $halaman }}</span>
          @else
            <a class="blog-page-link" href="{{ $url }}" aria-label="{{ \App\Support\Teks::get('blog.halaman_nomor', ['nomor' => $halaman]) }}">{{ $halaman }}</a>
          @endif
        @endforeach
      @endif
    @endforeach

    @if ($paginator->hasMorePages())
      <a class="blog-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ \App\Support\Teks::get('blog.berikutnya') }} →</a>
    @else
      <span class="blog-page-link disabled" aria-disabled="true">{{ \App\Support\Teks::get('blog.berikutnya') }} →</span>
    @endif
  </nav>
@endif
