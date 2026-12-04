// Data dari PiutangController (hanya piutang yang belum lunas):
// { id, nama, hp, tanggal (ISO), items: [{nama, qty, total}], total, catatan,
//   qris: null | {qr_url, expires_at, total} }
const CFG = window.dbPiutang || {};
let DEBTS = CFG.debts || [];
const BASE = CFG.base || "/admin/piutang";
const CSRF =
    (document.querySelector('meta[name="csrf-token"]') || {}).content || "";

const state = {
    cari: "",
    age: "semua",
    bayarId: null,
    metode: "tunai",
    saving: false,
    qr: null,
};

const $ = (id) => document.getElementById(id);
const pad = (n) => String(n).padStart(2, "0");
const rupiah = (n) => "Rp " + Number(n || 0).toLocaleString("id-ID");
const esc = (s) =>
    String(s).replace(
        /[&<>"]/g,
        (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c],
    );
const cleanHp = (hp) => (hp || "").replace(/\D/g, "");
// Nomor untuk WhatsApp / pencocokan pelanggan: 0812... -> 62812...
const normHp = (hp) => {
    const d = cleanHp(hp);
    if (d === "") return "";
    if (d.startsWith("0")) return "62" + d.slice(1);
    if (d.startsWith("8")) return "62" + d;
    return d;
};
const daysAgo = (iso) => Math.floor((Date.now() - new Date(iso)) / 864e5);
const fmtDate = (iso) =>
    new Date(iso).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
const byId = (id) => DEBTS.find((x) => x.id === id);

function ageOf(d) {
    const n = daysAgo(d.tanggal);
    if (n <= 7) return "baru";
    if (n <= 30) return "lama";
    return "sangat";
}

function ageLabel(d) {
    const n = daysAgo(d.tanggal);
    if (n <= 0) return "Hari ini";
    if (n === 1) return "Kemarin";
    return n + " hari lalu";
}

function ageClass(d) {
    const n = daysAgo(d.tanggal);
    if (n > 30) return "bad";
    if (n > 7) return "warn";
    return "ok";
}

function cocok(d) {
    if (state.age !== "semua" && ageOf(d) !== state.age) return false;
    if (!state.cari) return true;
    const q = state.cari;
    if (d.nama.toLowerCase().includes(q)) return true;
    // Cocokkan HP hanya kalau yang diketik memuat angka
    const digits = cleanHp(q);
    return digits !== "" && cleanHp(d.hp).includes(digits);
}

function waLink(d) {
    const text = encodeURIComponent(
        "Halo " +
            d.nama +
            ", ini pengingat dari Champions Sports Gowa. Ada transaksi bayar nanti sebesar " +
            rupiah(d.total) +
            " dari tanggal " +
            fmtDate(d.tanggal) +
            ". Mohon diselesaikan saat berkesempatan. Terima kasih 🙏",
    );
    return "https://wa.me/" + normHp(d.hp) + "?text=" + text;
}

// ---- Kirim ke server ----
async function kirim(url, method, body) {
    const opsi = {
        method,
        headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            "X-CSRF-TOKEN": CSRF,
        },
    };
    if (method !== "GET") opsi.body = JSON.stringify(body || {});

    let res;
    try {
        res = await fetch(url, opsi);
    } catch (e) {
        throw new Error(
            "Gagal terhubung ke server. Periksa koneksi lalu coba lagi.",
        );
    }

    if (res.status === 419 || res.status === 401) {
        throw new Error(
            "Sesi sudah habis. Refresh halaman (Ctrl+F5) lalu ulangi.",
        );
    }

    let data = null;
    try {
        data = await res.json();
    } catch (e) {
        throw new Error(
            "Respons server tidak terbaca (kode " +
                res.status +
                "). Cek storage/logs/laravel.log.",
        );
    }

    if (!res.ok) {
        const err = new Error(
            data.message || "Gagal (kode " + res.status + ").",
        );
        err.data = data;
        throw err;
    }
    return data;
}

function pakaiData(data) {
    if (data && Array.isArray(data.debts)) {
        DEBTS = data.debts;
        render();
    }
}

async function muatUlang() {
    try {
        pakaiData(await kirim(BASE + "?data=1", "GET"));
    } catch (e) {
        /* abaikan, data lama tetap tampil */
    }
}

// ---- Tampilan ----
function renderStats() {
    const total = DEBTS.reduce((s, d) => s + d.total, 0);
    $("sTotal").textContent = rupiah(total);
    $("sTotalNote").textContent = DEBTS.length + " transaksi belum lunas";

    // Pelanggan unik: pakai nomor HP, kalau kosong pakai nama
    const unik = new Set(
        DEBTS.map((d) => normHp(d.hp) || d.nama.trim().toLowerCase()),
    );
    $("sCust").textContent = unik.size;

    if (DEBTS.length) {
        const oldest = DEBTS.slice().sort(
            (a, b) => new Date(a.tanggal) - new Date(b.tanggal),
        )[0];
        $("sOldest").textContent = daysAgo(oldest.tanggal) + " hari";
        $("sOldestNote").textContent =
            oldest.nama + " · " + fmtDate(oldest.tanggal);
    } else {
        $("sOldest").textContent = "—";
        $("sOldestNote").textContent = "";
    }
}

