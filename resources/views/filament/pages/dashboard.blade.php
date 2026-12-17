<x-filament-panels::page>
  <style>
    .octa-dash-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; }

    .octa-dash-card,
    .octa-dash-panel {
      --octa-surface: #fff;
      --octa-border: var(--gray-200, #e5e7eb);
      --octa-text: var(--gray-950, #111827);
      --octa-muted: var(--gray-500, #6b7280);
      --octa-accent: var(--primary-700, #1E4B33);
      --octa-accent-soft: var(--primary-600, #1E4B33);
      --octa-hover-border: var(--primary-300, #86C9A4);
      --octa-divider: var(--gray-100, #f3f4f6);
      --octa-chip-bg: var(--gray-50, #f9fafb);
      --octa-chip-hover: var(--gray-100, #f3f4f6);
      background: var(--octa-surface);
      border: 1px solid var(--octa-border);
      border-radius: 14px;
      color: var(--octa-text);
    }

    .dark .octa-dash-card,
    .dark .octa-dash-panel {
      --octa-surface: var(--gray-900, #18181b);
      --octa-border: var(--gray-800, #27272a);
      --octa-text: var(--gray-100, #f4f4f5);
      --octa-muted: var(--gray-400, #a1a1aa);
      --octa-accent: var(--primary-400, #7FC49A);
      --octa-accent-soft: var(--primary-300, #A6D9B9);
      --octa-hover-border: color-mix(in oklab, var(--primary-400, #7FC49A) 55%, transparent);
      --octa-divider: rgba(255, 255, 255, 0.08);
      --octa-chip-bg: var(--gray-800, #27272a);
      --octa-chip-hover: var(--gray-700, #3f3f46);
    }

    .octa-dash-card {
      padding: 20px;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
      transition: border-color 0.16s ease, box-shadow 0.16s ease;
    }
    .octa-dash-card:hover {
      border-color: var(--octa-hover-border);
      box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
    }
    .dark .octa-dash-card { box-shadow: 0 1px 2px rgba(0, 0, 0, 0.35); }
    .dark .octa-dash-card:hover { box-shadow: 0 8px 22px rgba(0, 0, 0, 0.45); }

    .octa-dash-card .dash-label { font-size: 12px; letter-spacing: .02em; color: var(--octa-muted); text-transform: uppercase; font-weight: 600; }
    .octa-dash-card .dash-value { font-size: 30px; font-weight: 700; color: var(--octa-accent); margin-top: 6px; line-height: 1.1; }
    .octa-dash-card a { display: inline-block; margin-top: 10px; font-size: 12px; font-weight: 600; color: var(--octa-accent-soft); text-decoration: underline; text-underline-offset: 2px; }

    .octa-dash-panel { padding: 20px; margin-top: 20px; }
    .octa-dash-panel h2 { font-size: 15px; font-weight: 700; color: var(--octa-accent); margin: 0 0 12px; }
    .octa-dash-log { width: 100%; border-collapse: collapse; font-size: 13px; }
    .octa-dash-log th { text-align: left; color: var(--octa-muted); font-weight: 600; padding: 8px 6px; border-bottom: 1px solid var(--octa-border); }
    .octa-dash-log td { padding: 8px 6px; border-bottom: 1px solid var(--octa-divider); vertical-align: top; color: var(--octa-text); }
    .octa-dash-log tbody tr:last-child td { border-bottom: 0; }
    .octa-dash-empty { color: var(--octa-muted); font-size: 13px; margin: 0; }
    .octa-dash-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .octa-dash-more { font-size: 12px; font-weight: 600; color: var(--octa-accent-soft); text-decoration: underline; text-underline-offset: 2px; }
    .octa-dash-quick-links { display: flex; gap: 10px; flex-wrap: wrap; }
    .octa-dash-quick-links a {
      display: inline-flex;
      align-items: center;
      padding: 6px 12px;
      border-radius: 8px;
      border: 1px solid var(--octa-border);
      background: var(--octa-chip-bg);
      color: var(--octa-accent-soft);
      font-size: 13px;
      font-weight: 600;
      text-decoration: none;
      transition: border-color 0.16s ease, background 0.16s ease;
    }
    .octa-dash-quick-links a:hover { border-color: var(--octa-hover-border); background: var(--octa-chip-hover); }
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
    <div class="octa-dash-quick-links">
      <a href="{{ $tautan['halaman'] }}">Halaman</a>
      <a href="{{ $tautan['layanan'] }}">Layanan</a>
      <a href="{{ $tautan['portofolio'] }}">Portofolio</a>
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
