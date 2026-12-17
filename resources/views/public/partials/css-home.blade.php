@verbatim
<style>
    /* ========== HERO SLIDER ========== */
    .hero-slider {
      position: relative;
      overflow: hidden;
      height: 520px;
    }

    @media (min-width: 768px) {
      .hero-slider {
        height: 580px;
      }
    }

    .hero-slide {
      position: absolute;
      inset: 0;
      background-size: cover;
      background-position: center;
      opacity: 0;
      transition: opacity 1.2s ease-in-out;
    }

    .hero-slide.active {
      opacity: 1;
    }

    .hero-slide:not(.video-slide)::after {
      content: "";
      position: absolute;
      inset: 0;
      background: linear-gradient(135deg, rgba(0, 0, 0, 0.35) 0%, rgba(0, 0, 0, 0.2) 100%);
      z-index: 1;
    }

    .hero-slide.video-slide video {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
      z-index: 0;
    }

    .hero-slide.video-slide .video-overlay {
      position: absolute;
      inset: 0;
      background: linear-gradient(135deg, rgba(0, 0, 0, 0.3) 0%, rgba(0, 0, 0, 0.15) 100%);
      z-index: 1;
    }

    /* ========== CARD STYLING ========== */
    .card-premium {
      background: white;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 2px 15px rgba(0, 0, 0, 0.06);
      border: 1px solid rgba(124, 163, 119, 0.15);
      transition: all 0.4s ease;
    }

    .card-premium:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 40px rgba(30, 75, 51, 0.12);
    }

    .card-premium img {
      transition: transform 0.5s ease;
    }

    .card-premium:hover img {
      transform: scale(1.03);
    }

    .card-img-box {
      background: #f8faf9;
      padding: 16px;
    }

    .card-img-box img {
      width: 100%;
      height: auto;
      object-fit: contain;
      border-radius: 8px;
    }

    .card-img-double {
      position: relative;
      height: 180px;
      display: flex;
      justify-content: center;
      align-items: center;
      perspective: 1000px;
    }

    .card-img-double .cert-img {
      position: absolute;
      width: 75%;
      height: auto;
      max-height: 120px;
      object-fit: contain;
      border-radius: 8px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      background: white;
      border: 2px solid rgba(124, 163, 119, 0.2);
    }

    .card-img-double .cert-img:first-child {
      transform: rotate(-6deg) translateX(-10%) translateY(-5%);
      z-index: 1;
    }

    .card-img-double .cert-img:last-child {
      transform: rotate(6deg) translateX(10%) translateY(5%);
      z-index: 2;
    }

    .card-premium:hover .card-img-double .cert-img:first-child {
      transform: rotate(-10deg) translateX(-20%) translateY(-10%) scale(1.05);
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
    }

    .card-premium:hover .card-img-double .cert-img:last-child {
      transform: rotate(10deg) translateX(20%) translateY(10%) scale(1.05);
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
    }

    /* ========== MITRA LOGOS ========== */
    .mitra-container {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 24px;
    }

    @media (min-width: 640px) {
      .mitra-container {
        grid-template-columns: repeat(3, 1fr);
      }
    }

    @media (min-width: 1024px) {
      .mitra-container {
        grid-template-columns: repeat(5, 1fr);
      }
    }

    .mitra-item {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      background: white;
      border-radius: 16px;
      box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
      border: 1px solid rgba(124, 163, 119, 0.15);
      transition: all 0.4s ease;
      height: 100px;
    }

    .mitra-item:hover {
      transform: translateY(-5px);
      box-shadow: 0 12px 30px rgba(30, 75, 51, 0.12);
    }

    .mitra-item img {
      max-height: 55px;
      max-width: 100%;
      width: auto;
      object-fit: contain;
      filter: grayscale(20%);
      opacity: 0.85;
      transition: all 0.4s ease;
    }

    .mitra-item:hover img {
      filter: grayscale(0%);
      opacity: 1;
      transform: scale(1.08);
    }

    /* ========== PORTOFOLIO TEXT ========== */
    #portofolio .space-y-5 p {
      text-align: left;
    }

    @media (min-width: 768px) {
      #portofolio .space-y-5 p {
        text-align: center;
      }
    }
</style>
@endverbatim
