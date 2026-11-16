// Data contoh deterministik (seed tetap) agar tampilan konsisten.
// Nanti diganti hasil query dari database Laravel.
const rng = (() => {
  let seed = 2026;
  return () => {
    seed = (seed * 1103515245 + 12345) & 0x7fffffff;
    return seed / 0x7fffffff;
  };
})();

const CATALOG = [
  { nama: "Pasang senar", kat: "Jasa", harga: 30000, jenis: "jasa" },
  { nama: "Ganti grip", kat: "Jasa", harga: 10000, jenis: "jasa" },
  {
    nama: "Senar Power 66",
    kat: "Senar & grip",
    harga: 85000,
    jenis: "barang",
  },
  {
    nama: "Grip Tack Pro (3 pcs)",
    kat: "Senar & grip",
    harga: 45000,
    jenis: "barang",
  },
  {
    nama: "Motion Essential Tee",
    kat: "Pakaian",
    harga: 185000,
    jenis: "barang",
  },
  {
    nama: "Kaos Kaki Sport",
    kat: "Tas & aksesori",
    harga: 55000,
    jenis: "barang",
  },
  { nama: "Aero Pro 88", kat: "Raket", harga: 1850000, jenis: "barang" },
  {
    nama: "Smash Lite 70",
    kat: "Raket",
    harga: 1350000,
    jenis: "barang",
  },
  {
    nama: "Court Flow 01",
    kat: "Sepatu",
    harga: 890000,
    jenis: "barang",
  },
];
const NAMES = [
  "Budi",
  "Siti",
  "Andi",
  "Dewi",
  "Rahmat",
  "Ibu Sari",
  "Pak Rahmat",
  "Ahmad",
  "Nurul",
  "Fajar",
];

function genTransactions() {
  const txs = [];
  let id = 1;
  const today = new Date();
  for (let i = 30; i >= 0; i--) {
    const d = new Date(today);
    d.setDate(d.getDate() - i);
    const weekend = d.getDay() === 0 || d.getDay() === 6;
    const count = Math.round(2 + rng() * 3 + (weekend ? 2 : 0));
    for (let j = 0; j < count; j++) {
      const nItems = 1 + Math.floor(rng() * 3);
      const used = new Set();
      const items = [];
      for (let k = 0; k < nItems; k++) {
        let idx;
        do {
          idx = Math.floor(rng() * CATALOG.length);
        } while (used.has(idx));
        used.add(idx);
        const c = CATALOG[idx];
        const qty = c.jenis === "jasa" ? 1 : 1 + Math.floor(rng() * 2);
        let total = c.harga * qty;
        // Simulasi tawar-menawar untuk barang bernilai besar
        if (c.jenis === "barang" && c.harga > 100000 && rng() > 0.55) {
          total =
            Math.round((total * (0.85 + rng() * 0.1)) / 1000) * 1000;
        }
        items.push({
          nama: c.nama,
          kat: c.kat,
          jenis: c.jenis,
          qty,
          harga: c.harga,
          total,
        });
      }
      const total = items.reduce((s, it) => s + it.total, 0);
      const metode = rng() > 0.85 ? "nanti" : "lunas";
      const nama =
        metode === "nanti"
          ? NAMES[Math.floor(rng() * NAMES.length)]
          : rng() > 0.7
            ? NAMES[Math.floor(rng() * NAMES.length)]
            : null;
      const hour = 9 + Math.floor(rng() * 10);
      const minute = Math.floor(rng() * 60);
      const dt = new Date(d);
      dt.setHours(hour, minute, 0, 0);
      txs.push({
        id: id++,
        tanggal: dt.toISOString(),
        nama,
        items,
        total,
        metode,
        status: metode === "nanti" ? "belum" : "lunas",
      });
    }
  }
  return txs;
}

const TRANSACTIONS = genTransactions();

const $ = (id) => document.getElementById(id);
const pad = (n) => String(n).padStart(2, "0");
const isoDate = (d) =>
  d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate());
const rupiah = (n) => "Rp " + n.toLocaleString("id-ID");
const fmtDate = (iso) =>
  new Date(iso).toLocaleDateString("id-ID", {
    day: "numeric",
    month: "short",
  });
