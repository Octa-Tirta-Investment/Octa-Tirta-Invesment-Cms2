@verbatim
<script>

    // ============== SCROLL ANIMATION ==============
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('animated');
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

    document.querySelectorAll('.animate-on-scroll, .animate-fade-up, .animate-fade-left, .animate-fade-right, .animate-scale').forEach(el => {
      observer.observe(el);
    });

    // Trigger hero animations on load
    window.addEventListener('load', () => {
      document.querySelectorAll('.hero-slider .animate-fade-up').forEach(el => {
        el.classList.add('animated');
      });
    });
</script>
@endverbatim
