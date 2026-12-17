@verbatim
<script>

    // ============== HERO SLIDER ==============
    const slides = document.querySelectorAll('.hero-slide');
    let currentSlide = 0;

    function showSlide(i) {
      slides.forEach((s, index) => {
        s.classList.toggle('active', index === i);
      });
    }

    if (slides.length > 0) {
      setInterval(() => {
        currentSlide = (currentSlide + 1) % slides.length;
        showSlide(currentSlide);
      }, 7000);
    }
</script>
<script>

    // ============== IMAGE MODAL ==============
    function openModal(img1, img2 = null) {
      document.getElementById("imageModal").classList.remove("hidden");
      document.getElementById("imageModal").classList.add("flex");
      const modal1 = document.getElementById("modalImage1");
      const modal2 = document.getElementById("modalImage2");
      const btn1 = document.getElementById("btn-img1");
      const btn2 = document.getElementById("btn-img2");

      modal1.src = img1;
      modal2.src = img2;

      if (img2 === null) {
        modal2.classList.add("hidden");
        btn1.classList.add("hidden");
        btn2.classList.add("hidden");
      } else {
        modal2.classList.add("hidden");
        btn1.classList.remove("hidden");
        btn2.classList.remove("hidden");
      }
    }

    function closeModal() {
      document.getElementById("imageModal").classList.add("hidden");
      document.getElementById("imageModal").classList.remove("flex");
    }

    function showImg(no) {
      const modal1 = document.getElementById("modalImage1");
      const modal2 = document.getElementById("modalImage2");
      if (no === 1) {
        modal1.classList.remove("hidden");
        modal2.classList.add("hidden");
      } else {
        modal1.classList.add("hidden");
        modal2.classList.remove("hidden");
      }
    }
</script>
@endverbatim
