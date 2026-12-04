// ==========================================================
// Pesanan senar, versi database.
// Data awal dari window.dbOrders (disuntik di Blade).
// status: antre | dikerjakan | selesai | diambil
// bayar : belum_lunas | lunas
// senar_mode: sendiri | toko
// qris  : null, atau data QRIS yang sedang menunggu pembayaran
// Halaman hanya memuat pesanan aktif + yang diambil dalam 7 hari terakhir.
// ==========================================================
let ORDERS = window.dbOrders || [];
const HARGA_DEFAULT = Number(window.dbHargaDefault || 0);
const SENAR_LIST = window.dbSenarList || [];

const state = {
    status: "semua",
    cari: "",
    editId: null,
    saving: false,
    bayarId: null,
    lanjutDiambil: false,
    metode: "tunai",
    senarMode: "sendiri",
    qr: null,
};

const BASE_URL = "/admin/pesanan-senar";
const QRIS_URL = "/admin/kasir/qris";
const CSRF = document.querySelector('meta[name="csrf-token"]').content;

const $ = (id) => document.getElementById(id);
const pad = (n) => String(n).padStart(2, "0");
const esc = (s) =>
    String(s).replace(
        /[&<>"]/g,
        (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c],
    );
const byId = (id) => ORDERS.find((o) => o.id === id);
const cleanHp = (hp) => (hp || "").replace(/\D/g, "");
const fmtRp = (n) => "Rp " + Number(n || 0).toLocaleString("id-ID");
const fmtDate = (iso) =>
    new Date(iso).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
    });
const fmtTime = (iso) =>
    new Date(iso).toLocaleTimeString("id-ID", {
        hour: "2-digit",
        minute: "2-digit",
    });

function fmtDateTime(iso) {
    const d = new Date(iso);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const target = new Date(d);
    target.setHours(0, 0, 0, 0);
    const diff = Math.round((target - today) / 864e5);
    let day;
    if (diff === 0) day = "Hari ini";
    else if (diff === 1) day = "Besok";
    else if (diff === -1) day = "Kemarin";
    else
        day = d.toLocaleDateString("id-ID", {
            day: "numeric",
            month: "short",
        });
    return day + ", " + fmtTime(iso);
}

function isoLocal(d) {
    return (
        d.getFullYear() +
        "-" +
        pad(d.getMonth() + 1) +
        "-" +
        pad(d.getDate()) +
        "T" +
        pad(d.getHours()) +
        ":" +
        pad(d.getMinutes())
    );
}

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
            "Gagal terhubung ke server. Cek koneksi lalu coba lagi.",
        );
    }

    if (res.status === 419 || res.status === 401) {
        throw new Error(
            "Sesi habis. Refresh halaman (Ctrl+F5) lalu coba lagi.",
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
    if (data && Array.isArray(data.orders)) {
        ORDERS = data.orders;
        renderStats();
        renderOrders();
    }
}

async function muatUlang() {
    try {
        pakaiData(await kirim(BASE_URL + "?data=1", "GET"));
    } catch (e) {
        /* abaikan, data lama tetap tampil */
    }
}

function defaultEstimasi() {
    const aktif = ORDERS.filter(
        (o) => o.status === "antre" || o.status === "dikerjakan",
    ).length;
    const d = new Date();
    d.setMinutes(d.getMinutes() + (aktif + 1) * 30);
    return isoLocal(d);
}

function renderStats() {
    const antre = ORDERS.filter((o) => o.status === "antre").length;
    const kerja = ORDERS.filter((o) => o.status === "dikerjakan").length;
    const belum = ORDERS.filter((o) => o.bayar === "belum_lunas").length;
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1);
    const selesaiHariIni = ORDERS.filter((o) => {
        if (o.status !== "selesai" || !o.selesai) return false;
        const d = new Date(o.selesai);
        return d >= today && d < tomorrow;
    }).length;
    $("sAntre").textContent = antre;
    $("sKerja").textContent = kerja;
    $("sSelesai").textContent = selesaiHariIni;
    $("sAktif").textContent = antre + kerja;

    // Jumlah "Belum lunas" ditampilkan sebagai teks di opsi dropdown filter
    const optBelum = document.querySelector(
        '#filterStatus option[value="belum_lunas"]',
    );
    if (optBelum) {
        optBelum.textContent =
            "Belum lunas" + (belum ? " (" + belum + ")" : "");
    }
}

