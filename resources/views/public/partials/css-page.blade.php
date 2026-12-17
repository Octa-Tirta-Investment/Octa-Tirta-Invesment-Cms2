@verbatim
<style>
    /* ========== KARTU ISI TENTANG KAMI (diambil apa adanya dari tentang.html lama, Tahap 6B) ========== */
    .content-card {
      background: white;
      border-radius: 16px;
      padding: 24px;
      box-shadow: 0 2px 15px rgba(0, 0, 0, 0.06);
      border: 1px solid rgba(124, 163, 119, 0.15);
      position: relative;
      overflow: hidden;
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .content-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 5px;
      height: 100%;
      background: linear-gradient(180deg, var(--sage-dark), var(--forest));
      transform: scaleY(0);
      transition: transform 0.4s ease;
      transform-origin: top;
    }

    .content-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 20px 40px rgba(30, 75, 51, 0.12);
    }

    .content-card:hover::before {
      transform: scaleY(1);
    }

    .content-card:hover .card-icon {
      transform: scale(1.1) rotate(5deg);
    }

    .card-icon {
      transition: all 0.4s ease;
    }

    /* ========== ANIMASI ARAH (dari tentang.html lama) ========== */
    .animate-fade-left {
      opacity: 0;
      transform: translateX(-40px);
      transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .animate-fade-left.animated {
      opacity: 1;
      transform: translateX(0);
    }

    .animate-fade-right {
      opacity: 0;
      transform: translateX(40px);
      transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .animate-fade-right.animated {
      opacity: 1;
      transform: translateX(0);
    }

    .animate-scale {
      opacity: 0;
      transform: scale(0.9);
      transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .animate-scale.animated {
      opacity: 1;
      transform: scale(1);
    }

    /* ========== BLOK HALAMAN BARU (rich_text & text_image, Tahap 6B) ========== */
    .page-block p {
      line-height: 1.75;
    }

    .text-image-img {
      box-shadow: 0 12px 40px rgba(30, 75, 51, 0.18);
    }
</style>
@endverbatim
