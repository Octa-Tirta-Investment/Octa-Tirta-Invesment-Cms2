@extends('layouts.public')

@section('title', $page->metaTitle())

@push('styles')
  @include('public.partials.css-blog')
@endpush

@php
  $bagianHero = $sections->firstWhere('type', 'post_list');
  $bagianFounder = $sections->firstWhere('type', 'founder_cards');
  $adaFilter = $tipeAktif !== null || $kategoriAktif !== null || $cari !== null;

  // Judul halaman (dari Teks/Bagian Halaman) dipakai untuk mencegah judul artikel
  // terulang dua kali di kartu pertama — persis seperti blog.html lama.
  $judulHalaman = trim((string) $bagianHero?->t('heading'));
@endphp

@section('content')

  <!-- ==================== HERO ==================== -->
  <section class="py-10 bg-gradient-to-b from-white to-[var(--sage-light)] text-center">
    <p class="text-[11px] font-semibold tracking-[0.2em] uppercase mb-2 text-[var(--sage-dark)] animate-on-scroll">
      {{ $bagianHero?->t('eyebrow') }}</p>
    <h1 class="text-2xl sm:text-3xl font-bold text-[var(--forest)] section-title animate-on-scroll animate-delay-1">
      {{ $bagianHero?->t('heading') }}</h1>
  </section>

  <!-- ==================== BLOG CONTENT (mengikuti blog.html lama) ==================== -->
  <section class="max-w-4xl mx-auto px-4 py-10 space-y-10 blog-page">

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
      @foreach ($posts as $i => $post)
        @php
          // Di website lama kartu pertama tidak mengulang judul karena sudah menjadi
          // judul halaman. Aturan yang sama dipakai di sini.
          $tampilJudul = trim((string) $post->t('title')) !== '' && trim((string) $post->t('title')) !== $judulHalaman;
        @endphp

        <article class="blog-card animate-on-scroll{{ $i % 3 ? ' animate-delay-'.($i % 3) : '' }}">
          @if ($post->cover_path)
            <div class="p-4">
              <img src="{{ $post->coverUrl() }}" alt="{{ $post->t('title') }}"
                class="w-full h-auto max-h-[280px] object-contain rounded-lg mx-auto">
            </div>
          @endif
          <div class="p-5 md:p-6">
            @if ($tampilJudul)
              <h2 class="text-lg font-bold text-[var(--forest)] mb-4">{{ $post->t('title') }}</h2>
            @endif
            <div class="text-[13px] text-gray-700 leading-relaxed space-y-4">
              {!! $post->contentHtml() !!}
            </div>
          </div>
        </article>
      @endforeach

      {{ $posts->links('public.partials.pagination') }}

      @if ($posts->lastPage() > 1)
        <p class="blog-count">{{ \App\Support\Teks::get('blog.halaman_ini_dari', ['ini' => $posts->currentPage(), 'total' => $posts->lastPage()]) }}</p>
      @endif
    @endif

  </section>

  <!-- ==================== CO-FOUNDERS (seperti halaman lama) ==================== -->
  @include('public.partials.founder-cards', ['bagian' => $bagianFounder])

@endsection
