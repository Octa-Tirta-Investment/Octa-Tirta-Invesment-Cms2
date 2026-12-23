@php
    $companyName = $companyName ?? 'PT. OCTA TIRTA INVESTMENT';

    $modules = [
        [
            'title' => 'Konten Website',
            'desc' => 'Halaman, layanan, dan portofolio',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18.5v-13Z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M7.5 8.5h9M7.5 12h9M7.5 15.5h5" />',
        ],
        [
            'title' => 'Artikel & Blog',
            'desc' => 'Tulis, jadwalkan, terbitkan',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M5 4.5h11.5A2.5 2.5 0 0 1 19 7v10a2.5 2.5 0 0 1-2.5 2.5H6.5A1.5 1.5 0 0 1 5 18V4.5Z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M8.2 8h7M8.2 11.5h7M8.2 15h4" />',
        ],
        [
            'title' => 'Media & Unggahan',
            'desc' => 'Foto, video, dan dokumen',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 16.5V7.5A1.5 1.5 0 0 1 5.5 6h13A1.5 1.5 0 0 1 20 7.5v9a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 16.5Z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m5 15 4.2-4.2a1 1 0 0 1 1.4 0L14 14.2m-1.8-1.8 1.9-1.9a1 1 0 0 1 1.4 0L19 14" /><circle cx="15.5" cy="9.5" r="1.2" fill="currentColor" />',
        ],
        [
            'title' => 'Mitra & Tim Ahli',
            'desc' => 'Manajemen, mitra, sertifikat',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.5-.8a2.2 2.2 0 1 0 0-4.4 2.2 2.2 0 0 0 0 4.4ZM3.8 19.2c.5-2.7 2.6-4.6 5.2-4.6s4.7 1.9 5.2 4.6M15.6 14.9c2 .3 3.7 1.8 4.2 4.1" />',
        ],
        [
            'title' => 'Akses Terkontrol',
            'desc' => 'Peran Super Admin & Editor',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 3.5 18.5 6v5.4c0 4.2-2.7 7.5-6.5 9.1-3.8-1.6-6.5-4.9-6.5-9.1V6L12 3.5Z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m9.2 12.1 2 2 3.6-3.8" />',
        ],
        [
            'title' => 'Log Aktivitas',
            'desc' => 'Pantau setiap perubahan',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4.5 6.2h15M4.5 12h15M4.5 17.8h8" /><circle cx="17" cy="17.8" r="2.2" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m18.6 19.4 1.5 1.5" />',
        ],
    ];

    $ticker = ['Halaman', 'Layanan', 'Portofolio', 'Artikel & Blog', 'Mitra', 'Tim Ahli', 'Sertifikat', 'Media', 'Menu', 'Pengguna', 'Log Aktivitas'];

    $bubbles = [
        ['x' => '6%', 'size' => '10px', 'dur' => '17s', 'delay' => '-2s', 'drift' => '22px'],
        ['x' => '14%', 'size' => '6px', 'dur' => '21s', 'delay' => '-9s', 'drift' => '-18px'],
        ['x' => '23%', 'size' => '14px', 'dur' => '24s', 'delay' => '-5s', 'drift' => '28px'],
        ['x' => '31%', 'size' => '7px', 'dur' => '19s', 'delay' => '-14s', 'drift' => '-24px'],
        ['x' => '39%', 'size' => '5px', 'dur' => '23s', 'delay' => '-7s', 'drift' => '16px'],
        ['x' => '47%', 'size' => '11px', 'dur' => '18s', 'delay' => '-11s', 'drift' => '-30px'],
        ['x' => '55%', 'size' => '8px', 'dur' => '22s', 'delay' => '-3s', 'drift' => '20px'],
        ['x' => '63%', 'size' => '13px', 'dur' => '25s', 'delay' => '-16s', 'drift' => '-22px'],
        ['x' => '71%', 'size' => '6px', 'dur' => '20s', 'delay' => '-8s', 'drift' => '26px'],
        ['x' => '79%', 'size' => '9px', 'dur' => '23s', 'delay' => '-13s', 'drift' => '-16px'],
        ['x' => '87%', 'size' => '5px', 'dur' => '18s', 'delay' => '-4s', 'drift' => '18px'],
        ['x' => '93%', 'size' => '12px', 'dur' => '26s', 'delay' => '-19s', 'drift' => '-24px'],
        ['x' => '19%', 'size' => '4px', 'dur' => '15s', 'delay' => '-6s', 'drift' => '12px'],
        ['x' => '67%', 'size' => '4px', 'dur' => '16s', 'delay' => '-10s', 'drift' => '-12px'],
    ];
