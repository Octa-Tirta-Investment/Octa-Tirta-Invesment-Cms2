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
            <a href="https://wa.me/{{ $whatsappNumber }}" target="_blank" class="hover:text-white transition-colors">{{ \App\Support\Teks::get('umum.telp') }}
              {{ $phoneDisplay }}</a>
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
