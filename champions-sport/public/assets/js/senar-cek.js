// Cek status pesanan senar dari halaman publik.
// Hanya jalan kalau form cek tersedia (pelanggan sudah login).
(function () {
  "use strict";

  const form = document.getElementById("formCekSenar");
  if (!form) return;

  const input = document.getElementById("cekHp");
  const tombol = document.getElementById("cekTombol");
  const tombolUlang = document.getElementById("cekUlang");
  const hasil = document.getElementById("cekHasil");
  const metaCsrf = document.querySelector('meta[name="csrf-token"]');
  const csrf = metaCsrf ? metaCsrf.getAttribute("content") : "";

  const URL_CEK = form.getAttribute("action") || "/senar/cek";
  const URL_LOGIN = form.dataset.loginUrl || "/senar/masuk";
  const JEDA_REFRESH = 30000;

  const URUTAN_STATUS = ["antre", "dikerjakan", "selesai", "diambil"];
  const LABEL_STATUS = {
    antre: "Antre",
    dikerjakan: "Dikerjakan",
    selesai: "Selesai",
    diambil: "Diambil",
  };
  const KELAS_STATUS = {
    antre: "info",
    dikerjakan: "warn",
    selesai: "ok",
    diambil: "muted",
  };
  const LABEL_BAYAR = {
    lunas: "Lunas",
    paid: "Lunas",
    belum_lunas: "Belum lunas",
    pending: "Menunggu pembayaran",
    menunggu_qris: "Menunggu pembayaran QRIS",
  };
  const KELAS_BAYAR = {
    lunas: "ok",
    paid: "ok",
    belum_lunas: "bad",
    pending: "warn",
    menunggu_qris: "warn",
  };
  const LABEL_METODE = {
    tunai: "Tunai",
    qris: "QRIS",
  };

  const fmtRupiah = new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  });

  const fmtTanggal = new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    timeZone: "Asia/Makassar",
  });

  let timer = null;
  let sedangCek = false;
  let nomorTerakhir = "";
  let bolehRefresh = false;

  function el(tag, kelas, teks) {
    const node = document.createElement(tag);
    if (kelas) node.className = kelas;
    if (teks !== undefined && teks !== null) node.textContent = String(teks);
    return node;
  }

  function formatRupiah(nilai) {
    const angka = Number(nilai);
    if (!Number.isFinite(angka) || angka === 0) return "—";
    return fmtRupiah.format(angka);
  }

  function formatTanggal(iso) {
    if (!iso) return "—";
    const tanggal = new Date(iso);
    if (Number.isNaN(tanggal.getTime())) return "—";
    return fmtTanggal.format(tanggal) + " WITA";
  }

  function tampilkanPesan(teks, jenis) {
    hasil.replaceChildren();
    const p = el("p", "cek-pesan" + (jenis ? " " + jenis : ""), teks);
    hasil.appendChild(p);
    return p;
  }

  function tampilkanPesanLogin(teks) {
    const p = tampilkanPesan(teks, "error");
    const link = el("a", "", "Login");
    link.href = URL_LOGIN;
    p.appendChild(document.createTextNode(" "));
    p.appendChild(link);
  }

  function buatStepper(status) {
    const wrap = el("div", "cek-stepper");
    wrap.setAttribute("aria-label", "Progres pengerjaan");
    const posisi = Math.max(0, URUTAN_STATUS.indexOf(status));

    URUTAN_STATUS.forEach(function (nama, index) {
      let kelas = "cek-step";
      if (index < posisi) kelas += " lewat";
      if (index === posisi) kelas += " aktif";

      const langkah = el("div", kelas);
      langkah.appendChild(el("span", "dot"));
      langkah.appendChild(el("span", "label", LABEL_STATUS[nama] || nama));
      wrap.appendChild(langkah);
    });

    return wrap;
  }

  function buatBarisMeta(label, nilai) {
    const item = el("div", "cek-meta-item");
    item.appendChild(el("span", "lbl", label));
    item.appendChild(el("span", "val", nilai));
    return item;
  }

  function buatKartu(order) {
    const kartu = el("article", "cek-order ios-glass");

    const kepala = el("div", "cek-order-head");
    const judul = el("div", "cek-order-judul");
    judul.appendChild(el("h3", "", order.raket || "Raket tanpa nama"));
    judul.appendChild(
      el(
        "div",
        "cek-senar",
        (order.senar || "Senar") + " · " + (order.tarikan ?? "—") + " lbs"
      )
    );
    kepala.appendChild(judul);
    kepala.appendChild(el("div", "cek-total", formatRupiah(order.total)));
    kartu.appendChild(kepala);

    const badges = el("div", "cek-badges");
    badges.appendChild(
      el(
        "span",
        "cek-badge " + (KELAS_STATUS[order.status] || "muted"),
        LABEL_STATUS[order.status] || order.status || "—"
      )
    );
    badges.appendChild(
      el(
        "span",
        "cek-badge " + (KELAS_BAYAR[order.bayar] || "muted"),
        LABEL_BAYAR[order.bayar] || order.bayar || "—"
      )
    );
    kartu.appendChild(badges);

    kartu.appendChild(buatStepper(order.status));

    const meta = el("div", "cek-meta");
    meta.appendChild(buatBarisMeta("Masuk", formatTanggal(order.masuk)));
    meta.appendChild(
      buatBarisMeta("Estimasi selesai", formatTanggal(order.estimasi))
    );
    if (order.selesai) {
      meta.appendChild(buatBarisMeta("Selesai", formatTanggal(order.selesai)));
    }
    if (order.diambil) {
      meta.appendChild(buatBarisMeta("Diambil", formatTanggal(order.diambil)));
    }
    kartu.appendChild(meta);

    const daftarItem = el("div", "cek-items");
    (order.items || []).forEach(function (item) {
      const baris = el("div", "cek-item");
      baris.appendChild(
        el("span", "nama", (item.nama || "Item") + " × " + (item.qty || 1))
      );
      baris.appendChild(el("span", "harga", formatRupiah(item.harga)));
      daftarItem.appendChild(baris);
    });

    const barisTotal = el("div", "cek-item total");
    barisTotal.appendChild(el("span", "nama", "Total"));
    barisTotal.appendChild(el("span", "harga", formatRupiah(order.total)));
    daftarItem.appendChild(barisTotal);
    kartu.appendChild(daftarItem);

    const kaki = el("div", "cek-foot");
    kaki.appendChild(
      el("span", "", "Metode: " + (LABEL_METODE[order.metode] || "Belum dipilih"))
    );
    kaki.appendChild(
      el(
        "span",
        "",
        "Bayar: " + (LABEL_BAYAR[order.bayar] || order.bayar || "—")
      )
    );
    kartu.appendChild(kaki);

    return kartu;
  }

  function render(orders) {
    hasil.replaceChildren();

    if (!Array.isArray(orders) || orders.length === 0) {
      tampilkanPesan("Belum ada pesanan untuk nomor ini.");
      if (tombolUlang) tombolUlang.hidden = false;
      return;
    }

    const info = el(
      "p",
      "cek-jumlah",
      orders.length + " pesanan ditemukan untuk nomor ini."
    );
    hasil.appendChild(info);

    orders.forEach(function (order) {
      hasil.appendChild(buatKartu(order));
    });

    if (tombolUlang) tombolUlang.hidden = false;
  }

  function hentikanTimer() {
    if (timer !== null) {
      window.clearInterval(timer);
      timer = null;
    }
  }

  function mulaiTimer() {
    hentikanTimer();
    if (!bolehRefresh) return;
    timer = window.setInterval(function () {
      if (document.hidden || sedangCek || !nomorTerakhir) return;
      cek(nomorTerakhir, false);
    }, JEDA_REFRESH);
  }

  function aturLoading(aktif) {
    if (tombol) {
      tombol.disabled = aktif;
      tombol.textContent = aktif ? "Mengecek…" : "Cek pesanan";
    }
    if (tombolUlang) {
      tombolUlang.disabled = aktif;
    }
    if (input) {
      input.disabled = aktif;
    }
  }

  async function cek(nomor, manual) {
    if (sedangCek) return;

    const hp = String(
      nomor === undefined ? (input ? input.value : "") : nomor
    ).trim();

    if (hp === "") {
      hentikanTimer();
      bolehRefresh = false;
      nomorTerakhir = "";
      if (tombolUlang) tombolUlang.hidden = true;
      tampilkanPesan("Nomor HP belum diisi.", "error");
      if (input) input.focus();
      return;
    }

    sedangCek = true;
    bolehRefresh = false;
    hentikanTimer();

    if (manual) {
      aturLoading(true);
      tampilkanPesan("Mengecek pesanan…");
    }

    try {
      const response = await fetch(URL_CEK, {
        method: "POST",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": csrf,
        },
        credentials: "same-origin",
        cache: "no-store",
        body: JSON.stringify({ hp: hp }),
      });

      if (response.status === 401) {
        tampilkanPesanLogin("Sesi habis, silakan login lagi.");
        if (tombolUlang) tombolUlang.hidden = true;
        return;
      }

      if (response.status === 429) {
        tampilkanPesan("Terlalu banyak percobaan, coba lagi sebentar.", "error");
        if (tombolUlang) tombolUlang.hidden = true;
        return;
      }

      const data = await response.json().catch(function () {
        return {};
      });

      if (response.status === 422) {
        tampilkanPesan(
          data.message || "Nomor HP tidak valid. Contoh: 081234567890.",
          "error"
        );
        if (tombolUlang) tombolUlang.hidden = true;
        return;
      }

      if (!response.ok) {
        tampilkanPesan(
          data.message || "Gagal mengecek pesanan. Coba lagi sebentar.",
          "error"
        );
        if (tombolUlang) tombolUlang.hidden = true;
        return;
      }

      nomorTerakhir = hp;
      bolehRefresh = true;
      render(data.orders || []);
      mulaiTimer();
    } catch (error) {
      tampilkanPesan(
        "Tidak bisa menghubungi server. Periksa koneksi lalu coba lagi.",
        "error"
      );
      if (tombolUlang) tombolUlang.hidden = true;
    } finally {
      sedangCek = false;
      if (manual) aturLoading(false);
    }
  }

  form.addEventListener("submit", function (event) {
    event.preventDefault();
    cek(input ? input.value : "", true);
  });

  if (tombolUlang) {
    tombolUlang.addEventListener("click", function () {
      cek(nomorTerakhir, true);
    });
  }

  document.addEventListener("visibilitychange", function () {
    if (
      !document.hidden &&
      bolehRefresh &&
      nomorTerakhir &&
      !sedangCek &&
      timer === null
    ) {
      mulaiTimer();
    }
  });

  // Bersihkan timer saat halaman ditinggalkan.
  window.addEventListener("pagehide", hentikanTimer);
})();
