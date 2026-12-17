@extends('layouts.public')

@php
  $judulHalaman = $post->t('meta_title') ?: ($post->t('title').' • '.\App\Models\Setting::text('company_name'));
  $deskripsiHalaman = $post->metaDescription();
  $gambarHalaman = $post->coverUrl();
  $alamatHalaman = $post->url();
@endphp

@section('title', $judulHalaman)

@section('meta')
  <meta name="description" content="{{ $deskripsiHalaman }}">
  <link rel="canonical" href="{{ $alamatHalaman }}">
  <meta property="og:type" content="article">
  <meta property="og:title" content="{{ $judulHalaman }}">
  <meta property="og:description" content="{{ $deskripsiHalaman }}">
  <meta property="og:url" content="{{ $alamatHalaman }}">
  @if ($gambarHalaman)
    <meta property="og:image" content="{{ $gambarHalaman }}">
  @endif
  @if ($pratinjau)
    <meta name="robots" content="noindex, nofollow">
  @endif
@endsection

@push('styles')
  @include('public.partials.css-blog')
@endpush

@section('content')

  @if ($pratinjau)
    <div class="pratinjau-banner" role="status">
      <strong>{{ \App\Support\Teks::get('blog.pratinjau') }}</strong> — {{ \App\Support\Teks::get('blog.pratinjau_teks') }}
      <span>({{ \App\Support\Teks::get('blog.status') }}: {{ \App\Support\Teks::get($post->statusTeksKey()) }},
        <a href="{{ \App\Filament\Resources\Posts\PostResource::getUrl('edit', ['record' => $post]) }}">{{ \App\Support\Teks::get('blog.ubah_di_admin') }}</a>)</span>
    </div>
  @endif

  <!-- ==================== KEPALA TULISAN ==================== -->
  <section class="max-w-3xl mx-auto px-4 sm:px-6 pt-8 pb-4">
    <a href="{{ $blogUrl }}" class="blog-back">← {{ \App\Support\Teks::get('blog.kembali') }}</a>

    <div class="blog-detail-meta">
      <span class="blog-badge blog-badge-{{ $post->type }}">{{ \App\Support\Teks::get($post->typeTeksKey()) }}</span>

      @if ($post->category)
        <a href="{{ $blogUrl.'?'.http_build_query(['kategori' => $post->category->slug]) }}"
          class="blog-cat-link">{{ $post->category->t('name') }}</a>
      @endif

      @if ($post->publishedDateLabel())
        <span>{{ $post->publishedDateLabel() }}</span>
      @endif

      @if ($post->author_name)
        <span> · {{ $post->author_name }}</span>
      @endif
    </div>

    <h1 class="blog-detail-title">{{ $post->t('title') }}</h1>

    @if ($post->t('excerpt'))
      <p class="blog-detail-lead">{{ $post->t('excerpt') }}</p>
    @endif
  </section>

  @if ($post->cover_path)
    <figure class="blog-detail-cover">
      <img src="{{ $post->coverUrl() }}" alt="{{ $post->t('title') }}">
    </figure>
  @endif

  <!-- ==================== ISI TULISAN ==================== -->
  <article class="post-isi max-w-[720px] mx-auto px-4 sm:px-6 py-8">
    {!! $post->contentHtml() !!}
  </article>

  <!-- ==================== ARTIKEL TERKAIT ==================== -->
  @if ($terkait->isNotEmpty())
    <section class="max-w-6xl mx-auto px-4 sm:px-6 py-10">
      <h2 class="text-xl sm:text-2xl font-bold text-[var(--forest)] section-title blog-related-title text-center mb-10">
        {{ \App\Support\Teks::get('blog.artikel_terkait') }}</h2>

      <div class="blog-grid">
        @foreach ($terkait as $i => $terkaitPost)
          @include('public.partials.blog-card', ['post' => $terkaitPost, 'delay' => $i])
        @endforeach
      </div>
    </section>
  @endif

@endsection
