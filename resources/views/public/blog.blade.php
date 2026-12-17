@extends('layouts.public')

@section('title', $page->metaTitle())

@push('styles')
  @include('public.partials.css-blog')
@endpush

@php
  $bagianHero = $sections->firstWhere('type', 'post_list');
  $bagianFounder = $sections->firstWhere('type', 'founder_cards');
  $adaFilter = $tipeAktif !== null || $kategoriAktif !== null || $cari !== null;

  // Pembentuk tautan tab/kategori yang mempertahankan filter lain.
  $buatUrl = function (array $ganti = []) use ($blogUrl, $tipeAktif, $kategoriAktif, $cari) {
      $q = array_filter(
          array_merge(['tipe' => $tipeAktif, 'kategori' => $kategoriAktif, 'cari' => $cari], $ganti),
          fn ($v) => $v !== null && $v !== ''
      );

      return $q ? $blogUrl.'?'.http_build_query($q) : $blogUrl;
  };

  $tab = [
      ['key' => null, 'label' => \App\Support\Teks::get('blog.semua'), 'jumlah' => $jumlah['semua'], 'url' => $buatUrl(['tipe' => null])],
      ['key' => \App\Models\Post::TYPE_ARTIKEL, 'label' => \App\Support\Teks::get('blog.artikel'), 'jumlah' => $jumlah[\App\Models\Post::TYPE_ARTIKEL], 'url' => $buatUrl(['tipe' => \App\Models\Post::TYPE_ARTIKEL])],
      ['key' => \App\Models\Post::TYPE_BLOG, 'label' => \App\Support\Teks::get('blog.blog'), 'jumlah' => $jumlah[\App\Models\Post::TYPE_BLOG], 'url' => $buatUrl(['tipe' => \App\Models\Post::TYPE_BLOG])],
  ];
@endphp

@section('content')

  <!-- ==================== HERO ==================== -->
  <section class="py-10 bg-gradient-to-b from-white to-[var(--sage-light)] text-center">
    <p class="text-[11px] font-semibold tracking-[0.2em] uppercase mb-2 text-[var(--sage-dark)] animate-on-scroll">
      {{ $bagianHero?->t('eyebrow') }}</p>
    <h1 class="text-2xl sm:text-3xl font-bold text-[var(--forest)] section-title animate-on-scroll animate-delay-1">
      {{ $bagianHero?->t('heading') }}</h1>
  </section>

  <!-- ==================== DAFTAR ARTIKEL & BLOG ==================== -->
  <section class="max-w-6xl mx-auto px-4 sm:px-6 py-8 blog-page">

    <!-- Tab Semua / Artikel / Blog -->
    <div class="blog-tabs" role="tablist" aria-label="{{ \App\Support\Teks::get('blog.pilih_tipe') }}">
      @foreach ($tab as $t)
        <a href="{{ $t['url'] }}" role="tab"
          aria-selected="{{ $tipeAktif === $t['key'] ? 'true' : 'false' }}"
          class="blog-tab {{ $tipeAktif === $t['key'] ? 'active' : '' }}">
          {{ $t['label'] }} <span class="blog-tab-count">{{ $t['jumlah'] }}</span>
        </a>
      @endforeach
    </div>

    <!-- Kotak cari + filter kategori -->
    <div class="blog-filterbar">
      <form method="get" action="{{ $blogUrl }}" class="blog-search" role="search">
        @if ($tipeAktif)
          <input type="hidden" name="tipe" value="{{ $tipeAktif }}">
        @endif
        @if ($kategoriAktif)
          <input type="hidden" name="kategori" value="{{ $kategoriAktif }}">
        @endif
        <input type="search" name="cari" value="{{ $cari }}" placeholder="{{ \App\Support\Teks::get('blog.cari_placeholder') }}"
          aria-label="{{ \App\Support\Teks::get('blog.cari_label') }}">
        <button type="submit">{{ \App\Support\Teks::get('blog.cari') }}</button>
      </form>

      @if ($categories->isNotEmpty())
        <div class="blog-cats" aria-label="{{ \App\Support\Teks::get('blog.filter_kategori') }}">
          <a href="{{ $buatUrl(['kategori' => null]) }}"
            class="blog-cat-link {{ $kategoriAktif === null ? 'active' : '' }}">{{ \App\Support\Teks::get('blog.semua_kategori') }}</a>
          @foreach ($categories as $kategori)
            <a href="{{ $buatUrl(['kategori' => $kategori->slug]) }}"
              class="blog-cat-link {{ $kategoriAktif === $kategori->slug ? 'active' : '' }}">{{ $kategori->t('name') }}</a>
          @endforeach
        </div>
      @endif
    </div>

    @if ($posts->isEmpty())
      <!-- Tampilan saat kosong -->
      <div class="blog-empty animate-on-scroll">
        @if ($terbitTotal === 0)
          <h2 class="blog-empty-title">{{ \App\Support\Teks::get('blog.kosong_judul') }}</h2>
          <p class="blog-empty-text">{{ \App\Support\Teks::get('blog.kosong_teks') }}</p>
        @else
          <h2 class="blog-empty-title">{{ \App\Support\Teks::get('blog.tidak_ditemukan_judul') }}</h2>
          <p class="blog-empty-text">{{ \App\Support\Teks::get('blog.tidak_ditemukan_teks') }}</p>
          @if ($adaFilter)
            <a href="{{ $blogUrl }}" class="blog-empty-reset">{{ \App\Support\Teks::get('blog.hapus_filter') }}</a>
          @endif
        @endif
      </div>
    @else
      <div class="blog-grid">
        @foreach ($posts as $i => $post)
          @include('public.partials.blog-card', ['post' => $post, 'delay' => $i % 3])
        @endforeach
      </div>

      {{ $posts->links('public.partials.pagination') }}

      @if ($posts->lastPage() > 1)
        <p class="blog-count">{{ \App\Support\Teks::get('blog.halaman_ini_dari', ['ini' => $posts->currentPage(), 'total' => $posts->lastPage()]) }}</p>
      @endif
    @endif

  </section>

  <!-- ==================== CO-FOUNDERS (seperti halaman lama) ==================== -->
  @include('public.partials.founder-cards', ['bagian' => $bagianFounder])

@endsection
