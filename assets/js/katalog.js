// Data contoh. Nanti diganti data dari database Laravel (stok = jumlah tersedia).
const IMG = {
  a: "https://images.unsplash.com/photo-1613918431703-aa50889e3be9?q=80&w=600&auto=format&fit=crop",
  b: "https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?q=80&w=600&auto=format&fit=crop",
  c: "https://images.unsplash.com/photo-1542291026-7eec264c27ff?q=80&w=600&auto=format&fit=crop",
  d: "https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?q=80&w=600&auto=format&fit=crop",
  e: "https://images.unsplash.com/photo-1553062407-98eeb64c6a62?q=80&w=600&auto=format&fit=crop",
};

const PRODUCTS = [
  {
    id: 1,
    nama: "Aero Pro 88",
    kat: "Raket",
    desc: "Ringan, kontrol di depan net.",
    harga: 1850000,
    stok: 7,
    img: IMG.a,
  },
  {
    id: 2,
    nama: "Smash Lite 70",
    kat: "Raket",
    desc: "Untuk pemain yang suka menyerang.",
    harga: 1350000,
    stok: 2,
    img: IMG.b,
  },
  {
    id: 3,
    nama: "Control X 90",
    kat: "Raket",
    desc: "Seimbang, nyaman untuk permainan ganda.",
    harga: 2100000,
    stok: 4,
    img: IMG.a,
  },
  {
    id: 4,
    nama: "Senar Power 66",
    kat: "Senar & grip",
    desc: "Tahan lama, pantulan tegas.",
    harga: 85000,
    stok: 30,
    img: IMG.b,
  },
  {
    id: 5,
    nama: "Grip Tack Pro (3 pcs)",
    kat: "Senar & grip",
    desc: "Lengket dan menyerap keringat.",
    harga: 45000,
    stok: 18,
    img: IMG.e,
  },
  {
    id: 6,
    nama: "Court Flow 01",
    kat: "Sepatu",
    desc: "Ringan di kaki, cengkeraman kuat.",
    harga: 890000,
    stok: 0,
    img: IMG.c,
  },
  {
    id: 7,
    nama: "Court Max 02",
    kat: "Sepatu",
    desc: "Bantalan tebal untuk lompatan.",
    harga: 1050000,
    stok: 3,
    img: IMG.c,
  },
  {
    id: 8,
    nama: "Motion Essential Tee",
    kat: "Pakaian",
    desc: "Bahan cepat kering.",
    harga: 185000,
    stok: 12,
    img: IMG.d,
  },
  {
    id: 9,
    nama: "Celana Latihan Flex",
    kat: "Pakaian",
    desc: "Longgar dan nyaman bergerak.",
    harga: 165000,
    stok: 9,
    img: IMG.d,
  },
  {
    id: 10,
    nama: "Tas Raket Tour",
    kat: "Tas & aksesori",
    desc: "Muat 2 raket dan sepatu.",
    harga: 450000,
    stok: 5,
    img: IMG.e,
  },
  {
    id: 11,
    nama: "Kaos Kaki Sport (2 pasang)",
    kat: "Tas & aksesori",
    desc: "Tebal di telapak.",
    harga: 55000,
    stok: 0,
    img: IMG.e,
  },
  {
    id: 12,
    nama: "Paket Raket + Tas Starter",
    kat: "Raket",
    desc: "Raket dan tas dalam satu paket.",
    harga: 650000,
    stok: 6,
    img: IMG.a,
  },
];

const PER_HALAMAN = 8;
const state = {
  cat: "semua",
  cari: "",
  urut: "terbaru",
  ready: false,
  tampil: PER_HALAMAN,
};

const rupiah = (n) => "Rp " + n.toLocaleString("id-ID");
const status = (s) =>
  s === 0 ? "habis" : s <= 3 ? "sedikit" : "tersedia";
const labelStatus = {
  tersedia: "Tersedia",
  sedikit: "Tinggal sedikit",
  habis: "Habis",
};

