// Mengambil data dari Laravel
const db = window.dbData || {
    hourly: [],
    daily: [],
    topHari: [],
    topMinggu: [],
    topBulan: [],
    skus: [],
    utang: [],
    bills: [],
};

const $ = (id) => document.getElementById(id);
const pad = (n) => String(n).padStart(2, "0");
const iso = (d) =>
    d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate());
const addDays = (n) => {
    const d = new Date();
    d.setDate(d.getDate() + n);
    return iso(d);
};
const parseISO = (s) => {
    const [y, m, d] = s.split("-").map(Number);
    return new Date(y, m - 1, d);
};
const daysUntil = (s) => {
    const t = new Date();
    t.setHours(0, 0, 0, 0);
    return Math.round((parseISO(s) - t) / 864e5);
};
const fmtDate = (s) =>
    parseISO(s).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
    });
const rupiah = (n) => "Rp " + n.toLocaleString("id-ID");
const compact = (n) =>
    n >= 1e6
        ? (n / 1e6).toFixed(1).replace(".", ",") + " jt"
        : n >= 1e3
          ? Math.round(n / 1e3) + " rb"
          : String(n);
const esc = (s) =>
    String(s).replace(
        /[&<>"]/g,
        (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c],
    );

const now = new Date();
const nowHour = now.getHours();
const HARI = ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"];

// PER JAM (Hari Ini) dari Database
const hourly = [];
for (let h = 8; h <= 20; h++) {
    if (h > nowHour) {
        hourly.push({
            label: pad(h),
            total: 0,
            trx: 0,
            future: true,
            name: "Pukul " + pad(h) + ".00",
        });
        continue;
    }
    const dbH = db.hourly.find((x) => parseInt(x.label) === h);
    hourly.push({
        label: pad(h),
        total: dbH ? dbH.total : 0,
        trx: dbH ? dbH.trx : 0,
        name: "Pukul " + pad(h) + ".00",
    });
}

// PER HARI (31 Hari Terakhir) dari Database
const daily = [];
for (let i = 30; i >= 0; i--) {
    const d = new Date();
    d.setDate(d.getDate() - i);
    const dateStr = iso(d);
    const dbD = db.daily.find((x) => x.date === dateStr);

    daily.push({
        date: d,
        total: dbD ? dbD.total : 0,
        trx: dbD ? dbD.trx : 0,
    });
}

const dayBucket = (b, i, arr) => ({
    label: "",
    total: b.total,
    trx: b.trx,
    now: i === arr.length - 1,
    name:
        HARI[b.date.getDay()] +
        ", " +
        b.date.getDate() +
        " " +
        b.date.toLocaleDateString("id-ID", { month: "short" }),
    short: HARI[b.date.getDay()],
    dayNum: b.date.getDate(),
});

function seriesFor(p) {
    if (p === "hari") return hourly;
    if (p === "minggu")
        return daily
            .slice(-7)
            .map(dayBucket)
            .map((b) => ({ ...b, label: b.short }));
    const first = now.getDate();
    const arr = daily.slice(-first).map(dayBucket);
    return arr.map((b, i) => ({
        ...b,
        label:
            b.dayNum === 1 || b.dayNum % 5 === 0 || i === arr.length - 1
                ? String(b.dayNum)
                : "",
    }));
}

// BARANG TERLARIS dari Database
function topFor(p) {
    let list = [];
    if (p === "hari") list = db.topHari;
    else if (p === "minggu") list = db.topMinggu;
    else list = db.topBulan;

    if (!list) return [];

    return list
        .map((x) => ({
            nama: x.nama,
            unit: x.unit,
        }))
        .filter((x) => x.unit > 0)
        .slice(0, 5);
}

// STOK MENIPIS, TAGIHAN, PIUTANG dari Database
const SKUS = db.skus || [];
const BILLS = db.bills || [];
const UTANG = db.utang || [];

// ---- Render ----
const periodeNama = {
    hari: "hari ini",
    minggu: "7 hari terakhir",
    bulan: "bulan ini",
};
let periode = "hari";

function renderStats(series) {
    const total = series.reduce((t, b) => t + b.total, 0);
    const trx = series.reduce((t, b) => t + b.trx, 0);
    $("sTotal").textContent = rupiah(total);
    $("sTotalNote").textContent = trx
        ? "Rata-rata " +
          rupiah(Math.round(total / trx / 1000) * 1000) +
          " per transaksi"
        : "Belum ada transaksi";
    $("sTrx").textContent = trx;
    $("sTrxNote").textContent = periodeNama[periode];
    const u = UTANG.reduce((t, x) => t + x.total, 0);
    $("sUtang").textContent = rupiah(u);
    $("sUtangNote").textContent = UTANG.length + " transaksi bayar nanti";
}

function renderChart(series) {
    const max = Math.max(...series.map((b) => b.total));
    $("chartTitle").textContent = "Penjualan " + periodeNama[periode];

    if (max === 0) {
        $("chart").innerHTML = "";
        $("axis").innerHTML = "";
        $("readout").textContent =
            "Belum ada transaksi " + periodeNama[periode] + ".";
        return;
    }

    $("chart").innerHTML =
        '<span class="chart-max" aria-hidden="true">' +
        compact(max) +
        "</span>" +
        series
            .map((b, i) => {
                const h = b.future
                    ? 0
                    : Math.max((b.total / max) * 100, b.total ? 2 : 0);
                const isNow =
                    periode === "hari"
                        ? !b.future &&
                          i === series.filter((x) => !x.future).length - 1
                        : b.now;
                return (
                    '<div class="col-bar' +
                    (isNow ? " now" : "") +
                    '" tabindex="0" role="img" data-i="' +
                    i +
                    '" aria-label="' +
                    esc(b.name) +
                    ": " +
                    rupiah(b.total) +
                    ", " +
                    b.trx +
                    ' transaksi"><span style="height:' +
                    h +
                    '%"></span></div>'
                );
            })
            .join("");

    $("axis").innerHTML = series
        .map((b) => "<span>" + b.label + "</span>")
        .join("");
    $("readout").textContent =
        "Arahkan atau ketuk batang untuk melihat rinciannya.";

    const show = (i) => {
        const b = series[i];
        $("readout").innerHTML =
            "<strong>" +
            esc(b.name) +
            "</strong> · " +
            rupiah(b.total) +
            " · " +
            b.trx +
            " transaksi";
    };
    $("chart")
        .querySelectorAll(".col-bar")
        .forEach((el) => {
            ["mouseenter", "focus", "click"].forEach((ev) =>
                el.addEventListener(ev, () => show(+el.dataset.i)),
            );
        });
}

function renderTop() {
    const list = topFor(periode);
    $("topPeriode").textContent = periodeNama[periode];
    if (!list.length) {
        $("rank").innerHTML =
            '<div class="empty">Belum ada barang terjual ' +
            periodeNama[periode] +
            ".</div>";
        return;
    }
    const max = list[0].unit;
    $("rank").innerHTML = list
        .map(
            (x) =>
                '<div class="rank-row"><div class="top"><span>' +
                esc(x.nama) +
                "</span><span>" +
                x.unit +
                ' terjual</span></div><div class="track"><i style="width:' +
                Math.round((x.unit / max) * 100) +
                '%"></i></div></div>',
        )
        .join("");
}

function renderLow() {
    const low = SKUS.filter((s) => s.stok <= s.min).sort(
        (a, b) => a.stok - b.stok,
    );
    if (!low.length) {
        $("low").innerHTML = '<div class="empty">Semua stok aman.</div>';
        return;
    }
    const shown = low.slice(0, 6);
    $("low").innerHTML =
        shown
            .map((s) => {
                const habis = s.stok === 0;
                return (
                    '<div class="item"><div><div class="name">' +
                    esc(s.nama) +
                    '</div><div class="sub ' +
                    (habis ? "c-bad" : "c-warn") +
                    '"><span class="dot"></span>' +
                    (habis ? "Habis" : "Menipis") +
                    '</div></div><div class="amt">' +
                    s.stok +
                    ' <span style="color:var(--text-muted);font-size:0.78rem">/ min ' +
                    s.min +
                    "</span></div></div>"
                );
            })
            .join("") +
        (low.length > shown.length
            ? '<a class="more" href="/admin/produk">Lihat semua (' +
              low.length +
              ")</a>"
            : "");
}

function renderBills() {
    const list = BILLS.slice().sort((a, b) => a.jatuh.localeCompare(b.jatuh));
    if (!list.length) {
        $("bills").innerHTML =
            '<div class="empty">Tidak ada tagihan yang belum dibayar.</div>';
        return;
    }
    $("bills").innerHTML = list
        .map((b) => {
            const d = daysUntil(b.jatuh);
            const cls = d < 0 ? "c-bad" : d <= 7 ? "c-warn" : "";
            const txt =
                d < 0
                    ? "Terlambat " + Math.abs(d) + " hari"
                    : d === 0
                      ? "Jatuh tempo hari ini"
                      : d + " hari lagi";
            return (
                '<div class="item"><div><div class="name">' +
                esc(b.supplier) +
                '</div><div class="sub ' +
                cls +
                '"><span class="dot"></span>' +
                txt +
                " · " +
                fmtDate(b.jatuh) +
                '</div></div><div class="amt">' +
                rupiah(b.total) +
                "</div></div>"
            );
        })
        .join("");
}

function render() {
    const series = seriesFor(periode);
    renderStats(series);
    renderChart(series);
    renderTop();
}

document.querySelectorAll("[data-p]").forEach((b) =>
    b.addEventListener("click", () => {
        periode = b.dataset.p;
        document
            .querySelectorAll("[data-p]")
            .forEach((x) => x.setAttribute("aria-pressed", x === b));
        render();
    }),
);

$("tanggal").textContent = now.toLocaleDateString("id-ID", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
});
render();
renderLow();
renderBills();
