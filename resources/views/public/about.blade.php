@extends('layouts.public')

@section('title', $page->metaTitle())

@push('styles')
  @include('public.partials.css-page')
@endpush

@php
  // Teks dwibahasa di dalam daftar paragraf (kolom body).
  $tr = fn ($text) => is_array($text)
      ? (($text[app()->getLocale()] ?? null) ?: ($text['id'] ?? null))
      : $text;

  $blok = $sections->where('type', \App\Models\PageSection::TYPE_RICH_TEXT)->values();
  $hero = $blok->first();
  $kartu = $blok->slice(1)->values();
@endphp

@section('content')

  @if ($hero)
    <!-- ==================== HERO TENTANG ==================== -->
    <section class="pt-12 pb-10 bg-gradient-to-b from-white to-[var(--sage-light)]">
      <div class="max-w-4xl mx-auto px-6 text-center">
        <p class="text-[11px] font-semibold tracking-[0.2em] uppercase mb-3 text-[var(--sage-dark)] animate-on-scroll">
          {{ $hero->t('eyebrow') }}</p>
        <h1 class="text-2xl sm:text-3xl font-bold text-[var(--forest)] mb-6 section-title animate-on-scroll animate-delay-1">
          {{ $hero->t('heading') }}</h1>
        @foreach ($hero->paragraphs() as $paragraf)
          <p class="text-sm leading-relaxed text-slate-700 max-w-3xl mx-auto animate-on-scroll animate-delay-2">
            {{ $tr($paragraf) }}</p>
        @endforeach
      </div>
    </section>
  @endif

  @if ($kartu->isNotEmpty())
    <!-- ==================== VISI MISI SECTION ==================== -->
    <section class="py-14 bg-[var(--sage-light)]">
      <div class="max-w-4xl mx-auto px-6 space-y-6">

        @foreach ($kartu as $i => $bagian)
          @php
            $namaIkon = $bagian->data['icon'] ?? null;
            $pathIkon = $namaIkon ? \App\Models\PageSection::ICON_PATHS[$namaIkon] ?? null : null;
          @endphp
          <div class="content-card {{ $i % 2 === 0 ? 'animate-fade-left' : 'animate-fade-right' }}">
            <div class="flex items-center gap-3 mb-4">
              @if ($pathIkon)
                <div
                  class="card-icon w-10 h-10 bg-gradient-to-br from-[var(--sage-dark)] to-[var(--forest)] rounded-xl flex items-center justify-center shadow-lg flex-shrink-0">
                  <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $pathIkon }}" />
                  </svg>
                </div>
              @endif
              <h3 class="text-base font-bold text-[var(--forest)]">{{ $bagian->t('heading') }}</h3>
            </div>
            @foreach ($bagian->paragraphs() as $paragraf)
              <p class="text-sm leading-relaxed text-slate-700">{{ $tr($paragraf) }}</p>
            @endforeach
          </div>
        @endforeach

      </div>
    </section>
  @endif

@endsection
