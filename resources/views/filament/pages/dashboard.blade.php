<x-filament-panels::page>
  <style>
    .octa-dash-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; }
    .octa-dash-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 18px 20px; color: #111827; }
    .octa-dash-card .dash-label { font-size: 12px; letter-spacing: .02em; color: #6b7280; text-transform: uppercase; font-weight: 600; }
    .octa-dash-card .dash-value { font-size: 30px; font-weight: 700; color: #1E4B33; margin-top: 6px; line-height: 1.1; }
    .octa-dash-card a { display: inline-block; margin-top: 10px; font-size: 12px; color: #1E4B33; text-decoration: underline; }
    .octa-dash-panel { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 18px 20px; margin-top: 20px; color: #111827; }
    .octa-dash-panel h2 { font-size: 15px; font-weight: 700; color: #1E4B33; margin: 0 0 12px; }
    .octa-dash-log { width: 100%; border-collapse: collapse; font-size: 13px; }
    .octa-dash-log th { text-align: left; color: #6b7280; font-weight: 600; padding: 8px 6px; border-bottom: 1px solid #e5e7eb; }
    .octa-dash-log td { padding: 8px 6px; border-bottom: 1px solid #f3f4f6; vertical-align: top; }
    .octa-dash-empty { color: #6b7280; font-size: 13px; margin: 0; }
    .octa-dash-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .octa-dash-more { font-size: 12px; color: #1E4B33; text-decoration: underline; }
  </style>

  <div class="octa-dash-cards">
    <div class="octa-dash-card">
      <div class="dash-label">Mitra</div>
      <div class="dash-value">{{ $jumlahMitra }}</div>
      <a href="{{ $tautan['mitra'] }}">Kelola mitra</a>
    </div>
    <div class="octa-dash-card">
      <div class="dash-label">Data Orang</div>
      <div class="dash-value">{{ $jumlahOrang }}</div>
      <a href="{{ $tautan['orang'] }}">Kelola data orang</a>
    </div>
    <div class="octa-dash-card">
      <div class="dash-label">Artikel &amp; Blog Terbit</div>
      <div class="dash-value">{{ $jumlahTerbit }}</div>
      <a href="{{ $tautan['artikel'] }}">Kelola artikel &amp; blog</a>
    </div>
    <div class="octa-dash-card">
      <div class="dash-label">Artikel &amp; Blog Draf</div>
      <div class="dash-value">{{ $jumlahDraf }}</div>
      <a href="{{ $tautan['artikel'] }}">Lihat draf</a>
    </div>
  </div>

  <div class="octa-dash-panel">
    <h2>Pintasan</h2>
    <div style="display:flex;gap:14px;flex-wrap:wrap;font-size:13px;">
      <a href="{{ $tautan['halaman'] }}" style="color:#1E4B33;text-decoration:underline;">Halaman</a>
      <a href="{{ $tautan['layanan'] }}" style="color:#1E4B33;text-decoration:underline;">Layanan</a>
      <a href="{{ $tautan['portofolio'] }}" style="color:#1E4B33;text-decoration:underline;">Portofolio</a>
    </div>
  </div>

  @if ($bolehLog)
    <div class="octa-dash-panel">
      <div class="octa-dash-head">
        <h2>Perubahan Terbaru</h2>
        <a href="{{ $tautanLog }}" class="octa-dash-more">Lihat semua log aktivitas</a>
      </div>

      @if ($logTerbaru->isEmpty())
        <p class="octa-dash-empty">Belum ada aktivitas tercatat.</p>
      @else
        <div style="overflow-x:auto;">
          <table class="octa-dash-log">
            <thead>
              <tr>
                <th>Waktu</th>
                <th>Pengguna</th>
                <th>Aksi</th>
                <th>Modul</th>
                <th>Data</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($logTerbaru as $log)
                <tr>
                  <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                  <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                  <td>{{ $log->actionLabel() }}</td>
                  <td>{{ $log->moduleLabel() }}</td>
                  <td>{{ $log->subjectTitle() }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  @endif
</x-filament-panels::page>