function filtered() {
  let list = PRODUCTS.filter((p) => {
    if (state.cat !== "semua" && p.kat !== state.cat) return false;
    if (state.ready && p.stok === 0) return false;
    if (
      state.cari &&
      !(p.nama + " " + p.kat).toLowerCase().includes(state.cari)
    )
      return false;
    return true;
  });
  if (state.urut === "murah") list.sort((a, b) => a.harga - b.harga);
  else if (state.urut === "mahal") list.sort((a, b) => b.harga - a.harga);
  else if (state.urut === "nama")
    list.sort((a, b) => a.nama.localeCompare(b.nama, "id"));
  else list.sort((a, b) => b.id - a.id);
  return list;
}

const ARROW =
  '<svg viewBox="0 0 24 24" aria-hidden="true"><line x1="7" y1="17" x2="17" y2="7"></line><polyline points="7 7 17 7 17 17"></polyline></svg>';

function card(p) {
  const st = status(p.stok);
  const aksi =
    st === "habis"
      ? '<span class="ask-label">Tanya stok</span>'
      : '<span class="detail-link">' + ARROW + "</span>";
  return (
    '<a href="detail-barang.html?id=' +
    p.id +
    '" class="product-card' +
    (st === "habis" ? " is-habis" : "") +
    '">' +
    '<div class="product-badge ' +
    (st === "tersedia" ? "" : st) +
    '">' +
    labelStatus[st] +
    "</div>" +
    '<div class="product-image"><img src="' +
    p.img +
    '" alt="' +
    p.nama +
    '" loading="lazy" /></div>' +
    '<div class="product-category">' +
    p.kat +
    "</div>" +
    '<h3 class="product-title">' +
    p.nama +
    "</h3>" +
    '<p class="product-desc">' +
    p.desc +
    "</p>" +
    '<div class="product-bottom"><div class="product-price">' +
    rupiah(p.harga) +
    "</div>" +
    aksi +
    "</div>" +
    "</a>"
  );
}

function render() {
  const list = filtered();
  const grid = document.getElementById("grid");
  const dipakai = state.cat !== "semua" || state.ready || state.cari;

  document.getElementById("jumlah").textContent =
    list.length + " barang ditemukan";
  document.getElementById("resetBtn").hidden = !dipakai;

  if (list.length === 0) {
    grid.innerHTML =
      '<div class="empty"><h2>Barang tidak ditemukan</h2>' +
      "<p>Coba kata kunci lain atau hapus filter. Bisa juga tanya langsung lewat WhatsApp.</p>" +
      '<button class="btn-outline" id="emptyReset">Hapus filter</button></div>';
    document
      .getElementById("emptyReset")
      .addEventListener("click", resetAll);
    document.getElementById("moreBtn").hidden = true;
    return;
  }

  grid.innerHTML = list.slice(0, state.tampil).map(card).join("");
  document.getElementById("moreBtn").hidden = list.length <= state.tampil;
}

function resetAll() {
  state.cat = "semua";
  state.cari = "";
  state.ready = false;
  state.tampil = PER_HALAMAN;
  document.getElementById("cari").value = "";
  document
    .getElementById("hanyaReady")
    .setAttribute("aria-pressed", "false");
  syncCat();
  render();
}

function syncCat() {
  document
    .querySelectorAll("[data-cat]")
    .forEach((b) =>
      b.setAttribute("aria-pressed", b.dataset.cat === state.cat),
    );
}

document.querySelectorAll("[data-cat]").forEach((b) => {
  b.addEventListener("click", () => {
    state.cat = b.dataset.cat;
    state.tampil = PER_HALAMAN;
    syncCat();
    render();
  });
});

document.getElementById("hanyaReady").addEventListener("click", (e) => {
  state.ready = !state.ready;
  state.tampil = PER_HALAMAN;
  e.currentTarget.setAttribute("aria-pressed", state.ready);
  render();
});

document.getElementById("cari").addEventListener("input", (e) => {
  state.cari = e.target.value.trim().toLowerCase();
  state.tampil = PER_HALAMAN;
  render();
});

document.getElementById("urut").addEventListener("change", (e) => {
  state.urut = e.target.value;
  render();
});
document.getElementById("moreBtn").addEventListener("click", () => {
  state.tampil += PER_HALAMAN;
  render();
});
document.getElementById("resetBtn").addEventListener("click", resetAll);

render();
