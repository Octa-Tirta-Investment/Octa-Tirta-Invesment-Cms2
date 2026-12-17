@verbatim
<style>
    /* ========== PORTFOLIO CARDS (dari portofolio.html lama, Tahap 6C) ========== */
    .porto-card {
      background: white;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 2px 15px rgba(0, 0, 0, 0.06);
      border: 1px solid rgba(124, 163, 119, 0.15);
      transition: all 0.4s ease;
    }

    .porto-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 40px rgba(30, 75, 51, 0.12);
    }

    .porto-card img {
      transition: transform 0.5s ease;
    }

    .porto-card:hover img {
      transform: scale(1.03);
    }

    /* ========== IMAGE GALLERY ========== */
    .img-gallery {
      display: grid;
      grid-template-columns: 1fr;
      gap: 16px;
    }

    @media (min-width: 640px) {
      .img-gallery {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (min-width: 1024px) {
      .img-gallery {
        grid-template-columns: repeat(3, 1fr);
      }
    }

    .img-item {
      border-radius: 12px;
      overflow: hidden;
      border: 1px solid rgba(124, 163, 119, 0.15);
      background: white;
      transition: all 0.3s ease;
    }

    .img-item:hover {
      transform: scale(1.02);
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }

    .img-item img {
      width: 100%;
      height: auto;
      object-fit: contain;
      display: block;
    }

    /* ========== LIST STYLING ========== */
    .list-check li {
      position: relative;
      padding-left: 24px;
    }

    .list-check li::before {
      content: "✓";
      position: absolute;
      left: 0;
      color: var(--forest);
      font-weight: bold;
    }

    /* ========== TABLE STYLING ========== */
    .table-porto {
      font-size: 12px;
    }

    .table-porto th {
      background: var(--forest);
      color: white;
      padding: 10px 12px;
      font-weight: 600;
    }

    .table-porto td {
      padding: 10px 12px;
      border: 1px solid #e5e7eb;
    }

    .table-porto tr:nth-child(even) td {
      background: #f9fafb;
    }
</style>
@endverbatim
