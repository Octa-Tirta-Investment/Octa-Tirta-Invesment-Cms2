{{-- Satu proyek portofolio: sampul, info, blok konten, galeri (Tahap 6C).
     Markup mengikuti portofolio.html lama supaya tampilan /portofolio sama. --}}
@php
  $tr = fn ($text) => is_array($text)
      ? (($text[app()->getLocale()] ?? null) ?: ($text['id'] ?? null))
      : $text;

  $detail = $detail ?? false;
  $tautanDetail = $tautanDetail ?? false;
  $judul = $portfolio->t('title');
  $cover = \App\Support\Urls::media($portfolio->cover_path);
  $blocks = array_values($portfolio->blocks ?? []);
  $jumlah = count($blocks);
  $gallery = $portfolio->images;
  $galleryDone = false;
  $setelahProses = false;

  $labelInfo = app()->getLocale() === 'en'
      ? ['Klien' => 'Client', 'Lokasi' => 'Location', 'Kapasitas' => 'Capacity', 'Tahun' => 'Year']
      : ['Klien' => 'Klien', 'Lokasi' => 'Lokasi', 'Kapasitas' => 'Kapasitas', 'Tahun' => 'Tahun'];

  $info = array_filter([
      $labelInfo['Klien'] => $portfolio->client,
      $labelInfo['Lokasi'] => $portfolio->location,
      $labelInfo['Kapasitas'] => $portfolio->capacity,
      $labelInfo['Tahun'] => $portfolio->year,
  ], fn ($nilai) => filled($nilai));
@endphp

{{-- ==================== KARTU 1: SAMPUL + INFO + BLOK TEKS/DAFTAR POIN ==================== --}}
<div class="porto-card animate-on-scroll">
  @if ($cover)
    <div class="bg-white p-4">
      <img src="{{ $cover }}" class="w-full h-auto max-h-[300px] object-contain mx-auto rounded-lg" alt="{{ $judul }}">
    </div>
  @endif
  <div class="p-5 md:p-6">
    @if ($portfolio->t('category'))
      <p class="text-[10px] uppercase font-semibold tracking-widest text-[var(--sage-dark)] mb-1">
        {{ $portfolio->t('category') }}</p>
    @endif

    @if ($detail)
      <h1 class="text-lg font-bold text-[var(--forest)] mb-3">{{ $judul }}</h1>
    @else
      <h3 class="text-lg font-bold text-[var(--forest)] mb-3">
        @if ($tautanDetail)
          <a href="{{ $portfolio->url() }}" style="color:inherit;text-decoration:none">{{ $judul }}</a>
        @else
          {{ $judul }}
        @endif
      </h3>
    @endif

    <p class="text-[13px] text-gray-700 leading-relaxed mb-4">{{ $portfolio->t('summary') }}</p>

    @if ($info)
      <div class="grid sm:grid-cols-2 gap-x-6 gap-y-1 mb-4 text-[12px] text-gray-700">
        @foreach ($info as $label => $nilai)
          <p><span class="font-semibold text-[var(--forest)]">{{ $label }}:</span> {{ $nilai }}</p>
        @endforeach
      </div>
    @endif

    @php $i = 0; @endphp
    @while ($i < $jumlah && in_array($blocks[$i]['type'] ?? '', ['rich_text', 'bullet_list'], true))
      @php $block = $blocks[$i]; @endphp
      @if (($block['type'] ?? '') === 'rich_text')
        @php
          $heading = $tr($block['heading'] ?? null);
          $body = $tr($block['body'] ?? null);
        @endphp
        @if (filled($heading))
          <div class="bg-white border border-[var(--sage-dark)] rounded-xl p-4 mb-4">
            <h4 class="text-sm font-semibold text-[var(--forest)] mb-2">{{ $heading }}</h4>
            <p class="text-[12px] text-gray-700 leading-relaxed">{{ $body }}</p>
          </div>
        @else
          <p class="text-[13px] text-gray-700 leading-relaxed mb-4">{{ $body }}</p>
        @endif
      @else
        @php $heading = $tr($block['heading'] ?? null); @endphp
        <div class="bg-[var(--sage-light)] border border-[var(--sage-border)] rounded-xl p-4 mt-4">
          @if (filled($heading))
            <h4 class="text-sm font-semibold text-[var(--forest)] mb-2">{{ $heading }}</h4>
          @endif
          <ul class="text-[12px] text-gray-700 leading-relaxed pl-5 space-y-1 list-check">
            @foreach ($block['items'] ?? [] as $item)
              <li>{{ $tr($item) }}</li>
            @endforeach
          </ul>
        </div>
      @endif
      @php $i++; @endphp
    @endwhile
  </div>