const fmtDateFull = (iso) =>
  new Date(iso).toLocaleDateString("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric",
  });
const fmtDateTime = (iso) =>
  new Date(iso).toLocaleString("id-ID", {
    day: "numeric",
    month: "short",
    hour: "2-digit",
    minute: "2-digit",
  });
const esc = (s) =>
  String(s).replace(
    /[&<>"]/g,
    (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c],
  );

const state = {
  p: "minggu",
  dari: null,
  sampai: null,
  kat: "semua",
  bayar: "semua",
};

// ---- Hitung rentang tanggal ----
function getRange() {
  const now = new Date();
  now.setHours(23, 59, 59, 999);
  if (state.p === "hari") {
    const from = new Date();
    from.setHours(0, 0, 0, 0);
    return [from, now];
  }
  if (state.p === "minggu") {
    const from = new Date();
    from.setDate(from.getDate() - 6);
    from.setHours(0, 0, 0, 0);
    return [from, now];
  }
  if (state.p === "bulan") {
    const from = new Date(now.getFullYear(), now.getMonth(), 1);
    return [from, now];
  }
  // custom
  const f = state.dari
    ? new Date(state.dari + "T00:00:00")
    : new Date(now.getFullYear(), now.getMonth(), 1);
  const t = state.sampai ? new Date(state.sampai + "T23:59:59") : now;
  return [f, t];
}

function filtered() {
  const [f, t] = getRange();
  return TRANSACTIONS.filter((tx) => {
    const d = new Date(tx.tanggal);
    if (d < f || d > t) return false;
    if (state.bayar !== "semua" && tx.status !== state.bayar)
      return false;
    if (
      state.kat !== "semua" &&
      !tx.items.some((it) => it.kat === state.kat)
    )
      return false;
    return true;
  });
}

// ---- Render ----
function render() {
  const [f, t] = getRange();
  const list = filtered();

  // Label periode
  const periodeLabel =
    state.p === "hari"
      ? "Hari ini · " + fmtDateFull(f)
      : state.p === "minggu"
        ? "7 hari terakhir · " + fmtDate(f) + " – " + fmtDate(t)
        : state.p === "bulan"
          ? "Bulan ini · " +
            f.toLocaleDateString("id-ID", {
              month: "long",
              year: "numeric",
            })
          : fmtDate(f) + " – " + fmtDate(t);
  $("printPeriode").textContent = periodeLabel;

  // Stats
  const total = list.reduce((s, tx) => s + tx.total, 0);
  const totalJasa = list.reduce(
    (s, tx) =>
      s +
      tx.items
        .filter((it) => it.jenis === "jasa")
        .reduce((a, b) => a + b.total, 0),
    0,
  );
  const totalBarang = total - totalJasa;
  $("sTotal").textContent = rupiah(total);
  $("sTotalNote").textContent = periodeLabel;
  $("sTrx").textContent = list.length;
  $("sTrxNote").textContent = list.length
    ? "Rata-rata " + rupiah(Math.round(total / list.length))
    : "Belum ada transaksi";
  $("sJasa").textContent = rupiah(totalJasa);
  $("sBarang").textContent = rupiah(totalBarang);

  // Ringkasan pembayaran
  const lunas = list
    .filter((x) => x.status === "lunas")
    .reduce((s, tx) => s + tx.total, 0);
  const belum = list
    .filter((x) => x.status === "belum")
    .reduce((s, tx) => s + tx.total, 0);
  $("pLunas").textContent = rupiah(lunas);
  $("pBelum").textContent = rupiah(belum);
  $("pAvg").textContent = list.length
    ? rupiah(Math.round(total / list.length))
    : "—";

  // Chart harian
  renderChart(list, f, t);

  // Breakdown kategori
  const byKat = {};
  list.forEach((tx) =>
    tx.items.forEach((it) => {
      byKat[it.kat] = (byKat[it.kat] || 0) + it.total;
    }),
  );
  const katList = Object.entries(byKat).sort((a, b) => b[1] - a[1]);
  const maxKat = katList[0] ? katList[0][1] : 0;
  $("rankKat").innerHTML = katList.length
    ? katList
        .map(
          ([k, v]) =>
            '<div class="rank-row"><div class="top"><span>' +
            esc(k) +
            "</span><span>" +
            rupiah(v) +
            '</span></div><div class="track"><i style="width:' +
            Math.round((v / maxKat) * 100) +
            '%"></i></div></div>',
        )
        .join("")
    : '<div class="empty" style="padding:1.5rem 1rem">Belum ada penjualan.</div>';

  // Tabel
  const sorted = list
    .slice()
    .sort((a, b) => new Date(b.tanggal) - new Date(a.tanggal));
  if (!sorted.length) {
    $("tbody").innerHTML =
      '<tr><td colspan="6"><div class="empty">Tidak ada transaksi pada periode ini.</div></td></tr>';
    $("footInfo").textContent = "";
    $("footTotal").textContent = "";
    return;
  }
  $("tbody").innerHTML = sorted
    .slice(0, 100)
    .map((tx) => {
      const itemsHTML = tx.items
        .map((it) => esc(it.nama) + " ×" + it.qty)
        .join("<br>");
      const namaHTML = tx.nama
        ? '<div class="cell-nama">' + esc(tx.nama) + "</div>"
        : '<div class="cell-nama"><span style="color:var(--text-muted);font-weight:400">Tanpa nama</span></div>';
      const metodeLabel = tx.metode === "lunas" ? "Lunas" : "Bayar nanti";
      const badgeCls = tx.status === "lunas" ? "lunas" : "belum";
      return (
        "<tr>" +
        '<td class="cell-tgl">' +
        fmtDateTime(tx.tanggal) +
        "</td>" +
        "<td>" +
        namaHTML +
        "</td>" +
        '<td class="cell-items">' +
        itemsHTML +
        "</td>" +
        '<td class="cell-total">' +
        rupiah(tx.total) +
        "</td>" +
        '<td class="cell-metode">' +
        metodeLabel +
        "</td>" +
        '<td><span class="badge ' +
        badgeCls +
        '">' +
        (tx.status === "lunas" ? "Lunas" : "Belum lunas") +
        "</span></td>" +
        "</tr>"
      );
    })
    .join("");
  $("footInfo").textContent =
    sorted.length > 100
      ? "Menampilkan 100 dari " + sorted.length + " transaksi."
      : sorted.length + " transaksi.";
  $("footTotal").innerHTML =
    "Total ditampilkan: <strong>" +
    rupiah(sorted.slice(0, 100).reduce((s, tx) => s + tx.total, 0)) +
    "</strong>";
}

function renderChart(list, from, to) {
  const days = {};
  const oneDay = 864e5;
  const start = new Date(from);
  start.setHours(0, 0, 0, 0);
  const end = new Date(to);
  end.setHours(0, 0, 0, 0);
  const n = Math.round((end - start) / oneDay) + 1;

  // Batasi jumlah batang maksimal 31
  const buckets = Math.min(n, 31);
  const step = n / buckets;
  for (let i = 0; i < buckets; i++) {
    const d = new Date(start);
    d.setDate(d.getDate() + Math.round(i * step));
    days[isoDate(d)] = { total: 0, count: 0, date: d };
  }

  list.forEach((tx) => {
    const d = new Date(tx.tanggal);
    d.setHours(0, 0, 0, 0);
    // cari bucket terdekat
    const keys = Object.keys(days);
    let best = keys[0];
    let bestDiff = Infinity;
    keys.forEach((k) => {
      const diff = Math.abs(new Date(k + "T00:00:00") - d);
      if (diff < bestDiff) {
        bestDiff = diff;
        best = k;
      }
    });
    if (best) {
      days[best].total += tx.total;
      days[best].count += 1;
    }
  });

  const entries = Object.entries(days).sort((a, b) =>
    a[0].localeCompare(b[0]),
  );
  const max = Math.max(...entries.map(([, v]) => v.total), 1);

  $("chart").innerHTML =
    '<span class="chart-max">' +
    rupiah(max) +
    "</span>" +
    entries
      .map(([k, v]) => {
        const h = Math.max((v.total / max) * 100, v.total ? 2 : 0);
        return (
          '<div class="bar" tabindex="0">' +
          '<span class="tip">' +
          fmtDate(k) +
          " · " +
          rupiah(v.total) +
          " · " +
          v.count +
          " trx</span>" +
          '<i style="height:' +
          h +
          '%"></i>' +
          "</div>"
        );
      })
      .join("");

  $("axis").innerHTML = entries
    .map(([k], i) => {
      // Tampilkan label maksimal ~8 batang
      const show =
        entries.length <= 8 ||
        i % Math.ceil(entries.length / 8) === 0 ||
        i === entries.length - 1;
      return "<span>" + (show ? fmtDate(k) : "") + "</span>";
    })
    .join("");

  const grand = entries.reduce((s, [, v]) => s + v.total, 0);
  $("legend").innerHTML =
    "<span>Total periode: <strong style='color:var(--text-main)'>" +
    rupiah(grand) +
    "</strong></span>";
}

// ---- Events ----
document.querySelectorAll("[data-p]").forEach((b) =>
  b.addEventListener("click", () => {
    state.p = b.dataset.p;
    document
      .querySelectorAll("[data-p]")
      .forEach((x) => x.setAttribute("aria-pressed", x === b));
    $("customRange").hidden = state.p !== "custom";
    if (state.p === "custom") {
      if (!state.dari) {
        const d = new Date();
        d.setDate(d.getDate() - 6);
        state.dari = isoDate(d);
        state.sampai = isoDate(new Date());
        $("dari").value = state.dari;
        $("sampai").value = state.sampai;
      }
    }
    render();
  }),
);

$("applyRange").addEventListener("click", () => {
  const f = $("dari").value,
    t = $("sampai").value;
  if (!f || !t) return toast("Isi tanggal dari dan sampai dulu.");
  if (f > t) return toast("Tanggal 'dari' tidak boleh setelah 'sampai'.");
  state.dari = f;
  state.sampai = t;
  render();
});

document.querySelectorAll("[data-kat]").forEach((b) =>
  b.addEventListener("click", () => {
    state.kat = b.dataset.kat;
    document
      .querySelectorAll("[data-kat]")
      .forEach((x) => x.setAttribute("aria-pressed", x === b));
    render();
  }),
);
document.querySelectorAll("[data-bayar]").forEach((b) =>
  b.addEventListener("click", () => {
    state.bayar = b.dataset.bayar;
    document
      .querySelectorAll("[data-bayar]")
      .forEach((x) => x.setAttribute("aria-pressed", x === b));
    render();
  }),
);

// ---- Ekspor CSV ----
$("exportBtn").addEventListener("click", () => {
  const list = filtered();
  if (!list.length) return toast("Tidak ada transaksi untuk diekspor.");
  const rows = [
    [
      "Tanggal",
      "Pelanggan",
      "Item",
      "Kategori",
      "Jenis",
      "Qty",
      "Harga label",
      "Total",
      "Metode",
      "Status",
    ],
  ];
  list.forEach((tx) => {
    tx.items.forEach((it) => {
      rows.push([
        fmtDateTime(tx.tanggal),
        tx.nama || "-",
        it.nama,
        it.kat,
        it.jenis,
        it.qty,
        it.harga,
        it.total,
        tx.metode === "lunas" ? "Lunas" : "Bayar nanti",
        tx.status === "lunas" ? "Lunas" : "Belum lunas",
      ]);
    });
  });
  const csv = rows
    .map((r) =>
      r.map((c) => '"' + String(c).replace(/"/g, '""') + '"').join(","),
    )
    .join("\n");
  const [f] = getRange();
  const blob = new Blob(["\uFEFF" + csv], {
    type: "text/csv;charset=utf-8",
  });
  const url = URL.createObjectURL(blob);
  const a = document.createElement("a");
  a.href = url;
  a.download = "laporan-penjualan-" + isoDate(f) + ".csv";
  a.click();
  URL.revokeObjectURL(url);
  toast("<strong>Berhasil</strong><br>File CSV sudah diunduh.");
});

$("printBtn").addEventListener("click", () => {
  window.print();
});

function toast(html) {
  const t = $("toast");
  t.innerHTML = html;
  t.classList.add("show");
  clearTimeout(toast.timer);
  toast.timer = setTimeout(() => t.classList.remove("show"), 3200);
}

// ---- Mulai ----
render();
