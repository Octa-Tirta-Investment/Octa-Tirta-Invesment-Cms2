{{-- Meta SEO halaman (Tahap 6B / SET-3). Halaman artikel memakai @section('meta') sendiri. --}}
@hasSection('meta')
  @yield('meta')
@else
  @if (! empty($page))
    @php
      $metaJudul = $page->metaTitle();
      $metaDeskripsi = $page->metaDescription();
      $metaAlamat = $page->url();
    @endphp
    @if ($metaDeskripsi)
      <meta name="description" content="{{ $metaDeskripsi }}">
    @endif
    <link rel="canonical" href="{{ $metaAlamat }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $metaJudul }}">
    @if ($metaDeskripsi)
      <meta property="og:description" content="{{ $metaDeskripsi }}">
    @endif
    <meta property="og:url" content="{{ $metaAlamat }}">
  @endif
@endif