function renderOrders() {
    const order = { antre: 1, dikerjakan: 2, selesai: 3, diambil: 4 };
    let list = ORDERS.filter((o) => {
        if (state.status === "belum_lunas") {
            if (o.bayar !== "belum_lunas") return false;
        } else if (state.status !== "semua" && o.status !== state.status) {
            return false;
        }
        if (!state.cari) return true;
        const q = state.cari;
        return (
            o.nama.toLowerCase().includes(q) ||
            cleanHp(o.hp).includes(cleanHp(q)) ||
            o.raket.toLowerCase().includes(q)
        );
    });

    list.sort((a, b) => {
        const sa = order[a.status] - order[b.status];
        if (sa !== 0) return sa;
        if (a.status === "antre" || a.status === "dikerjakan") {
            return new Date(a.masuk) - new Date(b.masuk);
        }
        const ta = new Date(a.diambil || a.selesai || a.masuk);
        const tb = new Date(b.diambil || b.selesai || b.masuk);
        return tb - ta;
    });

    if (!list.length) {
        if (state.status === "belum_lunas") {
            $("orders").innerHTML =
                '<div class="empty"><h2>Semua pesanan sudah lunas</h2>' +
                "<p>Tidak ada pesanan yang menunggu pembayaran.</p></div>";
            return;
        }
        $("orders").innerHTML =
            '<div class="empty"><h2>Belum ada pesanan</h2>' +
            "<p>Catat raket yang dititip pelanggan untuk memulai antrean.</p>" +
            '<button class="btn-primary" id="emptyAdd">Catat pesanan baru</button></div>';
        const e = $("emptyAdd");
        if (e) e.addEventListener("click", () => openForm());
        return;
    }

    $("orders").innerHTML = list
        .map((o) => {
            const last = o.terakhir;
            const lastHTML = last
                ? `<div class="order-last">Terakhir ${fmtDate(last.tanggal)}: <strong>${last.tarikan} lbs ${esc(last.senar)}</strong></div>`
                : "";

            const belumLunas = o.bayar === "belum_lunas";

            let actions =
                '<button class="btn-small" data-act="edit" data-id="' +
                o.id +
                '">Ubah</button>';

            if (belumLunas) {
                actions =
                    '<button class="btn-small pay" data-act="bayar" data-id="' +
                    o.id +
                    '">' +
                    (o.qris ? "Lihat QR" : "Bayar") +
                    "</button>" +
                    actions;
            }

            if (o.status === "antre") {
                actions =
                    '<button class="btn-small primary" data-act="next" data-id="' +
                    o.id +
                    '">Mulai kerjakan</button>' +
                    actions;
            } else if (o.status === "dikerjakan") {
                actions =
                    '<button class="btn-small primary" data-act="next" data-id="' +
                    o.id +
                    '">Tandai selesai</button>' +
                    actions;
            } else if (o.status === "selesai") {
                actions =
                    '<button class="btn-small primary" data-act="next" data-id="' +
                    o.id +
                    '">Sudah diambil</button>' +
                    '<a class="btn-small wa" href="' +
                    waLink(o) +
                    '" target="_blank" rel="noopener">Kirim WhatsApp</a>' +
                    actions;
            }

            const qnum =
                o.status === "antre" || o.status === "dikerjakan"
                    ? String(
                          list.filter(
                              (x) =>
                                  x.status === o.status &&
                                  new Date(x.masuk) <= new Date(o.masuk),
                          ).length,
                      )
                    : "";

            const total = (o.biaya || 0) + (o.string_price || 0);
            const biayaHTML =
                total > 0
                    ? '<div class="order-last">Total: <strong>' +
                      fmtRp(total) +
                      "</strong></div>"
                    : "";

            let bayarBadge;
            if (!belumLunas) {
                bayarBadge = '<span class="badge lunas">Lunas</span>';
            } else if (o.qris) {
                bayarBadge =
                    '<span class="badge menunggu">Menunggu QRIS</span>';
            } else {
                bayarBadge = '<span class="badge belum">Belum lunas</span>';
            }

            const senarVal =
                o.senar_mode === "toko"
                    ? esc(o.senar) + " · beli toko"
                    : esc(o.senar);

            return (
                '<article class="order ' +
                o.status +
                '" data-id="' +
                o.id +
                '">' +
                '<div class="order-top">' +
                '<div class="order-cust">' +
                (qnum ? '<div class="queue-badge">' + qnum + "</div>" : "") +
                "<div>" +
                '<div class="order-name">' +
                esc(o.nama) +
                "</div>" +
                '<div class="order-hp">' +
                esc(o.hp) +
                "</div>" +
                "</div>" +
                "</div>" +
                '<div class="order-badges">' +
                '<span class="badge ' +
                o.status +
                '">' +
                statusLabel(o.status) +
                "</span>" +
                bayarBadge +
                "</div>" +
                "</div>" +
                '<div class="order-specs">' +
                '<div class="spec"><span class="spec-label">Raket</span><span class="spec-val">' +
                esc(o.raket) +
                "</span></div>" +
                '<div class="spec"><span class="spec-label">Senar</span><span class="spec-val">' +
                senarVal +
                "</span></div>" +
                '<div class="spec"><span class="spec-label">Tarikan</span><span class="spec-val">' +
                o.tarikan +
                " lbs</span></div>" +
                '<div class="spec"><span class="spec-label">Estimasi</span><span class="spec-val">' +
                fmtDateTime(o.estimasi) +
                "</span></div>" +
                "</div>" +
                biayaHTML +
                lastHTML +
                (o.catatan
                    ? '<div class="order-last">Catatan: ' +
                      esc(o.catatan) +
                      "</div>"
                    : "") +
                '<div class="order-actions">' +
                actions +
                "</div>" +
                "</article>"
            );
        })
        .join("");
}