function render() {
    renderStats(); // statistik dari semua piutang, bukan yang terfilter

    // Urutkan: terlama duluan
    const sorted = DEBTS.filter(cocok).sort(
        (a, b) => new Date(a.tanggal) - new Date(b.tanggal),
    );

    if (!sorted.length) {
        $("list").innerHTML = DEBTS.length
            ? '<div class="empty"><h2>Tidak ada hasil</h2>' +
              "<p>Tidak ada piutang yang cocok dengan pencarian atau filter ini.</p></div>"
            : '<div class="empty"><h2>Tidak ada piutang</h2>' +
              "<p>Semua pelanggan sudah lunas, atau belum ada transaksi bayar nanti.</p>" +
              '<a href="' +
              esc(CFG.kasirUrl || "#") +
              '" class="btn-small primary" style="padding:.75rem 1.5rem;font-size:.9rem;">Buka kasir</a></div>';
        return;
    }

    $("list").innerHTML = sorted
        .map((d) => {
            const overdue = daysAgo(d.tanggal) > 7;
            const jumlahItem = d.items.reduce((s, it) => s + it.qty, 0);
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
            const wa = normHp(d.hp)
                ? '<a class="btn-small wa" href="' +
                  waLink(d) +
                  '" target="_blank" rel="noopener">Ingatkan via WhatsApp</a>'
                : '<button type="button" class="btn-small wa" disabled title="Nomor HP belum diisi">Ingatkan via WhatsApp</button>';

            const menungguBadge = d.qris
                ? '<span class="due-badge warn">Menunggu QRIS</span>'
                : "";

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
                (d.hp ? esc(d.hp) : "Tanpa nomor HP") +
                "</div>" +
                "</div>" +
                "<div>" +
                '<div class="debtor-total">' +
                rupiah(d.total) +
                "</div>" +
                '<div class="debtor-total-sub">' +
                jumlahItem +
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
                menungguBadge +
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
                '<button class="btn-small primary" data-act="bayar" data-id="' +
                d.id +
                '">' +
                (d.qris ? "Lihat QR" : "Bayar") +
                "</button>" +
                wa +
                "</div>" +
                "</article>"
            );
        })
        .join("");
}

function toast(html) {
    const t = $("toast");
    t.innerHTML = html;
    t.classList.add("show");
    clearTimeout(toast.timer);
    toast.timer = setTimeout(() => t.classList.remove("show"), 3500);
}

function toastError(pesan) {
    toast("<strong>Gagal</strong><br>" + esc(pesan));
}

// ---- Dialog pembayaran ----
function failBayar(msg) {
    $("errBayar").textContent = msg;
    $("errBayar").classList.add("show");
}

function setMetode(m) {
    state.metode = m;
    document
        .querySelectorAll("#metodeBayar [data-metode]")
        .forEach((x) => x.setAttribute("aria-pressed", x.dataset.metode === m));
    $("bayarBtn").textContent = m === "qris" ? "Buat QR" : "Terima tunai";
}

$("metodeBayar").addEventListener("click", (e) => {
    const b = e.target.closest("[data-metode]");
    if (b) setMetode(b.dataset.metode);
});

function openBayar(id) {
    const d = byId(id);
    if (!d) return;

    state.bayarId = id;
    setMetode("tunai");

    $("errBayar").classList.remove("show");
    $("bNama").textContent = d.nama;

    const jumlahItem = d.items.reduce((s, it) => s + it.qty, 0);

    $("bInfo").textContent =
        jumlahItem + " item · transaksi " + fmtDate(d.tanggal);

    // Tampilkan rincian barang yang diutang
    $("bItems").innerHTML = d.items
        .map(
            (it) => `
                <div class="bayar-item">
                    <div class="bayar-item-info">
                        <span class="bayar-item-nama">${esc(it.nama)}</span>
                        <span class="bayar-item-qty">${it.qty} buah</span>
                    </div>
                    <span class="bayar-item-total">${rupiah(it.total)}</span>
                </div>
            `,
        )
        .join("");

    $("bTotal").textContent = rupiah(d.total);
    $("bayarBtn").disabled = d.total < 1;

    $("dlgBayar").showModal();
}

$("closeBayar").addEventListener("click", () => $("dlgBayar").close());
$("batalBayar").addEventListener("click", () => $("dlgBayar").close());

