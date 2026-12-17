@extends('layouts.public')

@php
  $judulHalaman = $portfolio->t('title').' • '.\App\Models\Setting::text('company_name');
  $deskripsiHalaman = \Illuminate\Support\Str::limit(trim((string) $portfolio->t('summary')), 160);
  $alamatHalaman = $portfolio->url();
  $gambarHalaman = \App\Support\Urls::media($portfolio->cover_path);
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
@endsection

@push('styles')
  @include('public.partials.css-portfolio')
@endpush

@section('content')

  <section class="max-w-5xl mx-auto px-4 pt-8 pb-2">
    <a href="{{ \App\Support\Urls::withLocale('/portofolio') }}"
      class="inline-flex items-center gap-2 text-sm font-semibold text-[var(--forest)] hover:underline">
      ← {{ \App\Support\Teks::get('portofolio.kembali') }}</a>
  </section>

  <section class="max-w-5xl mx-auto px-4 py-6 space-y-8">
    @include('public.partials.portfolio-project', [
        'portfolio' => $portfolio,
        'tautanDetail' => false,
        'detail' => true,
    ])
  </section>

@endsection
