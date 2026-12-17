@extends('layouts.public')

@section('title', $page->metaTitle())

@push('styles')
  @include('public.partials.css-services')
@endpush

@php
  $bagian = $sections->firstWhere('type', 'service_list');
@endphp

@section('content')

  <!-- ==================== HERO (dari layanan.html lama, Tahap 6C) ==================== -->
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

  <!-- ==================== DAFTAR LAYANAN ==================== -->
  <section class="max-w-5xl mx-auto px-6 py-12 grid md:grid-cols-2 gap-6">

    @forelse ($services as $i => $service)
      @php
        $lebar = count($service->features ?? []) > 0;
        $delay = $i > 0 ? ' animate-delay-'.min($i, 4) : '';
      @endphp
      <div class="service-card{{ $lebar ? ' md:col-span-2' : '' }} animate-on-scroll{{ $delay }}">
        @if ($service->image_path)
          <img src="{{ \App\Support\Urls::media($service->image_path) }}" alt="{{ $service->t('title') }}"
            class="w-full h-44 object-cover rounded-xl mb-4" loading="lazy">
        @else
          <div
            class="w-12 h-12 bg-gradient-to-br from-[var(--sage-dark)] to-[var(--forest)] rounded-xl flex items-center justify-center mb-4">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              @foreach ($service->iconPaths() as $path)
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $path }}" />
              @endforeach
            </svg>
          </div>
        @endif

        <h3 class="text-lg font-bold text-[var(--forest)] mb-3">{{ $service->t('title') }}</h3>
        <p class="text-[13px] text-gray-700 leading-relaxed{{ $lebar ? ' mb-4' : '' }}">
          {{ $service->t('summary') }}</p>

        @if ($lebar)
          <ul class="text-[13px] text-gray-700 leading-relaxed list-decimal pl-6 space-y-2">
            @foreach ($service->features as $fitur)
              @php
                $teks = is_array($fitur)
                    ? (($fitur[app()->getLocale()] ?? null) ?: ($fitur['id'] ?? null))
                    : $fitur;
              @endphp
              @if (filled($teks))
                <li>{{ $teks }}</li>
              @endif
            @endforeach
          </ul>
        @endif
      </div>
    @empty
      <p class="md:col-span-2 text-center text-sm text-slate-600">{{ \App\Support\Teks::get('layanan.kosong') }}</p>
    @endforelse

  </section>

@endsection
