<div class="grid grid-cols-1 md:grid-cols-2 gap-4 animate-on-scroll">
  @foreach ($gallery as $gambar)
    @php $alt = $gambar->t('caption') ?: $judul; @endphp
    <div class="bg-white rounded-xl border border-[var(--sage-border)] p-3">
      <img src="{{ \App\Support\Urls::media($gambar->image_path) }}" class="w-full h-auto rounded-lg"
        alt="{{ $alt }}" loading="lazy">
    </div>
  @endforeach
</div>