</div>

{{-- ==================== BLOK LAIN: GAMBAR, PROSES, TABEL, GALERI ==================== --}}
@while ($i < $jumlah)
  @php
    $block = $blocks[$i];
    $tipe = $block['type'] ?? '';
    $setelahProses = false;
  @endphp

  @if ($tipe === 'image')
    @php
      $media = \App\Support\Urls::media($block['media'] ?? null);
      $next = $blocks[$i + 1] ?? null;
      $paired = ($next['type'] ?? null) === 'process_steps';
    @endphp
    @if ($media)
      @if ($paired)
        <div class="porto-card animate-on-scroll">
          <div class="bg-white p-4">
            <img src="{{ $media }}" class="w-full h-auto max-h-[300px] object-contain mx-auto rounded-lg"
              alt="{{ $judul }}">
          </div>
          <div class="p-5 md:p-6">
            @include('public.partials.portfolio-process', ['block' => $next, 'tr' => $tr])
          </div>
        </div>
        @php $i += 2; $setelahProses = true; @endphp
      @else
        <div class="bg-white rounded-xl border border-[var(--sage-border)] p-4 animate-on-scroll">
          <img src="{{ $media }}" class="w-full h-auto rounded-lg" alt="{{ $judul }}" loading="lazy">
        </div>
        @php $i++; @endphp
      @endif
    @else
      @php $i += $paired ? 2 : 1; $setelahProses = $paired; @endphp
    @endif

  @elseif ($tipe === 'process_steps')
    <div class="porto-card animate-on-scroll">
      <div class="p-5 md:p-6">
        @include('public.partials.portfolio-process', ['block' => $block, 'tr' => $tr])
      </div>
    </div>
    @php $i++; $setelahProses = true; @endphp

  @elseif ($tipe === 'comparison_table')
    @include('public.partials.portfolio-comparison', ['block' => $block, 'tr' => $tr])
    @php $i++; @endphp

  @elseif ($tipe === 'rich_text')
    @php
      $heading = $tr($block['heading'] ?? null);
      $body = $tr($block['body'] ?? null);
    @endphp
    <div class="porto-card animate-on-scroll">
      <div class="p-5 md:p-6">
        @if (filled($heading))
          <div class="bg-white border border-[var(--sage-dark)] rounded-xl p-4">
            <h4 class="text-sm font-semibold text-[var(--forest)] mb-2">{{ $heading }}</h4>
            <p class="text-[12px] text-gray-700 leading-relaxed">{{ $body }}</p>
          </div>
        @else
          <p class="text-[13px] text-gray-700 leading-relaxed">{{ $body }}</p>
        @endif
      </div>
    </div>
    @php $i++; @endphp

  @elseif ($tipe === 'bullet_list')
    @php $heading = $tr($block['heading'] ?? null); @endphp
    <div class="porto-card animate-on-scroll">
      <div class="p-5 md:p-6">
        <div class="bg-[var(--sage-light)] border border-[var(--sage-border)] rounded-xl p-4">
          @if (filled($heading))
            <h4 class="text-sm font-semibold text-[var(--forest)] mb-2">{{ $heading }}</h4>
          @endif
          <ul class="text-[12px] text-gray-700 leading-relaxed pl-5 space-y-1 list-check">
            @foreach ($block['items'] ?? [] as $item)
              <li>{{ $tr($item) }}</li>
            @endforeach
          </ul>
        </div>
      </div>
    </div>
    @php $i++; @endphp

  @else
    @php $i++; @endphp
  @endif

  @if ($setelahProses && ! $galleryDone && $gallery->isNotEmpty())
    @include('public.partials.portfolio-gallery', ['gallery' => $gallery, 'judul' => $judul, 'tr' => $tr])
    @php $galleryDone = true; @endphp
  @endif
@endwhile

@if (! $galleryDone && $gallery->isNotEmpty())
  @include('public.partials.portfolio-gallery', ['gallery' => $gallery, 'judul' => $judul, 'tr' => $tr])
@endif