function statusLabel(s) {
    return (
        {
            antre: "Antre",
            dikerjakan: "Dikerjakan",
            selesai: "Selesai",
            diambil: "Sudah diambil",
        }[s] || s
    );
}

function waLink(o) {
    const hp = cleanHp(o.hp).replace(/^0/, "62");
    const text = encodeURIComponent(
        `Halo ${o.nama}, raket ${o.raket} sudah selesai dipasang (${o.senar} ${o.tarikan} lbs). Silakan diambil di toko Champions Sports Gowa.`,
    );
    return "https://wa.me/" + hp + "?text=" + text;
}

const NEXT = {
    antre: "dikerjakan",
    dikerjakan: "selesai",
    selesai: "diambil",
};

async function advanceOrder(id, btn) {
    const o = byId(id);
    if (!o) return;
    const next = NEXT[o.status];
    if (!next) return;

    if (btn) btn.disabled = true;
    try {
        const data = await kirim(BASE_URL + "/" + id + "/status", "PATCH", {
            dari: o.status,
        });
        pakaiData(data);
        toast(
            "<strong>Status diperbarui</strong><br>" +
                esc(o.nama) +
                " · " +
                statusLabel(next),
        );
    } catch (e) {
        if (e.data) pakaiData(e.data);
        toast("<strong>Gagal</strong><br>" + esc(e.message));
    } finally {
        if (btn) btn.disabled = false;
    }
}

$("orders").addEventListener("click", (e) => {
    const b = e.target.closest("[data-act]");
    if (!b) return;
    const id = +b.dataset.id;
    const o = byId(id);

    if (b.dataset.act === "next") {
        if (o && o.status === "selesai" && o.bayar === "belum_lunas") {
            if (o.qris) openQrWindow(id, o.qris, true);
            else openBayar(id, true);
        } else {
            advanceOrder(id, b);
        }
    } else if (b.dataset.act === "bayar") {
        if (!o) return;
        if (o.qris) openQrWindow(id, o.qris, false);
        else openBayar(id, false);
    } else if (b.dataset.act === "edit") {
        openForm(id);
    }
});

