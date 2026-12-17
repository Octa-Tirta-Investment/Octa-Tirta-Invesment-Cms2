<article class="blog-card animate-on-scroll{{ ($delay ?? 0) ? ' animate-delay-'.min($delay, 4) : '' }}">
  <a href="{{ $post->url() }}" class="blog-card-cover" tabindex="-1" aria-hidden="true">
    @if ($post->cover_path)
      <img src="{{ $post->coverUrl() }}" alt="{{ $post->t('title') }}" loading="lazy">
    @else
      <span class="blog-card-cover-empty">{{ \App\Support\Teks::get($post->typeTeksKey()) }}</span>
    @endif
  </a>

  <div class="blog-card-body">
    <div class="blog-card-meta">
      <span class="blog-badge blog-badge-{{ $post->type }}">{{ \App\Support\Teks::get($post->typeTeksKey()) }}</span>
      @if ($post->category)
        <span class="blog-cat">{{ $post->category->t('name') }}</span>
      @endif
    </div>

    <h2 class="blog-card-title">
      <a href="{{ $post->url() }}">{{ $post->t('title') }}</a>
    </h2>

    <p class="blog-card-excerpt">{{ $post->excerptText(150) }}</p>

    <div class="blog-card-foot">
      @if ($post->publishedDateLabel())
        <span>{{ $post->publishedDateLabel() }}</span>
      @endif
      @if ($post->author_name)
        <span> · {{ $post->author_name }}</span>
      @endif
    </div>

    <a class="blog-card-more" href="{{ $post->url() }}">{{ \App\Support\Teks::get('blog.baca_selengkapnya') }} →</a>
  </div>
</article>
