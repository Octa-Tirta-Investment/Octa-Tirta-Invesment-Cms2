@verbatim
<style>
    * {
      font-family: 'Poppins', sans-serif !important;
    }

    html {
      scroll-behavior: smooth;
    }

    :root {
      --sage-dark: #7CA377;
      --sage-border: #edf1ef;
      --sage-text: #ffffff;
      --sage-light: #E9F5EB;
      --forest: #1E4B33;
    }

    /* ========== NAVBAR ELEGANT ========== */
    .nav-link {
      position: relative;
      padding: 6px 0;
      font-size: 12px;
      white-space: nowrap;
      color: rgba(255, 255, 255, 0.9);
      transition: all 0.3s ease;
    }

    .nav-link::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 50%;
      width: 0;
      height: 2px;
      background: var(--sage-border);
      transition: all 0.3s ease;
      transform: translateX(-50%);
    }

    .nav-link:hover {
      color: #ffffff;
    }

    .nav-link:hover::after {
      width: 100%;
    }

    .nav-link.active {
      color: var(--sage-border);
      font-weight: 600;
    }

    .nav-link.active::after {
      width: 100%;
    }

    /* Dropdown Desktop */
    .nav-dropdown {
      background: #ffffff;
      color: #0b281d;
      border: 1px solid #c9dfd1;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
      border-radius: 12px;
      transform: translateY(10px);
      opacity: 0;
      visibility: hidden;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .group:hover .nav-dropdown {
      transform: translateY(0);
      opacity: 1;
      visibility: visible;
    }

    .nav-dropdown a {
      color: #0b281d;
      transition: all 0.2s ease;
    }

    .nav-dropdown a:hover {
      background: linear-gradient(90deg, #f0fdf4, transparent);
      color: var(--forest);
      padding-left: 20px;
    }

    /* Language Toggle */
    .lang-btn {
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
      transition: all 0.3s ease;
      border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .lang-btn:hover {
      background: rgba(255, 255, 255, 0.15);
    }

    .lang-btn.active {
      background: white;
      color: var(--forest);
      font-weight: 600;
    }

    /* ========== MOBILE MENU ELEGANT ========== */
    #menu-mobile {
      background: linear-gradient(180deg, rgba(124, 163, 119, 0.98) 0%, rgba(30, 75, 51, 0.98) 100%);
      backdrop-filter: blur(20px);
    }

    .mobile-nav-link {
      display: flex;
      align-items: center;
      padding: 14px 20px;
      color: rgba(255, 255, 255, 0.9);
      border-radius: 12px;
      margin: 4px 0;
      transition: all 0.3s ease;
    }

    .mobile-nav-link:hover {
      background: rgba(255, 255, 255, 0.1);
      transform: translateX(8px);
    }

    .mobile-nav-link.active {
      background: rgba(255, 255, 255, 0.15);
      color: white;
      font-weight: 600;
    }

    .mobile-sub-link {
      padding: 10px 20px 10px 40px;
      color: rgba(255, 255, 255, 0.75);
      transition: all 0.3s ease;
    }

    .mobile-sub-link:hover {
      color: white;
      transform: translateX(5px);
    }

    /* ========== SECTION ANIMATIONS ========== */
    .animate-on-scroll {
      opacity: 0;
      transform: translateY(30px);
      transition: all 0.7s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .animate-on-scroll.animated {
      opacity: 1;
      transform: translateY(0);
    }

    .animate-delay-1 {
      transition-delay: 0.1s;
    }

    .animate-delay-2 {
      transition-delay: 0.2s;
    }

    .animate-delay-3 {
      transition-delay: 0.3s;
    }

    .animate-delay-4 {
      transition-delay: 0.4s;
    }

    .animate-fade-up {
      opacity: 0;
      transform: translateY(30px);
      transition: all 0.6s ease-out;
    }

    .animate-fade-up.animated {
      opacity: 1;
      transform: translateY(0);
    }

    /* ========== SECTION STYLING ========== */
    .section-title {
      position: relative;
      display: inline-block;
    }

    .section-title::after {
      content: '';
      position: absolute;
      bottom: -8px;
      left: 50%;
      transform: translateX(-50%);
      width: 50px;
      height: 3px;
      background: linear-gradient(90deg, var(--sage-dark), var(--forest));
      border-radius: 2px;
    }

    /* ========== FOOTER ========== */
    .footer-link {
      transition: all 0.3s ease;
    }

    .footer-link:hover {
      color: white;
      transform: translateX(5px);
    }

    .footer-social-link {
      width: 36px;
      height: 36px;
      border-radius: 9999px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: rgba(255, 255, 255, 0.10);
      color: rgba(255, 255, 255, 0.85);
      transition: all 0.3s ease;
    }

    .footer-social-link:hover {
      background: rgba(255, 255, 255, 0.22);
      color: #ffffff;
      transform: translateY(-2px);
    }
</style>
@endverbatim
