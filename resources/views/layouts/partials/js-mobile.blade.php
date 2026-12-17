@verbatim
<script>

    // ============== MOBILE MENU ==============
    const btnMobile = document.getElementById("btn-mobile");
    const menuMobile = document.getElementById("menu-mobile");
    const iconOpen = document.getElementById("icon-open");
    const iconClose = document.getElementById("icon-close");

    menuMobile.style.maxHeight = "0px";

    btnMobile.addEventListener("click", () => {
      const isOpen = menuMobile.classList.toggle("open");
      menuMobile.style.maxHeight = isOpen ? menuMobile.scrollHeight + "px" : "0px";
      iconOpen.classList.toggle("hidden");
      iconClose.classList.toggle("hidden");
    });

    // Mobile dropdown: berlaku untuk semua menu yang punya submenu (Tahap 6A)
    document.querySelectorAll(".mobile-sub-toggle").forEach((btn) => {
      const sub = btn.nextElementSibling;
      const arrow = btn.querySelector(".mobile-sub-arrow");

      if (!sub) return;

      sub.style.maxHeight = "0px";

      btn.addEventListener("click", () => {
        const isOpen = sub.style.maxHeight !== "0px";
        sub.style.maxHeight = isOpen ? "0px" : sub.scrollHeight + "px";
        btn.setAttribute("aria-expanded", isOpen ? "false" : "true");
        if (arrow) arrow.style.transform = isOpen ? "rotate(0deg)" : "rotate(180deg)";
        if (menuMobile.classList.contains("open")) {
          menuMobile.style.maxHeight = menuMobile.scrollHeight + "px";
        }
      });
    });
</script>
@endverbatim
