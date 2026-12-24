(function () {
  "use strict";

  var HARGA = {
    penginapan: 1000000,
    transportasi: 1200000,
    makanan: 500000
  };

  var form = document.getElementById("orderForm");
  var inputNama = document.getElementById("nama");
  var inputHp = document.getElementById("hp");
  var inputTanggal = document.getElementById("tanggal");
  var inputWaktu = document.getElementById("waktu");
  var inputPeserta = document.getElementById("peserta");
  var cbPenginapan = document.getElementById("penginapan");
  var cbTransportasi = document.getElementById("transportasi");
  var cbMakanan = document.getElementById("makanan");
  var hargaPaketText = document.getElementById("hargaPaketText");
  var totalTagihanText = document.getElementById("totalTagihanText");
  var rincianEl = document.getElementById("rincian");
  var searchInput = document.getElementById("searchInput");
  var tabelBody = document.getElementById("tabelBody");
  var noSearchResult = document.getElementById("noSearchResult");

  function rupiah(angka) {
    return "Rp " + Number(angka || 0).toLocaleString("id-ID");
  }

  function notify(icon, title, text) {
    if (typeof Swal === "undefined") return;
    return Swal.fire({
      icon: icon,
      title: title,
      text: text,
      confirmButtonColor: "#00b4d8"
    });
  }

  function getSelectedLayanan() {
    var items = [];
    if (cbPenginapan && cbPenginapan.checked) items.push({ label: "Penginapan", harga: HARGA.penginapan });
    if (cbTransportasi && cbTransportasi.checked) items.push({ label: "Transportasi", harga: HARGA.transportasi });
    if (cbMakanan && cbMakanan.checked) items.push({ label: "Service / Makanan", harga: HARGA.makanan });
    return items;
  }

  function hitung() {
    var hari = parseInt(inputWaktu && inputWaktu.value, 10);
    var peserta = parseInt(inputPeserta && inputPeserta.value, 10);
    hari = (hari > 0) ? hari : 0;
    peserta = (peserta > 0) ? peserta : 0;

    var layanan = getSelectedLayanan();
    var hargaPaket = 0;
    for (var i = 0; i < layanan.length; i++) {
      hargaPaket += layanan[i].harga;
    }
    var total = hari * peserta * hargaPaket;

    if (rincianEl) {
      if (layanan.length === 0) {
        rincianEl.innerHTML = '<li class="py-2 text-muted small">Belum ada layanan dipilih.</li>';
      } else {
        var html = "";
        for (var j = 0; j < layanan.length; j++) {
          html += '<li class="d-flex justify-content-between align-items-start py-2 border-bottom">' +
            '<div class="pe-3"><div class="fw-semibold small">' + layanan[j].label + '</div></div>' +
            '<div class="fw-semibold small text-nowrap">' + rupiah(layanan[j].harga) + '</div>' +
            '</li>';
        }
        html += '<li class="d-flex justify-content-between align-items-start py-2">' +
          '<div class="pe-3"><div class="fw-semibold small text-ciremai">Perhitungan Total</div>' +
          '<div class="text-muted" style="font-size: 0.72rem">' + (hari || 0) + ' hari × ' + (peserta || 0) + ' orang × ' + rupiah(hargaPaket) + '</div></div>' +
          '<div class="fw-semibold small text-nowrap text-ciremai">' + rupiah(total) + '</div>' +
          '</li>';
        rincianEl.innerHTML = html;
      }
    }

    if (hargaPaketText) hargaPaketText.textContent = rupiah(hargaPaket);
    if (totalTagihanText) totalTagihanText.textContent = rupiah(total);

    return { hari: hari, peserta: peserta, hargaPaket: hargaPaket, total: total, layananCount: layanan.length };
  }

  function resetForm() {
    if (!form) return;
    form.reset();
    var editId = document.getElementById("editId");
    if (editId) editId.value = "0";
    if (inputWaktu) inputWaktu.value = "1";
    if (inputPeserta) inputPeserta.value = "1";
    if (cbPenginapan) cbPenginapan.checked = false;
    if (cbTransportasi) cbTransportasi.checked = false;
    if (cbMakanan) cbMakanan.checked = false;
    // If currently in edit mode (URL has action=edit), go back to clean form
    if (window.location.search.indexOf("action=edit") !== -1) {
      window.location.href = "index.php#pemesanan";
      return;
    }
    hitung();
  }

  function validateClient(e) {
    var nama = inputNama ? inputNama.value.trim() : "";
    var hp = inputHp ? inputHp.value.trim() : "";
    var tanggal = inputTanggal ? inputTanggal.value : "";
    var hari = parseInt(inputWaktu ? inputWaktu.value : "0", 10);
    var peserta = parseInt(inputPeserta ? inputPeserta.value : "0", 10);
    var layananCount = getSelectedLayanan().length;
    var msg = "";

    if (!nama || !hp || !tanggal) msg = "Nama pemesan, nomor HP, dan tanggal pesan wajib diisi.";
    else if (!/^[0-9+\-\s]{8,20}$/.test(hp)) msg = "Nomor HP tidak valid.";
    else if (!(hari > 0)) msg = "Waktu perjalanan harus lebih dari 0.";
    else if (!(peserta > 0)) msg = "Jumlah peserta harus lebih dari 0.";
    else if (layananCount === 0) msg = "Pilih minimal satu layanan paket wisata.";

    if (msg) {
      e.preventDefault();
      notify("warning", "Data belum valid", msg);
      return false;
    }
    return true;
  }

  // Real-time calculation
  [inputWaktu, inputPeserta, cbPenginapan, cbTransportasi, cbMakanan].forEach(function (el) {
    if (!el) return;
    el.addEventListener("input", hitung);
    el.addEventListener("change", hitung);
  });

  var btnHitung = document.getElementById("btnHitung");
  if (btnHitung) {
    btnHitung.addEventListener("click", function () {
      hitung();
      var hasil = hitung();
      if (hasil.layananCount === 0) {
        notify("info", "Perhitungan", "Pilih minimal satu layanan untuk menghitung total.");
      } else {
        notify("success", "Perhitungan selesai", "Total tagihan: " + rupiah(hasil.total));
      }
    });
  }

  var btnReset = document.getElementById("btnReset");
  if (btnReset) {
    btnReset.addEventListener("click", function () {
      resetForm();
    });
  }

  if (form) {
    form.addEventListener("submit", validateClient);
  }

  // Search/filter table by nama pemesan
  function filterTable() {
    if (!tabelBody) return;
    var keyword = ((searchInput && searchInput.value) || "").trim().toLowerCase();
    var rows = tabelBody.querySelectorAll("tr[data-row='pesanan']");
    var visible = 0;

    rows.forEach(function (row) {
      var nama = (row.getAttribute("data-nama") || "").toLowerCase();
      var match = keyword === "" || nama.indexOf(keyword) !== -1;
      row.style.display = match ? "" : "none";
      if (match) visible++;
    });

    if (noSearchResult) {
      var hasData = rows.length > 0;
      noSearchResult.classList.toggle("d-none", !(hasData && visible === 0));
    }
  }

  if (searchInput) {
    searchInput.addEventListener("input", filterTable);
  }

  // Delete confirmation with SweetAlert2
  function bindDeleteButtons() {
    var buttons = document.querySelectorAll(".btn-hapus");
    buttons.forEach(function (btn) {
      btn.addEventListener("click", function (e) {
        e.preventDefault();
        var href = btn.getAttribute("href");
        var nama = btn.getAttribute("data-nama") || "pesanan ini";
        if (typeof Swal === "undefined") {
          if (window.confirm("Anda yakin akan hapus?")) window.location.href = href;
          return;
        }
        Swal.fire({
          icon: "warning",
          title: "Hapus pesanan?",
          text: "Anda yakin akan hapus?",
          showCancelButton: true,
          confirmButtonText: "Ya, hapus",
          cancelButtonText: "Batal",
          confirmButtonColor: "#dc3545",
          cancelButtonColor: "#6c757d",
          reverseButtons: true
        }).then(function (result) {
          if (result.isConfirmed) {
            window.location.href = href;
          }
        });
      });
    });
  }

  // Flash message from PHP
  function showFlash() {
    var flash = window.APP_FLASH || {};
    if (!flash.type || !flash.message) return;
    var icon = flash.type === "success" ? "success" : "error";
    var title = flash.type === "success" ? "Berhasil" : "Gagal";
    notify(icon, title, flash.message);
  }

  // Navbar interaktif
  var navbar = document.getElementById("mainNavbar");
  var navbarCollapse = document.getElementById("navCiremai");
  var navLinks = document.querySelectorAll(".navbar-ciremai .nav-link");
  var navSections = Array.prototype.slice.call(navLinks)
    .map(function (link) { return document.querySelector(link.getAttribute("href")); })
    .filter(Boolean);

  navLinks.forEach(function (link) {
    link.addEventListener("click", function () {
      navLinks.forEach(function (l) { l.classList.remove("active"); });
      link.classList.add("active");
      if (navbarCollapse && navbarCollapse.classList.contains("show") && typeof bootstrap !== "undefined") {
        bootstrap.Collapse.getOrCreateInstance(navbarCollapse).hide();
      }
    });
  });

  if ("IntersectionObserver" in window) {
    var spy = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          navLinks.forEach(function (l) {
            l.classList.toggle("active", l.getAttribute("href") === "#" + entry.target.id);
          });
        }
      });
    }, { rootMargin: "-45% 0px -50% 0px", threshold: 0 });
    navSections.forEach(function (sec) { spy.observe(sec); });
  }

  function handleNavbarScroll() {
    if (!navbar) return;
    if (window.scrollY > 20) navbar.classList.add("navbar-scrolled");
    else navbar.classList.remove("navbar-scrolled");
  }
  window.addEventListener("scroll", handleNavbarScroll);
  handleNavbarScroll();

  // Back to top
  var backToTop = document.getElementById("backToTop");
  window.addEventListener("scroll", function () {
    if (!backToTop) return;
    if (window.scrollY > 350) backToTop.classList.add("show");
    else backToTop.classList.remove("show");
  });
  if (backToTop) {
    backToTop.addEventListener("click", function () {
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
  }

  // AOS
  if (typeof AOS !== "undefined") {
    AOS.init({ duration: 700, once: true, offset: 80 });
  }

  // Init
  bindDeleteButtons();
  hitung();
  filterTable();
  showFlash();

  // If server returned validation error on POST, scroll to form
  var flash = window.APP_FLASH || {};
  if (flash.type === "error" && flash.message) {
    var pemesanan = document.getElementById("pemesanan");
    if (pemesanan && window.location.search.indexOf("action=edit") === -1) {
      // keep position near form for user correction
      setTimeout(function () { pemesanan.scrollIntoView({ behavior: "smooth" }); }, 200);
    }
  }
})();