// Filter status: satu dropdown pil (menggantikan baris tombol lama)
const filterStatus = $("filterStatus");
if (filterStatus) {
    filterStatus.addEventListener("change", () => {
        state.status = filterStatus.value;
        renderOrders();
    });
}

$("cari").addEventListener("input", (e) => {
    state.cari = e.target.value.trim().toLowerCase();
    renderOrders();
});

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

function openBayar(id, lanjut) {
    const o = byId(id);
    if (!o) return;

    state.bayarId = id;
    state.lanjutDiambil = !!lanjut;
    setMetode("tunai");

    $("errBayar").classList.remove("show");
    $("bNama").textContent = o.nama;
    $("bRaket").textContent =
        o.raket + " · " + o.senar + " " + o.tarikan + " lbs";

    const biaya = o.biaya || 0;
    const stringPrice = o.string_price || 0;
    const total = biaya + stringPrice;

    $("bJasa").textContent = fmtRp(biaya);
    if (stringPrice > 0) {
        $("bSenarRow").hidden = false;
        $("bSenarHarga").textContent = fmtRp(stringPrice);
    } else {
        $("bSenarRow").hidden = true;
    }
    $("bTotal").textContent = fmtRp(total);

    $("bInfo").textContent = lanjut
        ? "Raket baru bisa ditandai sudah diambil setelah pembayaran diterima."
        : "";

    if (total < 1) {
        failBayar(
            "Biaya jasa dan senar belum diisi. Tutup, lalu ubah pesanan.",
        );
        $("bayarBtn").disabled = true;
    } else {
        $("bayarBtn").disabled = false;
    }

    $("dlgBayar").showModal();
}

$("closeBayar").addEventListener("click", () => $("dlgBayar").close());
$("batalBayar").addEventListener("click", () => $("dlgBayar").close());

