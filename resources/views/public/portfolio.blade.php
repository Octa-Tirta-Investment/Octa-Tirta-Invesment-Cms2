@extends('layouts.public')

@section('title', $page->metaTitle())

@push('styles')
  @include('public.partials.css-portfolio')
@endpush

@php
  $bagian = $sections->firstWhere('type', 'portfolio_list');
@endphp

@section('content')

  <!-- ==================== HERO (dari portofolio.html lama, Tahap 6C) ==================== -->
  <section class="py-10 bg-gradient-to-b from-white to-[var(--sage-light)] text-center">
    @if ($bagian?->t('eyebrow'))
      <p class="text-[11px] font-semibold tracking-[0.2em] uppercase mb-2 text-[var(--sage-dark)] animate-on-scroll">
        {{ $bagian->t('eyebrow') }}</p>
    @endif
    <h1 class="text-2xl sm:text-3xl font-bold text-[var(--forest)] section-title animate-on-scroll animate-delay-1">
      {{ $bagian?->t('heading') }}</h1>
    @if ($bagian?->t('body'))
      <p class="mt-6 max-w-2xl mx-auto text-slate-600 text-sm animate-on-scroll animate-delay-1">
        {{ $bagian->t('body') }}</p>
    @endif
  </section>

  <!-- ==================== PROYEK PORTOFOLIO ==================== -->
  <section class="max-w-5xl mx-auto px-4 py-10 space-y-8">

    @forelse ($portfolios as $portfolio)
      @include('public.partials.portfolio-project', [
          'portfolio' => $portfolio,
          'tautanDetail' => true,
          'detail' => false,
      ])
    @empty
      <p class="text-center text-sm text-slate-600">{{ \App\Support\Teks::get('portofolio.kosong') }}</p>
    @endforelse

  </section>

@endsection
