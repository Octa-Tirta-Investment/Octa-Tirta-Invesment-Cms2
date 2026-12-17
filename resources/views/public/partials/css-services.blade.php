@verbatim
<style>
    /* ========== SERVICE CARDS (dari layanan.html lama, Tahap 6C) ========== */
    .service-card {
      background: white;
      border-radius: 16px;
      padding: 28px;
      box-shadow: 0 2px 15px rgba(0, 0, 0, 0.06);
      border: 1px solid rgba(124, 163, 119, 0.15);
      position: relative;
      overflow: hidden;
      transition: all 0.4s ease;
    }

    .service-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 4px;
      background: linear-gradient(90deg, var(--sage-dark), var(--forest));
      transform: scaleX(0);
      transition: transform 0.4s ease;
      transform-origin: left;
    }

    .service-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 20px 40px rgba(30, 75, 51, 0.15);
    }

    .service-card:hover::before {
      transform: scaleX(1);
    }
</style>
@endverbatim