$("bayarBtn").addEventListener("click", async () => {
    if (state.saving) return;
    const id = state.bayarId;
    const lanjut = state.lanjutDiambil;
    const metode = state.metode;
    const o = byId(id);
    if (!o) return;

    $("errBayar").classList.remove("show");
    state.saving = true;
    $("bayarBtn").disabled = true;

    try {
        const data = await kirim(BASE_URL + "/" + id + "/bayar", "POST", {
            metode,
        });
        pakaiData(data);
        $("dlgBayar").close();

        if (metode === "qris" && data.qris) {
            openQrWindow(id, data.qris, lanjut);
        } else {
            toast(
                "<strong>Pembayaran diterima</strong><br>" +
                    esc(o.nama) +
                    " · " +
                    fmtRp((o.biaya || 0) + (o.string_price || 0)),
            );
            if (lanjut) await advanceOrder(id, null);
        }
    } catch (err) {
        if (err.data && err.data.orders) pakaiData(err.data);
        failBayar(err.message);
    } finally {
        state.saving = false;
        const baru = byId(id);
        const totalBaru = baru
            ? (baru.biaya || 0) + (baru.string_price || 0)
            : 0;
        $("bayarBtn").disabled = !(
            baru &&
            totalBaru > 0 &&
            baru.bayar !== "lunas"
        );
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

function openQrWindow(orderId, qris, lanjut) {
    stopQr();

    const o = byId(orderId);
    state.qr = {
        orderId,
        saleId: qris.sale_id,
        lanjut: !!lanjut,
        expires: new Date(qris.expires_at).getTime(),
        poll: null,
        tick: null,
        busy: false,
        cekExpire: false,
    };

    $("errQr").classList.remove("show");
    $("qNama").textContent = o ? o.nama : "";
    $("qTotal").textContent = fmtRp(qris.total);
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
        await kirim(QRIS_URL + "/bereskan", "POST");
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
        const r = await kirim(QRIS_URL + "/" + q.saleId + "/status", "GET");
        if (state.qr !== q) return;
        if (r.status === "paid") await akhiriQr();
        else if (r.status === "expired" || r.status === "cancelled")
            await akhiriQr();
    } catch (e) {
        /* gangguan sesaat */
    } finally {
        q.busy = false;
    }
}

async function akhiriQr() {
    const q = state.qr;
    if (!q) return;
    const { orderId, lanjut } = q;

    stopQr();
    if ($("dlgQr").open) $("dlgQr").close();
    await muatUlang();

    const o = byId(orderId);
    if (o && o.bayar === "lunas") {
        toast(
            "<strong>Pembayaran QRIS diterima</strong><br>" +
                esc(o.nama) +
                " · " +
                fmtRp((o.biaya || 0) + (o.string_price || 0)),
        );
        if (lanjut && o.status === "selesai") await advanceOrder(orderId, null);
    } else {
        toast(
            "<strong>QRIS tidak jadi dibayar</strong><br>Pesanan masih belum lunas.",
        );
    }
}

$("qBatal").addEventListener("click", async () => {
    const q = state.qr;
    if (!q) return;
    $("qBatal").disabled = true;
    $("errQr").classList.remove("show");
    try {
        await kirim(QRIS_URL + "/" + q.saleId + "/batal", "POST");
        await akhiriQr();
    } catch (e) {
        $("errQr").textContent = e.message;
        $("errQr").classList.add("show");
        $("qBatal").disabled = false;
    }
});

$("closeQr").addEventListener("click", () => {
    $("dlgQr").close();
    toast(
        "QR masih berlaku. Buka lagi lewat tombol <strong>Lihat QR</strong>.",
    );
});

$("dlgQr").addEventListener("close", stopQr);

// ---- Form ----
let riwayatTimer = null;
let riwayatSeq = 0;

function renderRiwayat() {
    clearTimeout(riwayatTimer);
    const mine = ++riwayatSeq;
    const hp = $("fHp").value.trim();
    const nama = $("fNama").value.trim();

    if (!cleanHp(hp) && !nama) {
        $("riwayatBox").hidden = true;
        return;
    }
    riwayatTimer = setTimeout(() => muatRiwayat(hp, nama, mine), 300);
}

async function muatRiwayat(hp, nama, mine) {
    const params = new URLSearchParams({ hp, nama });
    if (state.editId) params.set("kecuali", state.editId);

    let hist = [];
    try {
        const res = await fetch(BASE_URL + "?" + params.toString(), {
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
        });
        if (res.ok) {
            const j = await res.json();
            hist = Array.isArray(j.riwayat) ? j.riwayat : [];
        }
    } catch (e) {
        hist = [];
    }

    if (mine !== riwayatSeq) return;

    const box = $("riwayatBox");
    if (!hist.length) {
        box.hidden = true;
        return;
    }
    box.hidden = false;
    $("riwayatList").innerHTML = hist
        .map(
            (o) =>
                "<li><span>" +
                o.tarikan +
                " lbs · " +
                esc(o.senar) +
                "</span><span>" +
                esc(o.raket) +
                " · " +
                fmtDate(o.selesai || o.masuk) +
                "</span></li>",
        )
        .join("");
}

function updateBiayaHint() {
    const el = $("fBiaya");
    if (el.disabled) {
        const o = byId(state.editId);
        $("biayaHint").textContent =
            o && o.qris
                ? "QRIS sedang menunggu pembayaran, biaya dikunci."
                : "Sudah lunas, biaya tidak bisa diubah.";
        return;
    }
    const n = parseInt(el.value, 10);
    $("biayaHint").textContent = n > 0 ? fmtRp(n) : "";
}

function isiSenarToko() {
    const sel = $("fSenarToko");
    sel.innerHTML =
        '<option value="">— Pilih senar —</option>' +
        SENAR_LIST.map((s) => {
            const habis = s.stok < 1;
            return (
                '<option value="' +
                s.id +
                '"' +
                (habis ? " disabled" : "") +
                ">" +
                esc(s.nama) +
                " · " +
                fmtRp(s.harga) +
                (habis ? " (stok habis)" : "") +
                "</option>"
            );
        }).join("");
}

function updateSenarTokoHint() {
    const v = parseInt($("fSenarToko").value, 10);
    const item = SENAR_LIST.find((s) => s.id === v);
    $("senarTokoHint").textContent = item
        ? fmtRp(item.harga) + " · stok " + item.stok
        : "";
}

function setSenarMode(mode) {
    state.senarMode = mode;
    document
        .querySelectorAll("#senarMode [data-mode]")
        .forEach((x) =>
            x.setAttribute("aria-pressed", x.dataset.mode === mode),
        );
    $("senarSendiriField").hidden = mode !== "sendiri";
    $("senarTokoField").hidden = mode !== "toko";
    if (mode === "toko") updateSenarTokoHint();
}

$("senarMode").addEventListener("click", (e) => {
    const b = e.target.closest("[data-mode]");
    if (b && !b.disabled) setSenarMode(b.dataset.mode);
});

$("fSenarToko").addEventListener("change", updateSenarTokoHint);

function openForm(id) {
    state.editId = id || null;
    const o = id ? byId(id) : null;

    $("err").classList.remove("show");
    document
        .querySelectorAll("#form [aria-invalid]")
        .forEach((x) => x.removeAttribute("aria-invalid"));

    $("dlgTitle").textContent = o ? "Ubah pesanan" : "Catat pesanan baru";
    $("fNama").value = o ? o.nama : "";
    $("fHp").value = o ? o.hp : "";
    $("fRaket").value = o ? o.raket : "";
    $("fSenar").value = o ? o.senar : "";
    $("fTarikan").value = o ? o.tarikan : "";
    $("fCatatan").value = o ? o.catatan : "";

    const mode = o ? o.senar_mode || "sendiri" : "sendiri";
    setSenarMode(mode);
    isiSenarToko();
    if (mode === "toko" && o && o.string_variant_id) {
        $("fSenarToko").value = String(o.string_variant_id);
    } else {
        $("fSenarToko").value = "";
    }
    updateSenarTokoHint();

    const senarLocked = !!(o && (o.bayar === "lunas" || o.qris));
    document
        .querySelectorAll("#senarMode [data-mode]")
        .forEach((x) => (x.disabled = senarLocked));
    $("fSenar").disabled = senarLocked;
    $("fSenarToko").disabled = senarLocked;
    $("senarModeHint").textContent = senarLocked
        ? "Senar dikunci karena pesanan sudah lunas atau QRIS sedang menunggu."
        : "";

    if (o) {
        $("fBiaya").value = o.biaya || "";
        $("fBiaya").disabled = o.bayar === "lunas" || !!o.qris;
    } else {
        $("fBiaya").value = HARGA_DEFAULT || "";
        $("fBiaya").disabled = false;
    }
    updateBiayaHint();

    if (o) {
        $("fEstimasi").value = isoLocal(new Date(o.estimasi));
        $("estimasiHint").textContent = "";
    } else {
        $("fEstimasi").value = defaultEstimasi();
        $("estimasiHint").textContent =
            "Saran otomatis: antrean × 30 menit per raket.";
    }

    renderRiwayat();
    $("dlg").showModal();
    $("fNama").focus();
}

$("fNama").addEventListener("input", renderRiwayat);
$("fHp").addEventListener("input", renderRiwayat);

$("fTarikan").addEventListener("input", (e) => {
    e.target.value = e.target.value.replace(/\D/g, "").slice(0, 2);
});

$("fBiaya").addEventListener("input", (e) => {
    e.target.value = e.target.value.replace(/\D/g, "").slice(0, 8);
    updateBiayaHint();
});

$("addBtn").addEventListener("click", () => openForm());
$("closeBtn").addEventListener("click", () => $("dlg").close());
$("cancelBtn").addEventListener("click", () => $("dlg").close());

function fail(msg, el) {
    $("err").textContent = msg;
    $("err").classList.add("show");
    if (el) {
        el.setAttribute("aria-invalid", "true");
        el.focus();
    }
    $("dlg").scrollTo({ top: 0, behavior: "smooth" });
}

$("form").addEventListener("submit", async (e) => {
    e.preventDefault();
    if (state.saving) return;

    $("err").classList.remove("show");
    document
        .querySelectorAll("#form [aria-invalid]")
        .forEach((x) => x.removeAttribute("aria-invalid"));

    const nama = $("fNama").value.trim();
    const hp = $("fHp").value.trim();
    const raket = $("fRaket").value.trim();
    const tarikan = parseInt($("fTarikan").value, 10);
    const biaya = parseInt($("fBiaya").value, 10);
    const estimasi = $("fEstimasi").value;
    const biayaDikunci = $("fBiaya").disabled;
    const senarLocked = $("fSenar").disabled || $("fSenarToko").disabled;

    if (!nama) return fail("Nama pelanggan belum diisi.", $("fNama"));
    if (!/^(\+62|62|0)8[0-9]{7,12}$/.test(cleanHp(hp))) {
        return fail(
            "Nomor WhatsApp tidak valid. Contoh: 081234567890.",
            $("fHp"),
        );
    }
    if (!raket) return fail("Nama raket belum diisi.", $("fRaket"));

    let senar = "";
    let senarVariantId = null;
    const senarMode = state.senarMode;

    if (!senarLocked) {
        if (senarMode === "sendiri") {
            senar = $("fSenar").value.trim();
            if (!senar) return fail("Jenis senar belum diisi.", $("fSenar"));
        } else {
            const raw = $("fSenarToko").value;
            if (!raw) return fail("Pilih senar yang dibeli.", $("fSenarToko"));
            senarVariantId = parseInt(raw, 10);
            const opt = $("fSenarToko").selectedOptions[0];
            if (opt && opt.disabled)
                return fail(
                    "Senar ini stoknya habis. Isi stok dulu atau pilih senar lain.",
                    $("fSenarToko"),
                );
        }
    }

    if (!tarikan || tarikan < 15 || tarikan > 35) {
        return fail("Tarikan umumnya antara 15–35 lbs.", $("fTarikan"));
    }
    if (!biayaDikunci && (!biaya || biaya < 1)) {
        return fail("Biaya jasa belum diisi.", $("fBiaya"));
    }
    if (!estimasi) return fail("Estimasi selesai belum diisi.", $("fEstimasi"));

    const payload = {
        nama,
        hp,
        raket,
        tarikan,
        senar_mode: senarMode,
        senar: senarMode === "sendiri" ? senar : "",
        string_variant_id: senarVariantId,
        estimasi: new Date(estimasi).toISOString(),
        catatan: $("fCatatan").value.trim(),
    };
    if (!biayaDikunci) payload.biaya = biaya;

    const editing = state.editId;
    state.saving = true;
    $("saveBtn").disabled = true;

    try {
        const data = editing
            ? await kirim(BASE_URL + "/" + editing, "PUT", payload)
            : await kirim(BASE_URL, "POST", payload);

        pakaiData(data);
        $("dlg").close();
        toast(
            editing
                ? "<strong>Pesanan diperbarui</strong><br>" + esc(nama)
                : "<strong>Pesanan tersimpan</strong><br>" +
                      esc(nama) +
                      " · " +
                      tarikan +
                      " lbs",
        );
    } catch (err) {
        if (err.data && err.data.orders) pakaiData(err.data);
        fail(err.message);
    } finally {
        state.saving = false;
        $("saveBtn").disabled = false;
    }
});

function toast(html) {
    const t = $("toast");
    t.innerHTML = html;
    t.classList.add("show");
    clearTimeout(toast.timer);
    toast.timer = setTimeout(() => t.classList.remove("show"), 3200);
}

// ---- Mulai ----
isiSenarToko();
renderStats();
renderOrders();

if (ORDERS.some((o) => o.qris)) {
    kirim(QRIS_URL + "/bereskan", "POST")
        .then((r) => {
            if (r && r.berubah > 0) return muatUlang();
        })
        .catch(() => {});
}
