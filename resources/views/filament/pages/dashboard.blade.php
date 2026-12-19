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

        <section class="octa-dash-card">
            <div class="octa-dash-card-head">
                <h2>Menunggu terbit</h2>
                <a class="octa-dash-link" href="{{ $tautan['artikel'] }}">Lihat artikel</a>
            </div>

            @if ($menunggu->isEmpty())
                <p class="octa-dash-empty">Tidak ada yang menunggu. Semua tulisan sudah terbit.</p>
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
</x-filament-panels::page>
