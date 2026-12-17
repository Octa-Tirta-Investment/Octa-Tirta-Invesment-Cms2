@verbatim
<style>
    /* Tambahan CMS (Tahap 4A): jumlah logo mitra bisa berubah dari admin.
       Aturan desain lama (.mitra-container) tetap dipakai; hanya kasus satu logo
       yang ditengahkan supaya tidak menggantung di kolom kiri. */
    .mitra-container.mitra-container-single {
      display: flex;
      justify-content: center;
    }

    .mitra-container.mitra-container-single .mitra-item {
      width: 100%;
      max-width: 202px;
    }
</style>
@endverbatim
