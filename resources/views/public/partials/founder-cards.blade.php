{{-- Bagian CO-FOUNDERS halaman Blog (blog.html lama), datanya dari page_sections type founder_cards. --}}
@if ($bagian && ! empty($bagian->data['items']))
  @php $locale = app()->getLocale(); @endphp
  <section class="max-w-4xl mx-auto px-4 py-10 space-y-8">
    @foreach ($bagian->data['items'] as $item)
      <div class="founder-card p-6 md:p-8 animate-on-scroll {{ $loop->even ? 'animate-fade-right' : 'animate-fade-left' }}">
        <div class="flex flex-col {{ $loop->even ? 'md:flex-row-reverse' : 'md:flex-row' }} gap-6 items-center">
          <img src="{{ \App\Support\Urls::media($item['media'] ?? null) }}" alt="{{ $item['name'] }}" class="founder-img" loading="lazy">
          <div class="flex-1 text-center md:text-left">
            <p class="text-[10px] uppercase tracking-widest text-[var(--sage-dark)] font-semibold mb-1">{{ ($item['position'][$locale] ?? null) ?: ($item['position']['id'] ?? '') }}</p>
            <h3 class="text-lg font-bold text-[var(--forest)] mb-4">{{ $item['name'] }}</h3>
            <div class="text-[13px] text-gray-700 leading-relaxed space-y-3">
              @foreach ($item['paragraphs'] ?? [] as $paragraf)
                <p>{{ ($paragraf[$locale] ?? null) ?: ($paragraf['id'] ?? '') }}</p>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    @endforeach
  </section>
@endif
