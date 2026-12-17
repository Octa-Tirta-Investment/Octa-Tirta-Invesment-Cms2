{{-- Blok teks halaman baru (Tahap 6B): teks kecil, judul, paragraf dwibahasa. --}}
@php
  $tr = fn ($text) => is_array($text)
      ? (($text[app()->getLocale()] ?? null) ?: ($text['id'] ?? null))
      : $text;
@endphp
<section class="max-w-3xl mx-auto px-6 py-10 text-center page-block animate-on-scroll">
  @if ($bagian->t('eyebrow'))
    <p class="text-[11px] font-semibold tracking-[0.2em] uppercase mb-3 text-[var(--sage-dark)]">
      {{ $bagian->t('eyebrow') }}</p>
  @endif
  @if ($bagian->t('heading'))
    <h2 class="text-2xl sm:text-3xl font-bold text-[var(--forest)] section-title mb-10">{{ $bagian->t('heading') }}</h2>
  @endif
  <div class="space-y-4 text-gray-700 text-[15px] leading-relaxed">
    @foreach ($bagian->paragraphs() as $paragraf)
      <p>{{ $tr($paragraf) }}</p>
    @endforeach
  </div>
</section>
