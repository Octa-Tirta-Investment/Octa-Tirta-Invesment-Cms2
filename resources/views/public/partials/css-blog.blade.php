@verbatim
<style>
    /* ========== KARTU BLOG & CO-FOUNDER (diambil dari blog.html lama) ========== */
    .blog-card {
      background: white;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 2px 15px rgba(0, 0, 0, 0.06);
      border: 1px solid rgba(124, 163, 119, 0.15);
      transition: all 0.4s ease;
      display: flex;
      flex-direction: column;
    }

    .blog-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 40px rgba(30, 75, 51, 0.12);
    }

    .founder-card {
      background: white;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
      border: 1px solid rgba(124, 163, 119, 0.2);
      transition: all 0.4s ease;
    }

    .founder-card:hover {
      box-shadow: 0 15px 40px rgba(30, 75, 51, 0.15);
    }

    .founder-img {
      width: 160px;
      height: 160px;
      object-fit: cover;
      border-radius: 16px;
      border: 3px solid var(--sage-light);
    }

    /* ========== DAFTAR ARTIKEL & BLOG (tambahan Tahap 5) ========== */
    .blog-page {
      padding-top: 8px;
    }

    .blog-tabs {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 8px;
      margin-bottom: 20px;
    }

    .blog-tab {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 18px;
      border-radius: 9999px;
      font-size: 13px;
      font-weight: 500;
      color: var(--forest);
      background: #ffffff;
      border: 1px solid rgba(124, 163, 119, 0.35);
      transition: all 0.25s ease;
    }

    .blog-tab:hover {
      background: var(--sage-light);
    }

    .blog-tab.active {
      background: var(--forest);
      border-color: var(--forest);
      color: #ffffff;
      font-weight: 600;
    }

    .blog-tab-count {
      font-size: 11px;
      padding: 1px 7px;
      border-radius: 9999px;
      background: rgba(124, 163, 119, 0.2);
      color: var(--forest);
    }

    .blog-tab.active .blog-tab-count {
      background: rgba(255, 255, 255, 0.22);
      color: #ffffff;
    }

    .blog-filterbar {
      display: flex;
      flex-direction: column;
      gap: 12px;
      margin-bottom: 24px;
    }

    .blog-search {
      display: flex;
      gap: 8px;
      max-width: 520px;
      width: 100%;
      margin: 0 auto;
    }

    .blog-search input[type="search"] {
      flex: 1;
      min-width: 0;
      padding: 10px 18px;
      border-radius: 9999px;
      border: 1px solid rgba(124, 163, 119, 0.35);
      background: #ffffff;
      font-size: 13px;
      color: #1f2937;
      outline: none;
      transition: border-color 0.2s ease;
    }

    .blog-search input[type="search"]:focus {
      border-color: var(--sage-dark);
    }

    .blog-search button {
      padding: 10px 22px;
      border-radius: 9999px;
      background: var(--sage-dark);
      color: #ffffff;
      font-size: 13px;
      font-weight: 600;
      transition: background 0.25s ease;
      cursor: pointer;
    }

    .blog-search button:hover {
      background: var(--forest);
    }

    .blog-cats {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 8px;
    }

    .blog-cat-link {
      font-size: 12px;
      padding: 6px 14px;
      border-radius: 9999px;
      background: #ffffff;
      border: 1px solid rgba(124, 163, 119, 0.3);
      color: var(--forest);
      transition: all 0.2s ease;
    }

    .blog-cat-link:hover {
      background: var(--sage-light);
    }

    .blog-cat-link.active {
      background: var(--sage-light);
      border-color: var(--sage-dark);
      font-weight: 600;
    }

    .blog-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 24px;
    }

    @media (min-width: 640px) {
      .blog-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (min-width: 1024px) {
      .blog-grid {
        grid-template-columns: repeat(3, 1fr);
      }
    }

    .blog-card-cover {
      display: block;
      aspect-ratio: 16 / 9;
      overflow: hidden;
      background: var(--sage-light);
    }

    .blog-card-cover img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
      transition: transform 0.4s ease;
    }

    .blog-card:hover .blog-card-cover img {
      transform: scale(1.04);
    }

    .blog-card-cover-empty {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 100%;
      height: 100%;
      font-size: 11px;
      font-weight: 600;
      letter-spacing: 0.15em;
      text-transform: uppercase;
      color: var(--sage-dark);
    }

    .blog-card-body {
      display: flex;
      flex-direction: column;
      gap: 10px;
      flex: 1;
      padding: 20px;
    }

    .blog-card-meta {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      font-size: 11px;
      color: #6b7280;
    }

    .blog-badge {
      display: inline-block;
      padding: 3px 10px;
      border-radius: 9999px;
      font-size: 10px;
      font-weight: 600;
      letter-spacing: 0.05em;
      text-transform: uppercase;
    }

    .blog-badge-artikel {
      background: var(--forest);
      color: #ffffff;
    }

    .blog-badge-blog {
      background: var(--sage-light);
      color: var(--forest);
    }

    .blog-card-title {
      font-size: 16px;
      font-weight: 700;
      line-height: 1.4;
      color: var(--forest);
    }

    .blog-card-title a:hover {
      text-decoration: underline;
    }

    .blog-card-excerpt {
      flex: 1;
      font-size: 13px;
      line-height: 1.7;
      color: #4b5563;
    }

    .blog-card-foot {
      font-size: 11px;
      color: #6b7280;
    }

    .blog-card-more {
      font-size: 12px;
      font-weight: 600;
      color: var(--sage-dark);
    }

    .blog-card-more:hover {
      color: var(--forest);
    }

    .blog-empty {
      text-align: center;
      background: #ffffff;
      border: 1px dashed rgba(124, 163, 119, 0.5);
      border-radius: 20px;
      padding: 56px 24px;
    }

    .blog-empty-title {
      font-size: 18px;
      font-weight: 700;
      color: var(--forest);
      margin-bottom: 8px;
    }

    .blog-empty-text {
      font-size: 13px;
      color: #6b7280;
      line-height: 1.7;
    }

    .blog-empty-reset {
      display: inline-block;
      margin-top: 18px;
      padding: 9px 22px;
      border-radius: 9999px;
      background: var(--forest);
      color: #ffffff;
      font-size: 12px;
      font-weight: 600;
    }

    .blog-count {
      margin-top: 14px;
      text-align: center;
      font-size: 12px;
      color: #6b7280;
    }

    /* ========== PAGINASI ========== */
    .blog-pagination {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: center;
      gap: 6px;
      margin-top: 32px;
    }

    .blog-page-link {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 36px;
      height: 36px;
      padding: 0 12px;
      border-radius: 10px;
      border: 1px solid rgba(124, 163, 119, 0.35);
      background: #ffffff;
      font-size: 13px;
      color: var(--forest);
      transition: all 0.2s ease;
    }

    a.blog-page-link:hover {
      background: var(--sage-light);
    }

    .blog-page-link.active {
      background: var(--forest);
      border-color: var(--forest);
      color: #ffffff;
      font-weight: 600;
    }

    .blog-page-link.disabled {
      opacity: 0.45;
      pointer-events: none;
    }

    /* ========== DETAIL TULISAN ========== */
    .blog-back {
      display: inline-block;
      margin-bottom: 18px;
      font-size: 12px;
      font-weight: 500;
      color: var(--sage-dark);
    }

    .blog-back:hover {
      color: var(--forest);
    }

    .blog-detail-meta {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
      font-size: 12px;
      color: #6b7280;
      margin-bottom: 12px;
    }

    .blog-detail-title {
      font-size: 26px;
      font-weight: 700;
      line-height: 1.3;
      color: var(--forest);
    }

    @media (min-width: 640px) {
      .blog-detail-title {
        font-size: 32px;
      }
    }

    .blog-detail-lead {
      margin-top: 12px;
      font-size: 15px;
      line-height: 1.8;
      color: #4b5563;
    }

    .blog-detail-cover {
      max-width: 900px;
      margin: 8px auto 0;
      padding: 0 16px;
    }

    .blog-detail-cover img {
      display: block;
      width: 100%;
      height: auto;
      max-height: 460px;
      object-fit: cover;
      border-radius: 18px;
    }

    .blog-related-title {
      margin-bottom: 28px;
    }

    /* Isi tulisan (hasil editor teks kaya yang sudah dibersihkan) */
    .post-isi {
      font-size: 15px;
      line-height: 1.85;
      color: #374151;
      word-break: break-word;
    }

    .post-isi > * + * {
      margin-top: 1.1em;
    }

    .post-isi h1,
    .post-isi h2,
    .post-isi h3,
    .post-isi h4 {
      color: var(--forest);
      font-weight: 700;
      line-height: 1.35;
      margin-top: 1.5em;
    }

    .post-isi h1 { font-size: 26px; }
    .post-isi h2 { font-size: 22px; }
    .post-isi h3 { font-size: 18px; }
    .post-isi h4 { font-size: 16px; }

    .post-isi strong { font-weight: 600; color: #1f2937; }

    .post-isi a {
      color: var(--forest);
      text-decoration: underline;
      text-underline-offset: 2px;
    }

    .post-isi ul,
    .post-isi ol {
      padding-left: 1.5em;
    }

    .post-isi ul { list-style: disc; }
    .post-isi ol { list-style: decimal; }

    .post-isi li + li {
      margin-top: 0.4em;
    }

    .post-isi blockquote {
      border-left: 4px solid var(--sage-dark);
      background: var(--sage-light);
      border-radius: 0 12px 12px 0;
      padding: 10px 18px;
    }

    .post-isi hr {
      border: none;
      border-top: 1px solid rgba(124, 163, 119, 0.4);
    }

    .post-isi img {
      max-width: 100%;
      height: auto;
      border-radius: 12px;
    }

    .post-isi .post-table {
      width: 100%;
      overflow-x: auto;
    }

    .post-isi table {
      width: 100%;
      border-collapse: collapse;
      font-size: 13px;
      line-height: 1.6;
    }

    .post-isi th,
    .post-isi td {
      border: 1px solid rgba(124, 163, 119, 0.4);
      padding: 8px 12px;
      text-align: left;
      vertical-align: top;
    }

    .post-isi th {
      background: var(--sage-light);
      color: var(--forest);
      font-weight: 600;
    }

    .post-isi pre {
      background: var(--forest);
      color: #f3f4f6;
      border-radius: 12px;
      padding: 14px 16px;
      overflow-x: auto;
      font-size: 12.5px;
      line-height: 1.7;
    }

    .post-isi code {
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    }

    .post-isi :not(pre) > code {
      background: var(--sage-light);
      border-radius: 6px;
      padding: 2px 6px;
      font-size: 12.5px;
    }

    /* Banner pratinjau (hanya admin) */
    .pratinjau-banner {
      background: #FFF7E6;
      border-bottom: 1px solid #F5D48A;
      color: #7A4A07;
      padding: 10px 16px;
      text-align: center;
      font-size: 13px;
      line-height: 1.6;
    }

    .pratinjau-banner a {
      font-weight: 600;
      text-decoration: underline;
    }
</style>
@endverbatim
