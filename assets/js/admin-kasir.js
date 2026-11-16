// Data contoh. Nanti diganti data dari database Laravel.
// stok: null = jasa (tanpa stok). Barang bervarian ditulis sebagai satu baris per varian.
const PRODUCTS = [
  { id: 1, nama: "Pasang senar", kat: "Jasa", harga: 30000, stok: null },
  { id: 2, nama: "Ganti grip", kat: "Jasa", harga: 10000, stok: null },
  {
    id: 3,
    nama: "Aero Pro 88 - G4",
    kat: "Raket",
    harga: 1850000,
    stok: 5,
  },
  {
    id: 4,
    nama: "Aero Pro 88 - G5",
    kat: "Raket",
    harga: 1850000,
    stok: 2,
  },
  {
    id: 5,
    nama: "Smash Lite 70 - G4",
    kat: "Raket",
    harga: 1350000,
    stok: 4,
  },
  {
    id: 6,
    nama: "Paket Raket + Tas Starter",
    kat: "Raket",
    harga: 650000,
    stok: 6,
  },
  {
    id: 7,
    nama: "Senar Power 66",
    kat: "Senar & grip",
    harga: 85000,
    stok: 30,
  },
  {
    id: 8,
    nama: "Grip Tack Pro (3 pcs)",
    kat: "Senar & grip",
    harga: 45000,
    stok: 18,
  },
  {
    id: 9,
    nama: "Court Flow 01 - 42",
    kat: "Sepatu",
    harga: 890000,
    stok: 0,
  },
  {
    id: 10,
    nama: "Court Max 02 - 41",
    kat: "Sepatu",
    harga: 1050000,
    stok: 3,
  },
  {
    id: 11,
    nama: "Motion Essential Tee - L",
    kat: "Pakaian",
    harga: 185000,
    stok: 12,
  },
  {
    id: 12,
    nama: "Celana Latihan Flex - M",
    kat: "Pakaian",
    harga: 165000,
    stok: 9,
  },
  {
    id: 13,
    nama: "Tas Raket Tour",
    kat: "Tas & aksesori",
    harga: 450000,
    stok: 5,
  },
  {
    id: 14,
    nama: "Kaos Kaki Sport (2 pasang)",
    kat: "Tas & aksesori",
    harga: 55000,
    stok: 0,
  },
];

const state = {
  cat: "semua",
  cari: "",
  bayar: "langsung",
  cart: {},
  totalManual: null,
};

const $ = (id) => document.getElementById(id);
const rupiah = (n) => "Rp " + n.toLocaleString("id-ID");
const byId = (id) => PRODUCTS.find((p) => p.id === id);
const stokStatus = (s) =>
  s === null
    ? "tersedia"
    : s === 0
      ? "habis"
      : s <= 3
        ? "sedikit"
        : "tersedia";

const subtotal = () =>
  Object.entries(state.cart).reduce(
    (t, [id, q]) => t + byId(+id).harga * q,
    0,
  );
const jumlahItem = () =>
  Object.values(state.cart).reduce((t, q) => t + q, 0);
const totalAkhir = () =>
  state.totalManual !== null ? state.totalManual : subtotal();

function renderItems() {
  const list = PRODUCTS.filter((p) => {
    if (state.cat !== "semua" && p.kat !== state.cat) return false;
    return (
      !state.cari ||
      (p.nama + " " + p.kat).toLowerCase().includes(state.cari)
    );
  });

  if (!list.length) {
    $("items").innerHTML =
      '<div class="empty">Barang tidak ditemukan. Coba kata kunci lain.</div>';
    return;
  }

  $("items").innerHTML = list
    .map((p) => {
      const st = stokStatus(p.stok);
      const sub =
        p.stok === null
          ? p.kat
          : '<span class="dot ' +
            (st === "tersedia" ? "" : st) +
            '"></span>' +
            (st === "habis" ? "Habis" : "Stok " + p.stok) +
            " · " +
            p.kat;
      return (
        '<button class="item" data-id="' +
        p.id +
        '"' +
        (st === "habis" ? " disabled" : "") +
        ">" +
        '<div><div class="item-name">' +
        p.nama +
        '</div><div class="item-sub">' +
        sub +
        "</div></div>" +
        '<div class="item-price">' +
        rupiah(p.harga) +
        "</div>" +
        '<span class="add-btn" aria-hidden="true">+</span>' +
        "</button>"
      );
    })
    .join("");
}

function renderCart() {
  const ids = Object.keys(state.cart);
  const kosong = ids.length === 0;

  $("payForm").hidden = kosong;
  $("clearBtn").hidden = kosong;
  $("cartBar").hidden = kosong;

  if (kosong) {
    $("cartBody").innerHTML =
      '<p class="cart-empty">Keranjang masih kosong. Pilih barang atau jasa untuk memulai.</p>';
    closeSheet();
    return;
  }

  $("cartBody").innerHTML =
    '<div class="cart-lines">' +
    ids
      .map((id) => {
        const p = byId(+id),
          q = state.cart[id];
        const maxed = p.stok !== null && q >= p.stok;
        return (
          '<div class="line"><div><div class="line-name">' +
          p.nama +
          "</div>" +
          '<div class="line-sub">' +
          rupiah(p.harga) +
          "</div>" +
          '<div class="stepper">' +
          '<button type="button" data-act="kurang" data-id="' +
          id +
          '" aria-label="Kurangi ' +
          p.nama +
          '">−</button>' +
          "<output>" +
          q +
          "</output>" +
          '<button type="button" data-act="tambah" data-id="' +
          id +
          '" aria-label="Tambah ' +
          p.nama +
          '"' +
          (maxed ? " disabled" : "") +
          ">+</button>" +
          "</div></div>" +
          '<div class="line-total">' +
          rupiah(p.harga * q) +
          "</div></div>"
        );
      })
      .join("") +
    "</div>";

  $("subtotal").textContent = rupiah(subtotal());
  const input = $("totalAkhir");
  if (document.activeElement !== input)
    input.value = totalAkhir().toLocaleString("id-ID");
  updateSelisih();

  $("barCount").textContent = jumlahItem() + " barang";
  $("barTotal").textContent = rupiah(totalAkhir());
}

