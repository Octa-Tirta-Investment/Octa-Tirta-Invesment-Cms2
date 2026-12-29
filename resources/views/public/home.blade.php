@extends('layouts.public')

@section('title', $page->metaTitle())

@push('styles')
  @include('public.partials.css-home')
  @include('public.partials.css-tambahan')
@endpush

@php
  // Teks dwibahasa yang tersimpan di dalam kolom data JSON (slides, tombol, poin).
  $tr = fn ($text) => is_array($text)
      ? (($text[app()->getLocale()] ?? null) ?: ($text['id'] ?? null))
      : $text;

  $urutanKartu = 0;
  $delay = fn ($i) => $i > 0 ? ' animate-delay-'.min($i, 4) : '';
@endphp

@section('content')

  {{-- Bagian dirender mengikuti urutan "sort_order" dari admin (naik/turun/geser). --}}
  @foreach ($sections as $bagian)
    @switch($bagian->type)

      @case(\App\Models\PageSection::TYPE_HERO)
        <!-- ==================== HERO SLIDER ==================== -->
        <section id="beranda" class="relative">
          <div class="hero-slider">
            @foreach ($bagian->data['slides'] ?? [] as $i => $slide)
              @if (($slide['type'] ?? 'image') === 'video')
                <!-- Slide video -->
                <div class="hero-slide video-slide">
                  <video autoplay muted loop playsinline>
                    <source src="{{ \App\Support\Urls::media($slide['media']) }}" type="video/mp4">
                  </video>
                  <div class="video-overlay"></div>
                </div>
              @else
                <div class="hero-slide {{ $i === 0 ? 'active' : '' }}"
                  style="background-image:url('{{ \App\Support\Urls::media($slide['media']) }}');"></div>
              @endif
            @endforeach

            <!-- TEXT CONTENT -->
            <div class="relative z-10 max-w-6xl mx-auto px-6 h-full flex items-center text-white">
              <div class="max-w-2xl">
                <p class="uppercase tracking-[0.3em] text-xs mb-4 text-white/90 animate-fade-up">
                  {{ $bagian->t('eyebrow') }}</p>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold leading-tight mb-5 animate-fade-up"
                  style="animation-delay: 0.1s">
                  {{ $bagian->t('heading') }}
                </h1>
                <p class="text-gray-200 text-sm sm:text-base mb-8 leading-relaxed animate-fade-up"
                  style="animation-delay: 0.2s">
                  {{ $bagian->t('body') }}
                </p>
                <div class="flex flex-wrap gap-4 animate-fade-up" style="animation-delay: 0.3s">
                  @foreach ($bagian->data['buttons'] ?? [] as $tombol)
                    @if (($tombol['style'] ?? 'primary') === 'primary')
                      <a href="{{ \App\Support\Urls::legacyOrExternal($tombol['url']) }}"
                        class="px-6 py-3 bg-white text-[var(--forest)] rounded-full font-semibold text-sm hover:bg-[var(--sage-light)] transition-all hover:scale-105">{{ $tr($tombol['label']) }}</a>
                    @else
                      <a href="{{ \App\Support\Urls::legacyOrExternal($tombol['url']) }}"
                        class="px-6 py-3 border-2 border-white text-white rounded-full font-semibold text-sm hover:bg-white hover:text-[var(--forest)] transition-all">{{ $tr($tombol['label']) }}</a>
                    @endif
                  @endforeach
                </div>
              </div>
            </div>
          </div>
        </section>
        @break

      @case(\App\Models\PageSection::TYPE_RICH_TEXT)
        <!-- ==================== PORTOFOLIO ==================== -->
        <section id="portofolio" class="py-20 bg-white">
          <div class="max-w-5xl mx-auto px-6 text-center">

            <div class="animate-on-scroll">
              <p class="text-xs font-semibold tracking-[0.25em] text-[var(--sage-dark)] uppercase mb-3 text-center">
                {{ $bagian->t('eyebrow') }}</p>
              <h2 class="text-3xl font-bold text-[var(--forest)] section-title mb-12">{{ $bagian->t('heading') }}</h2>
            </div>

            <div class="space-y-5 text-gray-700 leading-relaxed text-[15px]">
              @foreach ($bagian->body ?? [] as $i => $paragraf)
                <p class="animate-on-scroll{{ $delay($i) }}">{{ $tr($paragraf) }}</p>
              @endforeach
            </div>

          </div>
        </section>
        @break

      @case(\App\Models\PageSection::TYPE_CERTIFIED_PEOPLE)
        <!-- ==================== DEWAN TEKNIS / SERTIFIKAT ==================== -->
        <section class="py-20 bg-gradient-to-b from-[var(--sage-light)] to-white">
          <div class="max-w-6xl mx-auto px-6">

            <div class="text-center mb-14 animate-on-scroll">
              <p class="text-xs font-semibold tracking-[0.25em] text-[var(--sage-dark)] uppercase mb-3">
                {{ $bagian->t('eyebrow') }}</p>
              <h3 class="text-2xl sm:text-3xl font-bold text-[var(--forest)] section-title">{{ $bagian->t('heading') }}
              </h3>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6 max-w-5xl mx-auto">

              @foreach ($certified as $penempatan)
                @php $foto = $penempatan->photo_override_path ?? $penempatan->person->photo_path; @endphp
                <!-- CARD orang bersertifikat -->
                <div class="card-premium animate-on-scroll{{ $delay($urutanKartu++) }} cursor-pointer"
                  onclick="openModal('{{ \App\Support\Urls::media($foto) }}')">
                  <div class="card-img-box">
                    <img src="{{ \App\Support\Urls::media($foto) }}" alt="{{ $penempatan->person->name }}" loading="lazy">
                  </div>
                  <div class="p-4 text-center">
                    <h4 class="font-bold text-[var(--forest)]">{{ $penempatan->person->name }}</h4>
                    <p class="text-xs text-[var(--sage-dark)] font-semibold mt-1">
                      {{ mb_strtoupper((string) $penempatan->t('position_title')) }}</p>
                  </div>
                </div>
              @endforeach

              @foreach ($certificateGroups as $kategori => $kelompok)
                {{-- Dua sertifikat per kartu (sama seperti desain lama). Kalau satu kategori
                     isinya lebih dari 2, sisanya jadi kartu berikutnya supaya tidak ada yang hilang. --}}
                @foreach ($kelompok->chunk(2) as $pasangan)
                  @php
                    $gambar = $pasangan->values();
                    $satu = $gambar->first();
                    $dua = $gambar->get(1);
                    $bukaModal = $dua
                        ? "openModal('".\App\Support\Urls::media($satu->image_path)."','".\App\Support\Urls::media($dua->image_path)."')"
                        : "openModal('".\App\Support\Urls::media($satu->image_path)."')";
                  @endphp
                  <!-- CARD sertifikat {{ $kategori }} -->
                  <div class="card-premium animate-on-scroll{{ $delay($urutanKartu++) }} cursor-pointer"
                    onclick="{{ $bukaModal }}">
                    <div class="card-img-box">
                      @if ($dua)
                        <div class="card-img-double">
                          <img src="{{ \App\Support\Urls::media($satu->image_path) }}" alt="{{ \App\Support\Teks::get('umum.sertifikat') }} {{ $kategori }} 1"
                            class="cert-img" loading="lazy">
                          <img src="{{ \App\Support\Urls::media($dua->image_path) }}" alt="{{ \App\Support\Teks::get('umum.sertifikat') }} {{ $kategori }} 2"
                            class="cert-img" loading="lazy">
                        </div>
                      @else
                        <img src="{{ \App\Support\Urls::media($satu->image_path) }}" alt="{{ \App\Support\Teks::get('umum.sertifikat') }} {{ $kategori }} 1"
                          loading="lazy">
                      @endif
                    </div>
                    <div class="p-4 text-center">
                      <h4 class="font-bold text-[var(--forest)]">{{ $satu->t('title') }}</h4>
                      <p class="text-xs text-[var(--sage-dark)] font-semibold mt-1">{{ $kategori }}</p>
                    </div>
                  </div>
                @endforeach
              @endforeach

            </div>
          </div>
        </section>

        <!-- ============ MODAL IMAGE PREVIEW ============ -->
        <div id="imageModal"
          class="fixed inset-0 bg-black/85 backdrop-blur-md hidden items-center justify-center z-[999] p-4">
          <div class="p-5 max-w-xl w-full bg-white rounded-2xl relative shadow-2xl">
            <button onclick="closeModal()"
              class="absolute -top-3 -right-3 bg-gradient-to-r from-red-500 to-red-600 text-white w-10 h-10 rounded-full flex items-center justify-center font-bold hover:scale-110 transition-transform shadow-lg">×</button>
            <img id="modalImage1" class="w-full max-h-[70vh] object-contain rounded-xl">
            <img id="modalImage2" class="w-full max-h-[70vh] object-contain rounded-xl mt-3 hidden">
            <div class="flex justify-center gap-4 mt-4">
              <button id="btn-img1" onclick="showImg(1)"
                class="px-5 py-2 rounded-full bg-[var(--forest)] text-white text-sm font-medium hidden hover:bg-[var(--sage-dark)] transition-colors">{{ \App\Support\Teks::get('beranda.gambar_1') }}</button>
              <button id="btn-img2" onclick="showImg(2)"
                class="px-5 py-2 rounded-full bg-gray-200 text-[var(--forest)] text-sm font-medium hidden hover:bg-gray-300 transition-colors">{{ \App\Support\Teks::get('beranda.gambar_2') }}</button>
            </div>
          </div>
        </div>
        @break

      @case(\App\Models\PageSection::TYPE_PARTNERS)
        <!-- ==================== MITRA KAMI ==================== -->
        <section id="mitra" class="py-20 bg-white">
          <div class="max-w-6xl mx-auto px-6">

            <div class="text-center mb-14 animate-on-scroll">
              <p class="text-xs font-semibold tracking-[0.25em] text-[var(--sage-dark)] uppercase mb-3">
                {{ $bagian->t('eyebrow') }}</p>
              <h2 class="text-2xl sm:text-3xl font-bold text-[var(--forest)] section-title">{{ $bagian->t('heading') }}</h2>
              <p class="text-sm text-gray-600 mt-6 max-w-xl mx-auto">
                {{ $bagian->t('body') }}
              </p>
            </div>

            <div class="mitra-container{{ $partners->count() === 1 ? ' mitra-container-single' : '' }}">
              @foreach ($partners as $partner)
                <div class="mitra-item animate-on-scroll">
                  <img src="{{ \App\Support\Urls::media($partner->logo_path) }}" alt="{{ $partner->name }}" loading="lazy">
                  @if ($partner->t('caption'))
                    <span class="ml-2 text-[10px] leading-[1.35] text-gray-700">{!! nl2br(e($partner->t('caption'))) !!}</span>
                  @endif
                </div>
              @endforeach
            </div>
          </div>
        </section>
        @break

    @endswitch
  @endforeach

@endsection

@push('scripts')
  @include('public.partials.js-home')
@endpush
