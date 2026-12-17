@verbatim
<style>
    /* ========== TEAM CARDS (diambil apa adanya dari Manajemen.html lama) ========== */
    .team-card {
      background: white;
      border-radius: 24px;
      padding: 32px 24px;
      text-align: center;
      box-shadow: 0 4px 25px rgba(0, 0, 0, 0.08);
      border: 1px solid rgba(124, 163, 119, 0.15);
      position: relative;
      overflow: hidden;
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .team-card::before {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      height: 5px;
      background: linear-gradient(90deg, var(--sage-dark), var(--forest));
      transform: scaleX(0);
      transition: transform 0.4s ease;
      transform-origin: center;
    }

    .team-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 25px 50px rgba(30, 75, 51, 0.18);
    }

    .team-card:hover::before {
      transform: scaleX(1);
    }

    .team-img-wrapper {
      width: 160px;
      height: 160px;
      margin: 0 auto 24px;
      border-radius: 50%;
      padding: 4px;
      background: linear-gradient(135deg, var(--sage-dark), var(--forest));
      position: relative;
    }

    .team-img-wrapper::after {
      content: '';
      position: absolute;
      inset: 6px;
      border-radius: 50%;
      background: white;
    }

    .team-img-wrapper img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      border-radius: 50%;
      position: relative;
      z-index: 1;
      transition: transform 0.4s ease;
    }

    .team-card:hover .team-img-wrapper img {
      transform: scale(1.05);
    }

    .role-badge,
    .major-badge {
      display: inline-block;
      padding: 6px 16px;
      background: linear-gradient(135deg, var(--sage-light), #d4edda);
      color: var(--forest);
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-top: 12px;
    }

    /* Garis bawah judul di Manajemen.html / tim_ahli.html lama sedikit berbeda
       dari Beranda (lebih lebar & turun 2 px). Disamakan dengan halaman tim lama. */
    .section-title::after {
      bottom: -10px;
      width: 60px;
    }

    /* ========== Tambahan CMS (Tahap 4B) ==========
       Satu baris per tingkat, terpusat, turun baris di layar kecil.
       Lebar kartu mengikuti grid lama: 1 kolom di HP, 2 kolom mulai 640px,
       3 kolom mulai 1024px (sama dengan Manajemen.html). */
    .team-level {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 2rem;
    }

    .team-level + .team-level {
      margin-top: 2rem;
    }

    .team-level > .team-card {
      width: 100%;
    }

    @media (min-width: 640px) {
      .team-level > .team-card {
        width: calc((100% - 2rem) / 2);
      }
    }

    @media (min-width: 1024px) {
      .team-level > .team-card {
        width: calc((100% - 4rem) / 3);
      }
    }

    /* Tim Ahli: ukuran foto & grid mengikuti tim_ahli.html lama
       (foto 140 px, 1 kolom di HP, 3 kolom mulai 768px). */
    .team-page-expert .team-img-wrapper {
      width: 140px;
      height: 140px;
      margin: 0 auto 20px;
    }

    .team-page-expert .team-img-wrapper::after {
      inset: 5px;
    }

    .team-page-expert .team-level > .team-card {
      width: 100%;
    }

    @media (min-width: 768px) {
      .team-page-expert .team-level > .team-card {
        width: calc((100% - 4rem) / 3);
      }
    }
</style>
@endverbatim
