<x-filament-panels::page>
    <div class="octa-dash">
        <header class="octa-dash-head">
            <div>
                <h1 class="octa-dash-title">{{ $sapaan }}, {{ $namaPengguna }}</h1>
                <p class="octa-dash-date">{{ $tanggal }}</p>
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
            <a href="{{ $tautan['mitra'] }}">
                <strong class="dash-value">{{ $jumlahMitra }}</strong>
                <span>Mitra</span>
            </a>
            <a href="{{ $tautan['orang'] }}">
                <strong class="dash-value">{{ $jumlahOrang }}</strong>
                <span>Data orang</span>
            </a>
            <a href="{{ $tautan['artikel'] }}">
                <strong class="dash-value">{{ $jumlahTerbit }}</strong>
                <span>Tulisan terbit</span>
            </a>
            <a href="{{ $tautan['artikel'] }}">
                <strong class="dash-value">{{ $jumlahDraf }}</strong>
                <span>Draf</span>
            </a>
        </section>

        <div class="octa-dash-two{{ $bolehLog ? '' : ' octa-dash-two-single' }}">
            @if ($bolehLog)
                <section class="octa-dash-card">
                    <div class="octa-dash-card-head">
                        <h2>Perubahan terbaru</h2>
                        @if ($tautanLog)
                            <a class="octa-dash-link" href="{{ $tautanLog }}">Lihat semua</a>
                        @endif
                    </div>

                    @if ($logItems->isEmpty())
                        <p class="octa-dash-empty">Belum ada aktivitas tercatat.</p>
                    @else
                        <ul class="octa-dash-feed">
                            @foreach ($logItems as $item)
                                <li>
                                    <i class="octa-dash-dot {{ $item['titik'] }}" aria-hidden="true"></i>
                                    <p>
                                        {{ $item['awalan'] }} <b>{{ $item['subjek'] }}</b>@if ($item['akhiran'] !== '') {{ $item['akhiran'] }}@endif
                                        <small>{{ $item['pengguna'] }}</small>
                                    </p>
                                    <time>{{ $item['waktu'] }}</time>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif

            <section class="octa-dash-card">
                <div class="octa-dash-card-head">
                    <h2>Ubah isi website</h2>
                </div>
                <ul class="octa-dash-go">
                    <li>
                        <a href="{{ $tautan['halaman'] }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h9l4 4v14H6z"/><path d="M9 12h7M9 16h7"/></svg>
                            <p>Halaman<small>Beranda, Tentang Kami, dan lainnya</small></p>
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
    </div>
</x-filament-panels::page>