$("bayarBtn").addEventListener("click", async () => {
    if (state.saving) return;
    const id = state.bayarId;
    const metode = state.metode;
    const d = byId(id);
    if (!d) return;

    $("errBayar").classList.remove("show");
    state.saving = true;
    $("bayarBtn").disabled = true;

    try {
        const data = await kirim(BASE + "/" + id + "/bayar", "POST", {
            metode,
        });
        pakaiData(data);
        $("dlgBayar").close();

        if (metode === "qris" && data.qris) {
            openQrWindow(id, d.nama, data.qris);
        } else {
            toast(
                "<strong>Piutang lunas (tunai)</strong><br>" +
                    esc(d.nama) +
                    " · " +
                    rupiah(d.total),
            );
        }
    } catch (err) {
        if (err.data && err.data.debts) pakaiData(err.data);
        failBayar(err.message);
    } finally {
        state.saving = false;
        $("bayarBtn").disabled = false;
    }
});

// ---- Jendela QRIS ----
function stopQr() {
    const q = state.qr;
    if (!q) return;
    clearInterval(q.poll);
    clearInterval(q.tick);
    state.qr = null;
}

function openQrWindow(debtId, nama, qris) {
    stopQr();

    state.qr = {
        debtId,
        nama,
        total: qris.total,
        expires: new Date(qris.expires_at).getTime(),
        poll: null,
        tick: null,
        busy: false,
        cekExpire: false,
    };

    $("errQr").classList.remove("show");
    $("qNama").textContent = nama;
    $("qTotal").textContent = rupiah(qris.total);
    $("qImg").src = qris.qr_url || "";
    $("qBatal").disabled = false;

    tickQr();
    state.qr.tick = setInterval(tickQr, 1000);
    state.qr.poll = setInterval(pollQr, 3000);

    if (!$("dlgQr").open) $("dlgQr").showModal();
}

function tickQr() {
    const q = state.qr;
    if (!q) return;
    const sisa = Math.max(0, Math.floor((q.expires - Date.now()) / 1000));
    $("qTimer").textContent =
        sisa > 0
            ? "Berlaku " + pad(Math.floor(sisa / 60)) + ":" + pad(sisa % 60)
            : "QR sudah kedaluwarsa";

    if (sisa === 0 && !q.cekExpire) {
        q.cekExpire = true;
        cekKedaluwarsa();
    }
}

async function cekKedaluwarsa() {
    try {
        await kirim(BASE + "/bereskan", "POST");
    } catch (e) {
        /* abaikan */
    }
    await akhiriQr();
}

async function pollQr() {
    const q = state.qr;
    if (!q || q.busy) return;
    q.busy = true;
    try {
        const r = await kirim(BASE + "/" + q.debtId + "/status", "GET");
        if (state.qr !== q) return;
        if (r.status === "lunas" || r.status === "batal") await akhiriQr();
    } catch (e) {
        /* gangguan sesaat */
    } finally {
        q.busy = false;
    }
}

async function akhiriQr() {
    const q = state.qr;
    if (!q) return;
    const { debtId, nama, total } = q;

    stopQr();
    if ($("dlgQr").open) $("dlgQr").close();
    await muatUlang();

    // Kalau sudah tidak ada di daftar piutang, berarti sudah lunas
    if (!byId(debtId)) {
        toast(
            "<strong>Pembayaran QRIS diterima</strong><br>" +
                esc(nama) +
                " · " +
                rupiah(total),
        );
    } else {
        toast(
            "<strong>QRIS tidak jadi dibayar</strong><br>Piutang masih belum lunas.",
        );
    }
}

$("qBatal").addEventListener("click", async () => {
    const q = state.qr;
    if (!q) return;
    $("qBatal").disabled = true;
    $("errQr").classList.remove("show");
    try {
        await kirim(BASE + "/" + q.debtId + "/batal", "POST");
        await akhiriQr();
    } catch (e) {
        if (e.data && e.data.debts) pakaiData(e.data);
        $("errQr").textContent = e.message;
        $("errQr").classList.add("show");
        $("qBatal").disabled = false;
        // Kalau ternyata sudah lunas, jendela ditutup
        if (!byId(q.debtId)) await akhiriQr();
    }
});

$("closeQr").addEventListener("click", () => {
    $("dlgQr").close();
    toast(
        "QR masih berlaku. Buka lagi lewat tombol <strong>Lihat QR</strong>.",
    );
});

$("dlgQr").addEventListener("close", stopQr);

// ---- Event daftar ----
$("list").addEventListener("click", (e) => {
    const b = e.target.closest("[data-act='bayar']");
    if (!b || b.disabled) return;
    const d = byId(+b.dataset.id);
    if (!d) return;

    if (d.qris) openQrWindow(d.id, d.nama, d.qris);
    else openBayar(d.id);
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

// ---- Mulai ----
render();

// Bereskan QRIS yang menggantung (sudah dibayar / kedaluwarsa) lalu segarkan
kirim(BASE + "/bereskan", "POST")
    .then((r) => {
        if (r && r.berubah > 0) return muatUlang();
    })
    .catch(() => {});
