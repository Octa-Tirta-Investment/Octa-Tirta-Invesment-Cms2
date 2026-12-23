@php
    $octaWelcome = session()->has('octa_welcome');
    $octaCompanyName = \App\Providers\Filament\AdminPanelProvider::companyName();
@endphp

<x-filament-panels::page>
    @if ($octaWelcome)
        <div class="octa-welcome" id="octa-welcome" role="status" aria-live="polite">
            <div class="octa-welcome-bg" aria-hidden="true">
                <span class="octa-welcome-orb octa-welcome-orb--one"></span>
                <span class="octa-welcome-orb octa-welcome-orb--two"></span>
                <span class="octa-welcome-grid"></span>
                <span class="octa-welcome-wave"></span>
            </div>

            <div class="octa-welcome-inner">
                <div class="octa-welcome-logo">
                    <span class="octa-welcome-pulse"></span>
                    <span class="octa-welcome-pulse octa-welcome-pulse--delay"></span>

                    @for ($spark = 0; $spark < 12; $spark++)
                        <span
                            class="octa-spark"
                            style="--a: {{ $spark * 30 }}deg; --d: {{ 64 + ($spark % 3) * 22 }}px; --delay: {{ 0.32 + ($spark % 4) * 0.05 }}s;"
                        ></span>
                    @endfor

                    <span class="octa-welcome-logo-tile">
                        <img src="{{ asset('images/logo-octa.png') }}" alt="Logo {{ $octaCompanyName }}">
                    </span>

                    <span class="octa-welcome-check" aria-hidden="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6" d="m5.5 12.5 4.2 4.2 8.8-9.4"/>
                        </svg>
                    </span>
                </div>

                <span class="octa-welcome-pill">
                    <span class="octa-welcome-pill-dot" aria-hidden="true"></span>
                    Login Berhasil
                </span>

                <h1 class="octa-welcome-title">Selamat Datang, {{ $namaPengguna }}!</h1>
                <p class="octa-welcome-sub">Anda berhasil masuk ke Panel Admin {{ $octaCompanyName }}</p>

                <div class="octa-welcome-progress" aria-hidden="true"><span></span></div>
                <p class="octa-welcome-note">Menyiapkan dasbor Anda...</p>
            </div>
        </div>
    @endif

    <div @class(['octa-dash', 'octa-dash--welcome' => $octaWelcome])>
        <header class="octa-dash-head">
            <div>
                <h1 class="octa-dash-title">{{ $sapaan }}, {{ $namaPengguna }}</h1>
                <p class="octa-dash-date">
                    <span>{{ $tanggal }}</span>
                    @if (filled($loginTerakhir))
                        <span class="octa-dash-date-sep" aria-hidden="true">&middot;</span>
                        <span class="octa-dash-last-login">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="8.5" stroke-width="1.7"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 7.5V12l3 2"/>
                            </svg>
                            Login terakhir {{ $loginTerakhir }}
                        </span>
                    @endif
                </p>
            </div>
            <a class="octa-dash-btn octa-dash-btn-outline" href="{{ $tautanWebsite }}" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M19 14v6H4V5h6"/></svg>
                Lihat website
            </a>
        </header>

        <div class="octa-dash-quick">
            @if ($bolehBuatArtikel)
                <a class="octa-dash-btn octa-dash-btn-primary" href="{{ $tautan['artikel_baru'] }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Tulis artikel
                </a>
            @endif
            @if ($bolehBuatMitra)
                <a class="octa-dash-btn octa-dash-btn-outline" href="{{ $tautan['mitra_baru'] }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah mitra
                </a>
            @endif
            @if ($bolehBuatOrang)
                <a class="octa-dash-btn octa-dash-btn-outline" href="{{ $tautan['orang_baru'] }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah orang
                </a>
            @endif
            @if ($bolehKontak)
                <a class="octa-dash-btn octa-dash-btn-outline" href="{{ $tautan['kontak'] }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/></svg>
                    Ubah kontak
                </a>
            @endif
        </div>

        <section class="octa-dash-card octa-dash-strip" aria-label="Ringkasan isi website">
            <a class="octa-dash-stat octa-dash-stat--mitra" href="{{ $tautan['mitra'] }}">
                <span class="octa-dash-stat-icon" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.5-.8a2.2 2.2 0 1 0 0-4.4 2.2 2.2 0 0 0 0 4.4ZM3.8 19.2c.5-2.7 2.6-4.6 5.2-4.6s4.7 1.9 5.2 4.6M15.6 14.9c2 .3 3.7 1.8 4.2 4.1"/>
                    </svg>
                </span>
                <span class="octa-dash-stat-text">
                    <strong class="dash-value">{{ $jumlahMitra }}</strong>
                    <span>Mitra</span>
                </span>
            </a>
            <a class="octa-dash-stat octa-dash-stat--orang" href="{{ $tautan['orang'] }}">
                <span class="octa-dash-stat-icon" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="8" r="3.4" stroke-width="1.8"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5.2 19.2c.7-3 3.4-5 6.8-5s6.1 2 6.8 5"/>
                    </svg>
                </span>
                <span class="octa-dash-stat-text">
                    <strong class="dash-value">{{ $jumlahOrang }}</strong>
                    <span>Data orang</span>
                </span>
            </a>
            <a class="octa-dash-stat octa-dash-stat--terbit" href="{{ $tautan['artikel'] }}">
                <span class="octa-dash-stat-icon" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 4.5h11.5A2.5 2.5 0 0 1 19 7v10a2.5 2.5 0 0 1-2.5 2.5H6.5A1.5 1.5 0 0 1 5 18V4.5Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8.2 9h7M8.2 12.5h7M8.2 16h4"/>
                    </svg>
                </span>
                <span class="octa-dash-stat-text">
                    <strong class="dash-value">{{ $jumlahTerbit }}</strong>
                    <span>Tulisan terbit</span>
                </span>
            </a>
            <a class="octa-dash-stat octa-dash-stat--draf" href="{{ $tautan['artikel'] }}">
                <span class="octa-dash-stat-icon" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m14.5 5.5 4 4L9 19H5v-4L14.5 5.5Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m12.5 7.5 4 4"/>
                    </svg>
                </span>
                <span class="octa-dash-stat-text">
                    <strong class="dash-value">{{ $jumlahDraf }}</strong>
                    <span>Draf</span>
                </span>
            </a>
        </section>

        <section class="octa-dash-card">
            <div class="octa-dash-card-head">
                <h2>
                    Menunggu terbit
                    <span @class(['octa-dash-badge', 'is-zero' => $menunggu->isEmpty()])>{{ $menunggu->count() }}</span>
                </h2>
                <a class="octa-dash-link" href="{{ $tautan['artikel'] }}">Lihat artikel</a>
            </div>

            @if ($menunggu->isEmpty())
                <div class="octa-dash-empty-state">
                    <span class="octa-dash-empty-icon" aria-hidden="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="8.5" stroke-width="1.7"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="m8 12.3 2.7 2.7 5.3-5.7"/>
                        </svg>
                    </span>
                    <p class="octa-dash-empty">Tidak ada yang menunggu. Semua tulisan sudah terbit.</p>
                </div>
            @else
                <ul class="octa-dash-feed">
                    @foreach ($menunggu as $item)
                        <li>
                            <i class="octa-dash-dot {{ $item['status'] === 'Draf' ? 'wait' : '' }}" aria-hidden="true"></i>
                            <p>
                                {{ $item['jenis'] }}: <b>{{ $item['judul'] }}</b>
                                <small>{{ $item['status'] }} · diubah {{ $item['waktu'] }}</small>
                            </p>
                            <a class="octa-dash-action" href="{{ $item['url'] }}">Ubah</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="octa-dash-card">
            <div class="octa-dash-card-head">
                <h2>Ubah isi website</h2>
            </div>
            <ul class="octa-dash-go octa-dash-go-grid">
                <li>
                    <a href="{{ $tautan['artikel'] }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h14v16H5z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
                        <p>Artikel &amp; Blog<small>{{ $jumlahArtikel }} tulisan</small></p>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </li>
                <li>
                    <a href="{{ $tautan['halaman'] }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l4 4v14H6z"/><path d="M9 12h7M9 16h7"/></svg>
                        <p>Halaman<small>Beranda, Tentang Kami, dan halaman tambahan</small></p>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </li>
                <li>
                    <a href="{{ $tautan['layanan'] }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 6a4 4 0 015 5l-9 9-4-4 9-9"/></svg>
                        <p>Layanan<small>{{ $jumlahLayanan }} layanan</small></p>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </li>
                <li>
                    <a href="{{ $tautan['portofolio'] }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V4h6v3"/></svg>
                        <p>Portofolio<small>{{ $jumlahPortofolio }} proyek</small></p>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </li>
                @if ($bolehKontak)
                    <li>
                        <a href="{{ $tautan['menu'] }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
                            <p>Menu<small>{{ $jumlahMenu }} item header &amp; footer</small></p>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    </li>
                    <li>
                        <a href="{{ $tautan['teks'] }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 6h14M12 6v13M9 19h6"/></svg>
                            <p>Teks website<small>Label dan tombol</small></p>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    </li>
                @endif
            </ul>
        </section>
    </div>

    <script>
        (function () {
            const welcome = document.getElementById('octa-welcome');
            const dash = document.querySelector('.octa-dash');
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const counters = document.querySelectorAll('.dash-value');

            function runCounters() {
                counters.forEach(function (element) {
                    const target = parseInt(element.textContent, 10);

                    if (!Number.isFinite(target) || target <= 0) {
                        return;
                    }

                    const duration = 900;
                    const startedAt = performance.now();

                    function tick(now) {
                        const progress = Math.min(1, (now - startedAt) / duration);
                        const eased = 1 - Math.pow(1 - progress, 3);

                        element.textContent = Math.round(target * eased);

                        if (progress < 1) {
                            requestAnimationFrame(tick);
                        } else {
                            element.textContent = target;
                        }
                    }

                    requestAnimationFrame(tick);
                });
            }

            if (welcome) {
                if (prefersReduced) {
                    welcome.remove();
                    dash?.classList.remove('octa-dash--welcome');

                    return;
                }

                setTimeout(function () {
                    welcome.remove();
                }, 3050);

                setTimeout(runCounters, 2450);

                return;
            }

            if (!prefersReduced) {
                setTimeout(runCounters, 320);
            }
        })();
    </script>
</x-filament-panels::page>