function updateSelisih() {
  const s = subtotal(),
    t = totalAkhir();
  $("selisih").textContent =
    t < s
      ? "Potongan " + rupiah(s - t)
      : t > s
        ? "Lebih " + rupiah(t - s) + " dari harga label"
        : "";
  $("barTotal").textContent = rupiah(t);
}

function resetManual() {
  state.totalManual = null;
  $("totalAkhir").value = "";
}

function tambah(id) {
  const p = byId(id);
  const q = state.cart[id] || 0;
  if (p.stok !== null && q >= p.stok)
    return showToast("Stok " + p.nama + " hanya " + p.stok + ".", false);
  state.cart[id] = q + 1;
  resetManual();
  renderCart();
}

function kurang(id) {
  if (!state.cart[id]) return;
  state.cart[id] -= 1;
  if (state.cart[id] === 0) delete state.cart[id];
  resetManual();
  renderCart();
}

function showToast(html, ok = true) {
  const t = $("toast");
  t.innerHTML = html;
  t.classList.add("show");
  clearTimeout(showToast.timer);
  showToast.timer = setTimeout(() => t.classList.remove("show"), 3500);
}

function openSheet() {
  $("cart").classList.add("open");
  $("backdrop").classList.add("show");
}
function closeSheet() {
  $("cart").classList.remove("open");
  $("backdrop").classList.remove("show");
}

// Events
$("items").addEventListener("click", (e) => {
  const b = e.target.closest(".item");
  if (b && !b.disabled) tambah(+b.dataset.id);
});

$("cartBody").addEventListener("click", (e) => {
  const b = e.target.closest("[data-act]");
  if (!b) return;
  b.dataset.act === "tambah"
    ? tambah(+b.dataset.id)
    : kurang(+b.dataset.id);
});

document.querySelectorAll("[data-cat]").forEach((b) =>
  b.addEventListener("click", () => {
    state.cat = b.dataset.cat;
    document
      .querySelectorAll("[data-cat]")
      .forEach((x) => x.setAttribute("aria-pressed", x === b));
    renderItems();
  }),
);

$("cari").addEventListener("input", (e) => {
  state.cari = e.target.value.trim().toLowerCase();
  renderItems();
});

$("totalAkhir").addEventListener("input", (e) => {
  const digits = e.target.value.replace(/\D/g, "");
  state.totalManual = digits === "" ? null : parseInt(digits, 10);
  e.target.value =
    digits === "" ? "" : parseInt(digits, 10).toLocaleString("id-ID");
  updateSelisih();
});

$("totalAkhir").addEventListener("blur", () => {
  $("totalAkhir").value = totalAkhir().toLocaleString("id-ID");
});

document.querySelectorAll("[data-bayar]").forEach((b) =>
  b.addEventListener("click", () => {
    state.bayar = b.dataset.bayar;
    document
      .querySelectorAll("[data-bayar]")
      .forEach((x) => x.setAttribute("aria-pressed", x === b));
    $("namaLabel").textContent =
      state.bayar === "nanti"
        ? "Nama pelanggan (wajib untuk bayar nanti)"
        : "Nama pelanggan (boleh kosong)";
  }),
);

$("clearBtn").addEventListener("click", () => {
  state.cart = {};
  resetManual();
  renderCart();
});
$("openSheet").addEventListener("click", openSheet);
$("closeSheet").addEventListener("click", closeSheet);
$("backdrop").addEventListener("click", closeSheet);
document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") closeSheet();
});

$("payForm").addEventListener("submit", (e) => {
  e.preventDefault();
  const err = $("err"),
    nama = $("nama");
  nama.removeAttribute("aria-invalid");
  err.classList.remove("show");

  if (totalAkhir() <= 0) {
    err.textContent = "Total akhir harus lebih dari Rp 0.";
    err.classList.add("show");
    return $("totalAkhir").focus();
  }
  if (state.bayar === "nanti" && !nama.value.trim()) {
    err.textContent = "Isi nama pelanggan supaya utangnya tercatat.";
    err.classList.add("show");
    nama.setAttribute("aria-invalid", "true");
    return nama.focus();
  }

  // Kurangi stok (nanti dikerjakan di server). Stok di katalog ikut berubah.
  Object.entries(state.cart).forEach(([id, q]) => {
    const p = byId(+id);
    if (p.stok !== null) p.stok -= q;
  });

  const total = totalAkhir();
  const cara =
    state.bayar === "langsung"
      ? "Lunas"
      : "Belum dibayar, atas nama " + nama.value.trim();
  state.cart = {};
  resetManual();
  nama.value = "";
  renderItems();
  renderCart();
  showToast(
    "<strong>Transaksi tersimpan</strong><br>" +
      rupiah(total) +
      " · " +
      cara,
  );
});

renderItems();
renderCart();
