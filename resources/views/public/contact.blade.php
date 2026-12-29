@extends('layouts.public')

@section('title', $page->metaTitle())

@push('styles')
  @include('public.partials.css-contact')
@endpush

@php
  use App\Models\Setting;

  $bagian = $sections->firstWhere('type', 'contact_cards');
  $dataKartu = collect($bagian?->data['cards'] ?? [])->keyBy('icon');

  // Judul & teks tombol diambil dari data bagian (ID/EN); tautan & detail kontak
  // selalu dari Pengaturan (Tahap 6A) supaya cukup diubah di satu tempat.
  $teks = function (string $ikon, string $field, string $bawaan) use ($dataKartu): string {
      $nilai = $dataKartu[$ikon][$field] ?? null;

      if (is_array($nilai)) {
          return (string) ($nilai[app()->getLocale()] ?? $nilai['id'] ?? $bawaan);
      }

      return $nilai !== null && $nilai !== '' ? (string) $nilai : $bawaan;
  };

  $jeda = ['youtube' => 0, 'whatsapp' => 1, 'email' => 2];

  // Peta hanya ditampilkan bila sakelar aktif dan URL lolos validasi whitelist.
  $address = (string) (Setting::text('address') ?? '');
  $petaAktif = Setting::enabled('maps_enabled');
  $mapsEmbedUrl = $petaAktif ? \App\Support\Contacts::googleMapsEmbedUrl(Setting::get('maps_embed_url')) : null;
  $mapsUrl = $petaAktif ? \App\Support\Contacts::googleMapsUrl(Setting::get('maps_url')) : null;

  $kartu = [];

  if ($youtube = Setting::youtubeUrl()) {
      $kartu[] = [
          'ikon' => 'youtube',
          'judul' => $teks('youtube', 'title', 'YouTube'),
          'teks' => $teks('youtube', 'text', 'Kunjungi Channel'),
          'tombol' => $teks('youtube', 'button', 'Kunjungi'),
          'url' => $youtube,
      ];
  }

  if ($whatsapp = Setting::whatsappLink()) {
      $telepon = Setting::get('phone_display') ?: Setting::get('whatsapp_number');

      $kartu[] = [
          'ikon' => 'whatsapp',
          'judul' => $teks('whatsapp', 'title', 'WhatsApp'),
          'teks' => \App\Support\Teks::get('umum.telp').' '.$telepon,
          'tombol' => $teks('whatsapp', 'button', 'Chat Sekarang'),
          'url' => $whatsapp,
      ];
  }

  if ($email = Setting::get('email')) {
      $kartu[] = [
          'ikon' => 'email',
          'judul' => $teks('email', 'title', 'Email'),
          'teks' => $email,
          'tombol' => $teks('email', 'button', 'Kirim Email'),
          'url' => Setting::emailLink(),
      ];
  }
@endphp

@section('content')

  <!-- ==================== HERO ==================== -->
  <section class="py-12 bg-gradient-to-b from-white to-[var(--sage-light)] text-center">
    <h1 class="text-2xl sm:text-3xl font-bold text-[var(--forest)] section-title animate-on-scroll">
      {{ $bagian?->t('heading') }}</h1>
    @if ($bagian?->t('body'))
      <p class="mt-6 max-w-2xl mx-auto text-slate-600 text-sm animate-on-scroll animate-delay-1">
        {{ $bagian->t('body') }}</p>
    @endif
  </section>

  <!-- ==================== KARTU KONTAK ==================== -->
  <section class="max-w-5xl mx-auto px-6 py-12">
    <div class="grid sm:grid-cols-3 gap-8">

      @foreach ($kartu as $k)
        <a href="{{ $k['url'] }}" target="_blank"
          class="contact-card animate-on-scroll{{ $jeda[$k['ikon']] ? ' animate-delay-'.$jeda[$k['ikon']] : '' }}">
          @switch($k['ikon'])
            @case('youtube')
              <div class="contact-icon youtube">
                <svg class="w-10 h-10 text-white" fill="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z" />
                </svg>
              </div>
            @break

            @case('whatsapp')
              <div class="contact-icon whatsapp">
                <svg class="w-10 h-10 text-white" fill="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
                </svg>
              </div>
            @break

            @case('email')
              <div class="contact-icon email">
                <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
              </div>
            @break
          @endswitch

          <h3 class="text-xl font-bold text-[var(--forest)] mb-2">{{ $k['judul'] }}</h3>
          <p class="text-gray-600 text-sm">{{ $k['teks'] }}</p>
          <div class="mt-4 inline-flex items-center text-sm font-medium text-[var(--sage-dark)]">
            <span>{{ $k['tombol'] }}</span>
            <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
          </div>
        </a>
      @endforeach

    </div>
  </section>

  @if ($mapsEmbedUrl || $mapsUrl)
    <!-- ==================== LOKASI / GOOGLE MAPS ==================== -->
    <section class="max-w-5xl mx-auto px-6 pb-16">
      <div class="contact-map-card animate-on-scroll">
        @if ($mapsEmbedUrl)
          <div class="contact-map-frame">
            <iframe src="{{ $mapsEmbedUrl }}" title="{{ app()->getLocale() === 'en' ? 'Location Map' : 'Peta Lokasi' }}"
              loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
          </div>
        @endif

        <div class="contact-map-footer">
          <div>
            <h3 class="font-bold text-[var(--forest)] text-lg">
              {{ app()->getLocale() === 'en' ? 'Our Location' : 'Lokasi Kami' }}</h3>
            @if ($address)
              <p class="text-gray-600 text-sm mt-1">{{ $address }}</p>
            @endif
          </div>

          @if ($mapsUrl)
            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="contact-map-button">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
              <span>{{ app()->getLocale() === 'en' ? 'Open Location in Google Maps' : 'Buka Lokasi di Google Maps' }}</span>
            </a>
          @endif
        </div>
      </div>
    </section>
  @endif

@endsection
