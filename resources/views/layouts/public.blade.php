<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('title', $companyName)</title>
  @include('layouts.partials.meta')
  @if ($faviconUrl)
    <link rel="icon" href="{{ $faviconUrl }}" />
  @endif
  <!-- FONT PREMIUM -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <!-- TAILWIND -->
  <script src="https://cdn.tailwindcss.com"></script>

  @include('layouts.partials.css-common')
  @stack('styles')
</head>

<body class="bg-[var(--sage-light)] text-slate-800">

  @php
    $isEn = app()->getLocale() === 'en';
    $halamanAktifId = $currentKey === 'page' && isset($page) ? $page->id : null;
    $itemActive = fn ($item) => $item->page !== null && ($item->page->key === $currentKey || ($halamanAktifId !== null && $item->page_id === $halamanAktifId));
    $childActive = fn ($item) => $item->children->contains(fn ($c) => $c->page !== null && ($c->page->key === $currentKey || ($halamanAktifId !== null && $c->page_id === $halamanAktifId)));
  @endphp

  <!-- ==================== NAVBAR ELEGANT ==================== -->
  <header class="fixed top-0 inset-x-0 z-50 bg-[var(--sage-dark)] shadow-lg border-b border-white/10">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-[64px] text-white">

        <!-- LOGO -->
        <a href="{{ \App\Support\Urls::home() }}" class="flex items-center gap-2 group">
          <img src="{{ $logoUrl }}"
            class="h-9 w-auto object-contain brightness-110 group-hover:scale-105 transition-transform" alt="{{ $companyName }}">
          <div class="leading-tight">
            <p class="font-bold text-white text-[11px] sm:text-sm tracking-wide">{{ $companyName }}</p>
            <p class="text-[9px] sm:text-[10px] text-white/70 hidden sm:block">{{ $headerTagline }}</p>
          </div>
        </a>

        <!-- DESKTOP MENU -->
        <nav class="hidden lg:flex items-center gap-0.5">
          @foreach ($headerMenu as $item)
            @if ($item->children->isNotEmpty())
              <div class="group relative px-3">
                <button class="nav-link flex items-center gap-1 {{ $itemActive($item) || $childActive($item) ? 'active' : '' }}">
                  {{ $item->t('label') }}
                  <svg class="w-3 h-3 transition-transform group-hover:rotate-180" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                  </svg>
                </button>
                <div class="nav-dropdown absolute top-full left-0 w-48 mt-2 py-2">
                  @foreach ($item->children as $child)
                    <a href="{{ \App\Support\Urls::menu($child) }}" class="block px-4 py-2 text-sm">{{ $child->t('label') }}</a>
                  @endforeach
                </div>
              </div>
            @else
              <a href="{{ \App\Support\Urls::menu($item) }}"
                class="nav-link px-3 {{ $itemActive($item) ? 'active' : '' }}">{{ $item->t('label') }}</a>
            @endif
          @endforeach

          <!-- Language Toggle -->
          <div class="flex items-center gap-1 ml-3">
            <a href="{{ $lang['id'] }}" class="lang-btn inline-block {{ $lang['current'] === 'id' ? 'active' : '' }}" hreflang="id">{{ \App\Support\Teks::get('umum.bahasa_kode_id') }}</a>
            <a href="{{ $lang['en'] }}" class="lang-btn inline-block {{ $lang['current'] === 'en' ? 'active' : '' }}" hreflang="en">{{ \App\Support\Teks::get('umum.bahasa_kode_en') }}</a>
          </div>
        </nav>

        <!-- MOBILE MENU BUTTON -->
        <button id="btn-mobile" class="lg:hidden p-2.5 rounded-xl bg-white/10 hover:bg-white/20 transition-colors">
          <svg id="icon-open" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
          </svg>
          <svg id="icon-close" class="h-6 w-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>

      </div>
    </div>

    <!-- MOBILE MENU -->
    <div id="menu-mobile" class="lg:hidden max-h-0 overflow-hidden transition-all duration-500">
      <nav class="px-4 py-4">
        @foreach ($headerMenu as $item)
          @if ($item->children->isNotEmpty())
            <button type="button" aria-expanded="false"
              class="mobile-nav-link mobile-sub-toggle w-full justify-between {{ $itemActive($item) || $childActive($item) ? 'active' : '' }}">
              <span class="flex items-center">
                @include('layouts.partials.menu-icon', ['key' => $item->page?->key])
                <span>{{ $item->t('label') }}</span>
              </span>
              <svg class="mobile-sub-arrow h-4 w-4 transition-transform" fill="none" stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div class="mobile-sub max-h-0 overflow-hidden transition-all duration-300">
              @foreach ($item->children as $child)
                <a href="{{ \App\Support\Urls::menu($child) }}" class="mobile-sub-link block">{{ $child->t('label') }}</a>
              @endforeach
            </div>
          @else
            <a href="{{ \App\Support\Urls::menu($item) }}"
              class="mobile-nav-link {{ $itemActive($item) ? 'active' : '' }}">
              @include('layouts.partials.menu-icon', ['key' => $item->page?->key])
              {{ $item->t('label') }}
            </a>
          @endif
        @endforeach

        <!-- Language Mobile -->
        <div class="flex items-center justify-center gap-3 mt-6 pt-4 border-t border-white/20">
          <span class="text-white/70 text-sm">{{ \App\Support\Teks::get('umum.bahasa') }}</span>
          <a href="{{ $lang['id'] }}" class="lang-btn inline-block {{ $lang['current'] === 'id' ? 'active' : '' }}" hreflang="id">{{ \App\Support\Teks::get('umum.bahasa_nama_id') }}</a>
          <a href="{{ $lang['en'] }}" class="lang-btn inline-block {{ $lang['current'] === 'en' ? 'active' : '' }}" hreflang="en">{{ \App\Support\Teks::get('umum.bahasa_nama_en') }}</a>
        </div>
      </nav>
    </div>
  </header>

  <!-- Spacer -->
  <div class="h-[64px]"></div>

  @yield('content')

  <!-- ==================== FOOTER ==================== -->
  <footer class="bg-gradient-to-b from-[var(--sage-dark)] to-[var(--forest)] text-white pt-14 pb-8">
    <div class="max-w-6xl mx-auto px-6 grid md:grid-cols-4 gap-10">

      <!-- Logo -->
      <div>
        <img src="{{ $logoUrl }}" class="w-28 mb-4 brightness-110" alt="{{ $companyName }}" loading="lazy">
        <p class="text-[13px] text-white/80 leading-relaxed">{{ $footerTagline }}</p>
        @if (! empty($socialLinks))
          <div class="flex flex-wrap items-center gap-2 mt-4" aria-label="Media sosial">
            @foreach ($socialLinks as $sosial)
              <a href="{{ $sosial['url'] }}" target="_blank" rel="noopener noreferrer"
                class="footer-social-link" title="{{ $sosial['label'] }}" aria-label="{{ $sosial['label'] }}">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  @switch($sosial['key'])
                    @case('instagram')
                      <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z" />
                    @break

                    @case('facebook')
                      <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                    @break

                    @case('linkedin')
                      <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z" />
                    @break

                    @case('youtube')
                      <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z" />
                    @break

                    @case('tiktok')
                      <path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z" />
                    @break

                    @case('whatsapp')
                      <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
                    @break
                  @endswitch
                </svg>
              </a>
            @endforeach
          </div>
        @endif
      </div>

      <!-- Tautan -->
      <div>
        <h3 class="font-bold mb-3 text-base">{{ \App\Support\Teks::get('footer.tautan_cepat') }}</h3>
        <ul class="space-y-2 text-white/80 text-sm">
          @foreach ($footerMenu as $item)
            <li>
              <a href="{{ \App\Support\Urls::menu($item) }}" class="footer-link inline-block">{{ $item->t('label') }}</a>
              @if ($item->children->isNotEmpty())
                <ul class="mt-2 space-y-1 pl-3 text-white/70 text-[13px]">
                  @foreach ($item->children as $child)
                    <li><a href="{{ \App\Support\Urls::menu($child) }}" class="hover:text-white">{{ $child->t('label') }}</a></li>
                  @endforeach
                </ul>
              @endif
            </li>
          @endforeach
        </ul>
      </div>

      <div>
        <h3 class="font-bold mb-3 text-base">{{ \App\Support\Teks::get('footer.layanan') }}</h3>
        <ul class="space-y-2 text-white/80 text-sm">
          @foreach ($footerServices as $service)
            <li>{{ $service->t('title') }}</li>
          @endforeach
        </ul>
      </div>

      <!-- Kontak -->
      <div>
        <h3 class="font-bold mb-3 text-base">{{ \App\Support\Teks::get('footer.kontak') }}</h3>
        <ul class="space-y-2 text-white/80 text-sm">
          <li class="flex items-start gap-2">
            <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
            </svg>
            <span>{{ $address }}</span>
          </li>
          <li class="flex items-center gap-2">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
            <a href="https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to={{ $email }}" target="_blank"
              class="hover:text-white">{{ $email }}</a>
          </li>
          <li class="flex items-center gap-2">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
            </svg>
            @if ($whatsappNumber !== '')
              <a href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener noreferrer" class="hover:text-white transition-colors">{{ \App\Support\Teks::get('umum.telp') }}
                {{ $phoneDisplay }}</a>
            @else
              <span>{{ \App\Support\Teks::get('umum.telp') }} {{ $phoneDisplay }}</span>
            @endif
          </li>
        </ul>
      </div>

    </div>

    <div class="mt-10 text-center text-[11px] text-white/60 border-t border-white/10 pt-4 max-w-6xl mx-auto px-6">
      {{ $copyrightText }}
    </div>
  </footer>

  @if ($audioUrl)
    <!-- MUSIC BACKGROUND -->
    <audio id="bg-music" src="{{ $audioUrl }}" autoplay loop></audio>
  @endif

  <!-- ==================== SCRIPTS ==================== -->
  @include('layouts.partials.js-scroll')
  @include('layouts.partials.js-mobile')
  @stack('scripts')
  @include('layouts.partials.js-music')

</body>

</html>
