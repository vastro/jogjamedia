// Script kecil untuk panel admin jogjamedia.id
"use strict";

/** Konfirmasi aksi berbahaya. */
function konfirmasi(event, pesan) {
  if (!window.confirm(pesan || "Lanjutkan aksi ini?")) {
    event.preventDefault();
    return false;
  }
  return true;
}

// Auto slug dari judul (form berita)
document.addEventListener("DOMContentLoaded", function () {
  const judul = document.getElementById("judul");
  const slug = document.getElementById("slug");

  if (judul && slug) {
    let tersentuh = slug.value.length > 0; // tidak menimpa slug yang sudah diedit manual
    slug.addEventListener("input", function () {
      tersentuh = slug.value.length > 0;
    });
    judul.addEventListener("input", function () {
      if (tersentuh) return;
      const s = judul.value
        .toLowerCase()
        .replace(/[^a-z0-9\s-]/g, "")
        .trim()
        .replace(/\s+/g, "-")
        .replace(/-+/g, "-");
      slug.value = s;
    });
  }

  // Pratinjau gambar cover sebelum disimpan
  const fileCover = document.querySelector('input[type="file"][name="cover"]');
  if (fileCover) {
    fileCover.addEventListener("change", function () {
      const file = this.files && this.files[0];
      if (!file || !file.type.startsWith("image/")) return;
      const pratinjauLama = document.querySelector(".pratinjau-cover");
      if (pratinjauLama) pratinjauLama.remove();
      const wadah = document.createElement("div");
      wadah.className = "pratinjau-cover";
      const img = document.createElement("img");
      img.alt = "Pratinjau cover";
      img.src = URL.createObjectURL(file);
      wadah.appendChild(img);
      this.insertAdjacentElement("afterend", wadah);
    });
  }

  // Responsif: dua kolom dashboard jadi satu kolom di layar sempit
  const dua = document.querySelector(".dua-kolom");
  if (dua && window.matchMedia("(max-width: 900px)").matches) {
    dua.style.gridTemplateColumns = "1fr";
  }
});