@endphp

<section class="octa-auth-brand" aria-label="Tentang panel admin {{ $companyName }}">
    <div class="octa-auth-brand-bg" aria-hidden="true">
        <span class="octa-aurora octa-aurora--one"></span>
        <span class="octa-aurora octa-aurora--two"></span>
        <span class="octa-aurora octa-aurora--three"></span>
        <span class="octa-auth-grid"></span>
        <span class="octa-beam"></span>

        <img
            src="{{ asset('images/logo-octa.png') }}"
            alt=""
            class="octa-brand-watermark"
        >

        <span class="octa-bubbles">
            @foreach ($bubbles as $bubble)
                <span
                    class="octa-bubble"
                    style="--x: {{ $bubble['x'] }}; --size: {{ $bubble['size'] }}; --dur: {{ $bubble['dur'] }}; --delay: {{ $bubble['delay'] }}; --drift: {{ $bubble['drift'] }};"
                ></span>
            @endforeach
        </span>

        <svg class="octa-auth-waves" viewBox="0 0 2880 380" preserveAspectRatio="none" focusable="false">
            <g class="octa-wave-layer octa-wave-layer--back">
                <path d="M0,190 C240,120 420,250 720,190 C1020,130 1200,250 1440,180 L1440,380 L0,380 Z"></path>
                <path d="M1440,180 C1680,120 1860,250 2160,190 C2460,130 2640,250 2880,180 L2880,380 L1440,380 Z"></path>
            </g>
            <g class="octa-wave-layer octa-wave-layer--mid">
                <path d="M0,240 C260,170 480,290 760,230 C1040,170 1240,280 1440,220 L1440,380 L0,380 Z"></path>
                <path d="M1440,220 C1700,170 1920,290 2200,230 C2480,170 2680,280 2880,220 L2880,380 L1440,380 Z"></path>
            </g>
            <g class="octa-wave-layer octa-wave-layer--front">
                <path d="M0,290 C220,230 460,330 740,280 C1020,230 1220,320 1440,270 L1440,380 L0,380 Z"></path>
                <path d="M1440,270 C1660,230 1900,330 2180,280 C2460,230 2660,320 2880,270 L2880,380 L1440,380 Z"></path>
            </g>
        </svg>
    </div>

    <div class="octa-auth-brand-inner">
        <header class="octa-auth-brand-top">
            <span class="octa-auth-logo-wrap">
                <span class="octa-logo-ring"></span>
                <span class="octa-logo-ring octa-logo-ring--delay"></span>
                <img
                    src="{{ asset('images/logo-octa.png') }}"
                    alt="Logo {{ $companyName }}"
                    class="octa-auth-logo"
                >
            </span>

            <span class="octa-auth-brand-id">
                <span class="octa-auth-overline">{{ $companyName }}</span>
                <span class="octa-auth-kicker">Panel Manajemen Konten</span>
            </span>
        </header>

        <div class="octa-auth-brand-copy">
            <h2 class="octa-auth-brand-title">
                <span class="octa-auth-title-line">Kelola Konten Website</span>
                <span class="octa-auth-title-line octa-auth-title-accent">Lebih Rapi &amp; Terkendali</span>
            </h2>

            <p class="octa-auth-brand-subtitle">Water Engineering &amp; Environmental Solution</p>

            <p class="octa-auth-brand-desc">
                Kelola halaman, artikel, portofolio, layanan, mitra, dan media website perusahaan
                dalam satu panel yang aman dan terorganisir.
            </p>
        </div>

        <ul class="octa-auth-features" role="list">
            @foreach ($modules as $index => $module)
                <li class="octa-auth-feature" style="--i: {{ $index }};">
                    <span class="octa-auth-feature-icon" aria-hidden="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            {!! $module['icon'] !!}
                        </svg>
                    </span>
                    <span class="octa-auth-feature-text">
                        <strong>{{ $module['title'] }}</strong>
                        <span>{{ $module['desc'] }}</span>
                    </span>
                </li>
            @endforeach
        </ul>

        <div class="octa-auth-mobile-pills" aria-hidden="true">
            <span>Konten</span>
            <span>Media</span>
            <span>Akses</span>
            <span>Artikel</span>
        </div>

        <div class="octa-auth-marquee" aria-hidden="true">
            <div class="octa-auth-marquee-track">
                @for ($repeat = 0; $repeat < 2; $repeat++)
                    @foreach ($ticker as $item)
                        <span class="octa-auth-marquee-item">{{ $item }}</span>
                    @endforeach
                @endfor
            </div>
        </div>

    </div>
</section>
