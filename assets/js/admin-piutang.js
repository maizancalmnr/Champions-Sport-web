// Data contoh. Nanti diganti hasil query dari database Laravel.
// Setiap piutang = satu transaksi "bayar nanti" yang belum lunas.
const now = new Date();
const at = (offsetJam) =>
  new Date(now.getTime() - offsetJam * 3600 * 1000).toISOString();

let DEBTS = [
  {
    id: 1,
    nama: "Pak Rahmat",
    hp: "081234567890",
    tanggal: at(24 * 2), // 2 hari lalu
    items: [
      { nama: "Aero Pro 88", qty: 1, total: 1650000 },
      { nama: "Pasang senar", qty: 1, total: 30000 },
    ],
    catatan: "Akan diambil akhir minggu",
  },
  {
    id: 2,
    nama: "Ibu Sari",
    hp: "085678901234",
    tanggal: at(24 * 9), // 9 hari lalu
    items: [{ nama: "Court Flow 01", qty: 1, total: 890000 }],
    catatan: "",
  },
  {
    id: 3,
    nama: "Ahmad",
    hp: "081345678901",
    tanggal: at(24 * 1), // 1 hari
    items: [
      { nama: "Motion Essential Tee", qty: 1, total: 185000 },
      { nama: "Kaos Kaki Sport", qty: 2, total: 110000 },
    ],
    catatan: "Dijemput besok",
  },
  {
    id: 4,
    nama: "Nurul",
    hp: "087812345678",
    tanggal: at(24 * 35), // 35 hari
    items: [{ nama: "Senar Power 66", qty: 2, total: 170000 }],
    catatan: "",
  },
  {
    id: 5,
    nama: "Budi",
    hp: "081987654321",
    tanggal: at(24 * 5), // 5 hari
    items: [
      { nama: "Pasang senar", qty: 2, total: 60000 },
      { nama: "Ganti grip", qty: 2, total: 20000 },
    ],
    catatan: "",
  },
];

const state = { cari: "", age: "semua" };
const $ = (id) => document.getElementById(id);
const rupiah = (n) => "Rp " + n.toLocaleString("id-ID");
const esc = (s) =>
  String(s).replace(
    /[&<>"]/g,
    (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c],
  );
const cleanHp = (hp) => (hp || "").replace(/\D/g, "");
const daysAgo = (iso) => Math.floor((Date.now() - new Date(iso)) / 864e5);
const fmtDate = (iso) =>
  new Date(iso).toLocaleDateString("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric",
  });

function totalOf(d) {
  return d.items.reduce((s, it) => s + it.total, 0);
}

function ageOf(d) {
  const n = daysAgo(d.tanggal);
  if (n <= 7) return "baru";
  if (n <= 30) return "lama";
  return "sangat";
}

function ageLabel(d) {
  const n = daysAgo(d.tanggal);
  if (n === 0) return "Hari ini";
  if (n === 1) return "Kemarin";
  return n + " hari lalu";
}

function ageClass(d) {
  const n = daysAgo(d.tanggal);
  if (n > 30) return "bad";
  if (n > 7) return "warn";
  return "ok";
}

