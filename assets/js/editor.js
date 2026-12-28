/**
 * Editor teks kaya (rich text editor) untuk isi berita — jogjamedia.id
 * Mandiri tanpa pustaka eksternal: bilah alat + contenteditable yang
 * tersinkronisasi ke <textarea name="isi"> tersembunyi, dilengkapi mode
 * sumber HTML, unggah gambar, dan penghitung kata.
 */
"use strict";

(function () {
  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }

  function initEditor(root) {
    if (root.dataset.editorSiap) return;
    root.dataset.editorSiap = "1";

    const area     = root.querySelector(".editor-area");
    const toolbar  = root.querySelector(".editor-toolbar");
    const sumber   = root.querySelector(".editor-sumber");
    const hitung   = root.querySelector(".editor-hitung .nilai");
    const fileGambar = root.querySelector('input[type="file"]');
    const base     = (root.dataset.base || "").replace(/\/+$/, "");
    const endpoint = root.dataset.endpoint || "upload-gambar.php";
    const textarea = root.parentElement.querySelector('textarea[name="isi"]');

    if (!area || !toolbar || !sumber || !textarea) return;
    if (!fileGambar) return;

    let modeSumber = false;
    let rentanganTersimpan = null;

    // Enter membuat paragraf <p>, bukan <div>
    try { document.execCommand("defaultParagraphSeparator", false, "p"); } catch (e) { /* abaikan */ }

    /* ---------- Inisialisasi konten awal ---------- */
    // Pola tag HTML "sungguhan" — sama seperti POLA_TAG_HTML di includes/fungsi.php
    const POLA_TAG = /<\/?(?:p|div|span|br|b|strong|i|em|u|s|strike|del|ins|sub|sup|hr|h[1-6]|blockquote|pre|ul|ol|li|a|img|figure|figcaption|table|thead|tbody|tr|th|td|caption|font|section|article|mark|small|center)\b[\s>\/]/i;
    let awal = textarea.value;
    if (awal && !POLA_TAG.test(awal)) {
      // Konten lama (teks polos dipisah enter) diubah menjadi paragraf
      awal = awal.split(/\n{1,}/)
        .map(function (p) { return p.trim(); })
        .filter(Boolean)
        .map(function (p) { return "<p>" + escapeHtml(p) + "</p>"; })
        .join("");
    }
    // Path gambar relatif "uploads/..." diberi awalan base agar tampil di editor
    awal = (awal || "").split('src="uploads/').join('src="' + base + '/uploads/');
    area.innerHTML = awal;
    textarea.value = area.innerHTML;

    /* ---------- Util ---------- */
    function perbaruiHitung() {
      if (!hitung) return;
      if (modeSumber) { hitung.textContent = "mode sumber HTML"; return; }
      const teks = area.innerText.trim();
      const kata = teks ? teks.split(/\s+/).filter(Boolean).length : 0;
      hitung.textContent = kata + " kata \u2022 " + teks.length + " karakter";
    }

    function sinkron() {
      let html = area.innerHTML;
      // Simpan path gambar sebagai "uploads/..." (tanpa base) agar mudah dipindah
      html = html.split('src="' + base + '/uploads/').join('src="uploads/');
      textarea.value = html;
      perbaruiHitung();
    }

    function perbaruiKeadaan() {
      if (modeSumber) return;
      ["bold", "italic", "underline", "strikeThrough", "insertUnorderedList", "insertOrderedList"]
        .forEach(function (cmd) {
          const btn = toolbar.querySelector('[data-cmd="' + cmd + '"]');
          if (!btn) return;
          let aktif = false;
          try { aktif = document.queryCommandState(cmd); } catch (e) { /* abaikan */ }
          btn.classList.toggle("aktif", aktif);
        });
      try {
        const blok = (document.queryCommandValue("formatBlock") || "").toLowerCase().replace(/[<>]/g, "");
        toolbar.querySelectorAll("[data-block]").forEach(function (b) {
          b.classList.toggle("aktif", b.dataset.block === blok);
        });
      } catch (e) { /* abaikan */ }
    }

    function jalankan(perintah, nilai) {
      area.focus();
      try { document.execCommand(perintah, false, nilai || null); } catch (e) { /* abaikan */ }
      sinkron();
      perbaruiKeadaan();
    }

    function urlAman(url) {
      return /^(https?:\/\/|mailto:|\/|#)/i.test(String(url || "").trim());
    }

    function simpanSeleksi() {
      const sel = window.getSelection();
      rentanganTersimpan = sel && sel.rangeCount ? sel.getRangeAt(0).cloneRange() : null;
    }

    function pulihkanSeleksi() {
      if (!rentanganTersimpan) return;
      const sel = window.getSelection();
      sel.removeAllRanges();
      sel.addRange(rentanganTersimpan);
    }

    /* ---------- Bilah alat ---------- */
    // preventDefault pada mousedown agar seleksi teks di editor tidak hilang
    toolbar.addEventListener("mousedown", function (e) { e.preventDefault(); });

    toolbar.addEventListener("click", function (e) {
      const btn = e.target.closest("button");
      if (!btn) return;
      if ("modeToggle" in btn.dataset) { toggleSumber(); return; }
      if (modeSumber) return;

      if (btn.dataset.cmd === "createLink") { sisipkanTautan(); return; }
      if (btn.dataset.cmd) { jalankan(btn.dataset.cmd); return; }
      if (btn.dataset.block) { jalankan("formatBlock", "<" + btn.dataset.block + ">"); return; }
      if (btn.dataset.align) { jalankan("justify" + btn.dataset.align); return; }
      if ("gambar" in btn.dataset) { simpanSeleksi(); fileGambar.click(); }
    });

    function sisipkanTautan() {
      const masukan = window.prompt("Masukkan URL tautan (awali dengan https://):", "https://");
      if (masukan === null) return;
      const url = masukan.trim();
      if (url === "") return;
      if (!urlAman(url)) {
        window.alert("URL hanya boleh diawali http://, https://, mailto:, / (relatif), atau #.");
        return;
      }
      const sel = window.getSelection();
      if (sel && sel.isCollapsed) {
        // Tidak ada teks terpilih: sisipkan tautan baru berisi alamatnya
        jalankan("insertHTML", '<a href="' + escapeHtml(url) + '">' + escapeHtml(url) + "</a>");
      } else {
        jalankan("createLink", url);
      }
    }

    /* ---------- Unggah gambar ---------- */
    fileGambar.addEventListener("change", function () {
      const file = this.files && this.files[0];
      this.value = "";
      if (!file) return;
      if (!/^image\//.test(file.type)) { window.alert("Berkas harus berupa gambar (JPG/PNG/WEBP/GIF)."); return; }
      if (file.size > 5 * 1024 * 1024) { window.alert("Ukuran gambar maksimal 5 MB."); return; }

      const btnGambar = toolbar.querySelector("[data-gambar]");
      if (btnGambar) btnGambar.disabled = true;

      const fd = new FormData();
      fd.append("gambar", file);

      fetch(endpoint, { method: "POST", body: fd })
        .then(function (r) { return r.json(); })
        .then(function (hasil) {
          if (hasil && hasil.ok) {
            pulihkanSeleksi();
            const src = base + "/" + hasil.url; // "/jogjamedia/uploads/..." atau "/uploads/..."
            jalankan("insertHTML", '<img src="' + escapeHtml(src) + '" alt="">');
          } else {
            window.alert((hasil && hasil.pesan) || "Gagal mengunggah gambar.");
          }
        })
        .catch(function () { window.alert("Gagal menghubungi server untuk unggah gambar."); })
        .finally(function () { if (btnGambar) btnGambar.disabled = false; });
    });

    /* ---------- Mode sumber HTML ---------- */
    function toggleSumber() {
      modeSumber = !modeSumber;
      root.classList.toggle("mode-sumber", modeSumber);
      if (modeSumber) {
        sumber.value = area.innerHTML;
        textarea.value = sumber.value;
        sumber.focus();
      } else {
        area.innerHTML = sumber.value;
        sinkron();
      }
      perbaruiHitung();
    }

    sumber.addEventListener("input", function () {
      textarea.value = sumber.value;
      perbaruiHitung();
    });

    /* ---------- Pemantau seleksi & fokus ---------- */
    document.addEventListener("selectionchange", perbaruiKeadaan);
    area.addEventListener("focus", function () { root.classList.add("fokus"); });
    area.addEventListener("blur", function () { root.classList.remove("fokus"); });
    area.addEventListener("input", sinkron);

    /* ---------- Validasi sebelum form dikirim ---------- */
    const form = root.closest("form");
    if (form) {
      form.addEventListener("submit", function (e) {
        if (modeSumber) {
          textarea.value = sumber.value;
        } else {
          sinkron();
        }
        const tanpaTag = textarea.value.replace(/<[^>]*>/g, "").trim();
        const adaGambar = /<img[\s>]/i.test(textarea.value);
        if (!tanpaTag && !adaGambar) {
          e.preventDefault();
          window.alert("Isi berita wajib diisi.");
          (modeSumber ? sumber : area).focus();
        }
      });
    }

    perbaruiHitung();
  }

  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".editor-isi").forEach(initEditor);
  });
})();
