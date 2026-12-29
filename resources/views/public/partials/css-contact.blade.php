@verbatim
<style>
    /* ========== KARTU KONTAK (diambil apa adanya dari hubungi.html lama, Tahap 6A) ========== */
    .contact-card {
      background: white;
      border-radius: 20px;
      padding: 32px 24px;
      text-align: center;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
      border: 1px solid rgba(124, 163, 119, 0.15);
      position: relative;
      overflow: hidden;
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .contact-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 5px;
      background: linear-gradient(90deg, var(--sage-dark), var(--forest));
      transform: scaleX(0);
      transition: transform 0.4s ease;
      transform-origin: center;
    }

    .contact-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 20px 50px rgba(30, 75, 51, 0.2);
    }

    .contact-card:hover::before {
      transform: scaleX(1);
    }

    .contact-icon {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px;
      transition: all 0.4s ease;
    }

    .contact-card:hover .contact-icon {
      transform: scale(1.1) rotate(5deg);
    }

    .contact-icon.youtube {
      background: linear-gradient(135deg, #FF0000, #CC0000);
    }

    .contact-icon.whatsapp {
      background: linear-gradient(135deg, #25D366, #128C7E);
    }

    .contact-icon.email {
      background: linear-gradient(135deg, #EA4335, #C5221F);
    }

    /* ========== PETA LOKASI ========== */
    .contact-map-card {
      background: white;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
      border: 1px solid rgba(124, 163, 119, 0.15);
    }

    .contact-map-frame {
      width: 100%;
      aspect-ratio: 16 / 9;
      min-height: 260px;
      background: var(--sage-light);
    }

    .contact-map-frame iframe {
      display: block;
      width: 100%;
      height: 100%;
      border: 0;
    }

    .contact-map-footer {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      padding: 20px 24px;
    }

    .contact-map-button {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 12px 20px;
      border-radius: 9999px;
      background: linear-gradient(90deg, var(--sage-dark), var(--forest));
      color: #ffffff;
      font-size: 0.875rem;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .contact-map-button:hover {
      transform: translateY(-2px);
      box-shadow: 0 12px 24px rgba(30, 75, 51, 0.25);
    }
</style>
@endverbatim