function render() {
  const list = DEBTS.filter((d) => {
    if (state.age !== "semua" && ageOf(d) !== state.age) return false;
    if (!state.cari) return true;
    const q = state.cari;
    return (
      d.nama.toLowerCase().includes(q) ||
      cleanHp(d.hp).includes(cleanHp(q))
    );
  });

  // Stats (dari semua, bukan yang terfilter)
  const total = DEBTS.reduce((s, d) => s + totalOf(d), 0);
  $("sTotal").textContent = rupiah(total);
  $("sTotalNote").textContent = DEBTS.length + " transaksi belum lunas";
  $("sCust").textContent = DEBTS.length;
  if (DEBTS.length) {
    const oldest = DEBTS.slice().sort(
      (a, b) => new Date(a.tanggal) - new Date(b.tanggal),
    )[0];
    const n = daysAgo(oldest.tanggal);
    $("sOldest").textContent = n + " hari";
    $("sOldestNote").textContent =
      oldest.nama + " · " + fmtDate(oldest.tanggal);
  } else {
    $("sOldest").textContent = "—";
    $("sOldestNote").textContent = "";
  }

  // Urutkan: terlama duluan
  const sorted = list
    .slice()
    .sort((a, b) => new Date(a.tanggal) - new Date(b.tanggal));

  if (!sorted.length) {
    $("list").innerHTML =
      '<div class="empty"><h2>Tidak ada piutang</h2>' +
      "<p>Semua pelanggan sudah lunas, atau belum ada transaksi bayar nanti.</p>" +
      '<a href="kasir.html" class="btn-small primary" style="padding:.75rem 1.5rem;font-size:.9rem;">Buka kasir</a></div>';
    return;
  }

  $("list").innerHTML = sorted
    .map((d) => {
      const total = totalOf(d);
      const n = daysAgo(d.tanggal);
      const overdue = n > 7;
      const itemsHTML = d.items
        .map(
          (it) =>
            '<div class="item-line"><span>' +
            esc(it.nama) +
            " ×" +
            it.qty +
            "</span><span>" +
            rupiah(it.total) +
            "</span></div>",
        )
        .join("");
      return (
        '<article class="debtor' +
        (overdue ? " overdue" : "") +
        '" data-id="' +
        d.id +
        '">' +
        '<div class="debtor-top">' +
        "<div>" +
        '<div class="debtor-name">' +
        esc(d.nama) +
        "</div>" +
        '<div class="debtor-hp">' +
        esc(d.hp) +
        "</div>" +
        "</div>" +
        "<div>" +
        '<div class="debtor-total">' +
        rupiah(total) +
        "</div>" +
        '<div class="debtor-total-sub">' +
        d.items.reduce((s, it) => s + it.qty, 0) +
        " item</div>" +
        "</div>" +
        "</div>" +
        '<div class="debtor-meta">' +
        '<span class="due-badge ' +
        ageClass(d) +
        '">' +
        ageLabel(d) +
        " · " +
        fmtDate(d.tanggal) +
        "</span>" +
        (d.catatan
          ? "<span><strong>Catatan:</strong> " +
            esc(d.catatan) +
            "</span>"
          : "") +
        "</div>" +
        '<div class="debtor-items">' +
        itemsHTML +
        "</div>" +
        '<div class="debtor-actions">' +
        '<button class="btn-small primary" data-act="paid" data-id="' +
        d.id +
        '">Tandai lunas</button>' +
        '<a class="btn-small wa" href="' +
        waLink(d, total) +
        '" target="_blank" rel="noopener">Ingatkan via WhatsApp</a>' +
        "</div>" +
        "</article>"
      );
    })
    .join("");
}

function waLink(d, total) {
  const hp = cleanHp(d.hp).replace(/^0/, "62");
  const text = encodeURIComponent(
    "Halo " +
      d.nama +
      ", ini pengingat dari Champions Sports Gowa. Ada transaksi bayar nanti sebesar " +
      rupiah(total) +
      " dari tanggal " +
      fmtDate(d.tanggal) +
      ". Mohon diselesaikan saat berkesempatan. Terima kasih 🙏",
  );
  return "https://wa.me/" + hp + "?text=" + text;
}

$("list").addEventListener("click", (e) => {
  const b = e.target.closest("[data-act='paid']");
  if (!b) return;
  const id = +b.dataset.id;
  const d = DEBTS.find((x) => x.id === id);
  if (!d) return;
  if (
    !confirm(
      "Tandai piutang " +
        d.nama +
        " (" +
        rupiah(totalOf(d)) +
        ") sudah lunas?",
    )
  )
    return;
  DEBTS = DEBTS.filter((x) => x.id !== id);
  render();
  toast(
    "<strong>Piutang lunas</strong><br>" +
      esc(d.nama) +
      " · " +
      rupiah(totalOf(d)),
  );
});

$("cari").addEventListener("input", (e) => {
  state.cari = e.target.value.trim().toLowerCase();
  render();
});

document.querySelectorAll("[data-age]").forEach((b) =>
  b.addEventListener("click", () => {
    state.age = b.dataset.age;
    document
      .querySelectorAll("[data-age]")
      .forEach((x) => x.setAttribute("aria-pressed", x === b));
    render();
  }),
);

function toast(html) {
  const t = $("toast");
  t.innerHTML = html;
  t.classList.add("show");
  clearTimeout(toast.timer);
  toast.timer = setTimeout(() => t.classList.remove("show"), 3200);
}

render();
