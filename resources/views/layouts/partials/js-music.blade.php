@verbatim
<script>

    // ============== MUSIC PERSIST ==============
    const bgMusic = document.getElementById("bg-music");
    if (bgMusic) {
      bgMusic.volume = 0.5;
      const savedTime = parseFloat(localStorage.getItem("octa_bg_music_time") || "0");
      const wasPaused = localStorage.getItem("octa_bg_music_paused") === "true";

      if (!isNaN(savedTime) && savedTime > 0) {
        bgMusic.currentTime = savedTime;
      }

      if (!wasPaused) {
        bgMusic.play().catch(() => {
          document.body.addEventListener("click", () => bgMusic.play().catch(() => { }), { once: true });
        });
      }

      bgMusic.addEventListener("timeupdate", () => localStorage.setItem("octa_bg_music_time", bgMusic.currentTime.toString()));
      bgMusic.addEventListener("pause", () => localStorage.setItem("octa_bg_music_paused", "true"));
      bgMusic.addEventListener("play", () => localStorage.setItem("octa_bg_music_paused", "false"));
    }
</script>
@endverbatim
