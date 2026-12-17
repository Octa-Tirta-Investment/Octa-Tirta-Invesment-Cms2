{{-- Blok teks + gambar halaman baru (Tahap 6B): gambar kiri/kanan, paragraf, tombol opsional. --}}
@php
  $tr = fn ($text) => is_array($text)
      ? (($text[app()->getLocale()] ?? null) ?: ($text['id'] ?? null))
      : $text;

  $gambar = \App\Support\Urls::media($bagian->media_path);
  $posisi = $bagian->data['image_position'] ?? 'kiri';
  $tombol = $bagian->data['button'] ?? [];
  $tombolUrl = trim((string) ($tombol['url'] ?? ''));
  $tombolLabel = $tr($tombol['label'] ?? null);
  $tombolStyle = ($tombol['style'] ?? 'primary') === 'outline' ? 'outline' : 'primary';
@endphp
<section class="max-w-5xl mx-auto px-6 py-10 animate-on-scroll page-block">
  <div class="grid md:grid-cols-2 gap-8 md:gap-12 items-center {{ $gambar ? '' : 'md:grid-cols-1' }}">

    @if ($gambar)
      <div class="overflow-hidden rounded-2xl {{ $posisi === 'kanan' ? 'md:order-2' : '' }}">
        <img src="{{ $gambar }}" alt="{{ $bagian->t('heading') }}"
          class="w-full h-64 sm:h-80 object-cover text-image-img rounded-2xl" loading="lazy">
      </div>
    @endif

    <div class="{{ $gambar ? ($posisi === 'kanan' ? 'md:order-1' : '') : 'max-w-3xl mx-auto text-center' }}">
      @if ($bagian->t('eyebrow'))
        <p class="text-[11px] font-semibold tracking-[0.2em] uppercase mb-2 text-[var(--sage-dark)]">
          {{ $bagian->t('eyebrow') }}</p>
      @endif
      @if ($bagian->t('heading'))
        <h2 class="text-2xl sm:text-3xl font-bold text-[var(--forest)] mb-5 section-title">{{ $bagian->t('heading') }}</h2>
      @endif
      <div class="space-y-4 text-gray-700 text-[15px] leading-relaxed mt-6">
        @foreach ($bagian->paragraphs() as $paragraf)
          <p>{{ $tr($paragraf) }}</p>
        @endforeach
      </div>
      @if ($tombolUrl !== '' && $tombolLabel)
        <a href="{{ \App\Support\Urls::legacyOrExternal($tombolUrl) }}"
          class="mt-7 inline-flex items-center px-6 py-3 rounded-full font-semibold text-sm transition-all {{ $tombolStyle === 'outline' ? 'border-2 border-[var(--forest)] text-[var(--forest)] hover:bg-[var(--forest)] hover:text-white' : 'bg-[var(--forest)] text-white hover:bg-[var(--sage-dark)]' }}">{{ $tombolLabel }}</a>
      @endif
    </div>

  </div>
</section>
