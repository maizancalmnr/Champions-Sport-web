// Data sudah diratakan oleh KasirController:
// { id (id varian), nama, kat, jenis, harga, stok } — stok null = jasa (tanpa stok)
let PRODUCTS = window.dbProducts || [];

const state = {
    cat: "semua",
    cari: "",
    bayar: "langsung",
    metode: "tunai",
    cart: {},
    totalManual: null,
    qris: null, // { id, total, expires, timerId, pollId } selama jendela QRIS terbuka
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
const jumlahItem = () => Object.values(state.cart).reduce((t, q) => t + q, 0);
const totalAkhir = () =>
    state.totalManual !== null ? state.totalManual : subtotal();

// Kirim request JSON dengan token CSRF
const csrfToken = () => {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute("content") : "";
};
const kirim = (url, method, body) =>
    fetch(url, {
        method: method,
        headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            "X-CSRF-TOKEN": csrfToken(),
        },
        body: body ? JSON.stringify(body) : undefined,
    });
const urlQris = (templat, id) => templat.replace("__ID__", id);

function renderItems() {
    const list = PRODUCTS.filter((p) => {
        // Filter "Jasa" dicocokkan lewat jenis produk, bukan lewat kategori
        if (state.cat === "Jasa") {
            if (p.jenis !== "jasa") return false;
        } else if (state.cat !== "semua" && p.kat !== state.cat) {
            return false;
        }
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

// ---------------------------------------------------------------
// QRIS: jendela QR, hitung mundur, dan polling status
// ---------------------------------------------------------------
function hentikanQris() {
    if (!state.qris) return;
    clearInterval(state.qris.timerId);
    clearInterval(state.qris.pollId);
}

function tampilkanSisaWaktu() {
    if (!state.qris) return;
    const sisa = Math.max(0, state.qris.expires - Date.now());
    if (sisa === 0) {
        $("qrisTimer").textContent = "Waktu habis, menunggu konfirmasi…";
        return;
    }
    const m = Math.floor(sisa / 60000);
    const d = Math.floor((sisa % 60000) / 1000);
    $("qrisTimer").textContent =
        "Berlaku " + m + ":" + String(d).padStart(2, "0");
}

function bukaQris(q) {
    state.qris = {
        id: q.sale_id,
        total: q.total,
        expires: new Date(q.expires_at).getTime(),
        timerId: null,
        pollId: null,
    };

    $("qrisTotal").textContent = rupiah(q.total);
    $("qrisImg").src = q.qr_url;
    $("qrisImgWrap").hidden = false;
    $("qrisStatus").textContent = "Menunggu pembayaran…";
    $("qrisStatus").classList.remove("ok");
    $("qrisErr").classList.remove("show");
    $("qrisBatal").hidden = false;
    $("qrisBatal").disabled = false;
    $("qrisOverlay").hidden = false;
    $("qrisBatal").focus();

    tampilkanSisaWaktu();
    state.qris.timerId = setInterval(tampilkanSisaWaktu, 1000);
    state.qris.pollId = setInterval(cekStatusQris, 3000);
}

function tutupQris(pesan) {
    hentikanQris();
    state.qris = null;
    $("qrisOverlay").hidden = true;
    $("qrisImg").removeAttribute("src");
    if (pesan) showToast(pesan, false);
}

function pembayaranDiterima() {
    const total = state.qris ? state.qris.total : totalAkhir();
    hentikanQris();
    $("qrisImgWrap").hidden = true;
    $("qrisBatal").hidden = true;
    $("qrisTimer").textContent = "";
    $("qrisStatus").textContent = "Pembayaran diterima";
    $("qrisStatus").classList.add("ok");

    state.cart = {};
    resetManual();
    $("nama").value = "";
    state.qris = null;

    showToast(
        "<strong>Transaksi tersimpan</strong><br>" +
            rupiah(total) +
            " · Lunas · QRIS",
    );
    setTimeout(() => window.location.reload(), 1800);
}

async function cekStatusQris() {
    if (!state.qris) return;
    const id = state.qris.id;
    try {
        const res = await fetch(urlQris(window.dbKasir.statusUrl, id), {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
        });
        if (!res.ok) return;
        const data = await res.json();
        if (!state.qris || state.qris.id !== id) return;

        if (data.status === "paid") {
            pembayaranDiterima();
        } else if (data.status === "expired") {
            tutupQris(
                "Waktu pembayaran QRIS habis. Transaksi dibatalkan dan stok dikembalikan.",
            );
        } else if (data.status === "cancelled") {
            tutupQris("Transaksi QRIS dibatalkan dan stok dikembalikan.");
        }
    } catch (e) {
        // Gangguan jaringan sesaat: abaikan
    }
}

$("qrisBatal").addEventListener("click", async () => {
    if (!state.qris) return;
    const btn = $("qrisBatal");
    const errBox = $("qrisErr");
    errBox.classList.remove("show");
    btn.disabled = true;

    try {
        const res = await kirim(
            urlQris(window.dbKasir.batalUrl, state.qris.id),
            "POST",
        );
        const data = await res.json().catch(() => null);

        if (res.ok && data && data.success) {
            if (data.status === "paid") return;
            tutupQris("Transaksi QRIS dibatalkan dan stok dikembalikan.");
        } else {
            errBox.textContent =
                (data && data.message) || "Gagal membatalkan. Coba lagi.";
            errBox.classList.add("show");
            btn.disabled = false;
        }
    } catch (e) {
        errBox.textContent = "Gagal terhubung ke server. Coba lagi.";
        errBox.classList.add("show");
        btn.disabled = false;
    }
});

// Cegah tab ditutup tanpa sengaja saat menunggu pembayaran
window.addEventListener("beforeunload", (e) => {
    if (state.qris) {
        e.preventDefault();
        e.returnValue = "";
    }
});

// Events
$("items").addEventListener("click", (e) => {
    const b = e.target.closest(".item");
    if (b && !b.disabled) tambah(+b.dataset.id);
});

$("cartBody").addEventListener("click", (e) => {
    const b = e.target.closest("[data-act]");
    if (!b) return;
    b.dataset.act === "tambah" ? tambah(+b.dataset.id) : kurang(+b.dataset.id);
});

// Filter kategori: satu dropdown pil (menggantikan baris pil lama)
const filterKategori = $("filterKategori");
if (filterKategori) {
    filterKategori.addEventListener("change", () => {
        state.cat = filterKategori.value;
        renderItems();
    });
}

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
        $("piutangFields").hidden = state.bayar !== "nanti";
        $("metodeField").hidden = state.bayar !== "langsung";
    }),
);

document.querySelectorAll("[data-metode]").forEach((b) =>
    b.addEventListener("click", () => {
        state.metode = b.dataset.metode;
        document
            .querySelectorAll("[data-metode]")
            .forEach((x) => x.setAttribute("aria-pressed", x === b));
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

// PROSES SIMPAN TRANSAKSI KE DATABASE LARAVEL
$("payForm").addEventListener("submit", async (e) => {
    e.preventDefault();
    const err = $("err"),
        nama = $("nama"),
        hp = $("hp"),
        catatan = $("catatan");
    nama.removeAttribute("aria-invalid");
    hp.removeAttribute("aria-invalid");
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

    const hpDigits = hp.value.replace(/\D/g, "");
    if (
        state.bayar === "nanti" &&
        hpDigits !== "" &&
        (hpDigits.length < 8 || hpDigits.length > 15)
    ) {
        err.textContent =
            "Nomor HP tidak valid. Isi 8-15 angka, atau kosongkan.";
        err.classList.add("show");
        hp.setAttribute("aria-invalid", "true");
        return hp.focus();
    }

    const cartData = Object.entries(state.cart).map(([id, qty]) => ({
        id: parseInt(id),
        qty: qty,
    }));

    const payload = {
        cart: cartData,
        total_akhir: totalAkhir(),
        cara_bayar: state.bayar,
        metode_bayar: state.bayar === "langsung" ? state.metode : null,
        nama: nama.value.trim(),
        hp: state.bayar === "nanti" ? hpDigits : "",
        catatan: state.bayar === "nanti" ? catatan.value.trim() : "",
    };

    const tampilkanError = (pesan) => {
        err.textContent = pesan;
        err.classList.add("show");
    };

    const btnSubmit = $("payForm").querySelector('button[type="submit"]');
    const originalBtnText = btnSubmit.textContent;
    btnSubmit.textContent =
        payload.metode_bayar === "qris" ? "Membuat QR…" : "Menyimpan...";
    btnSubmit.disabled = true;

    try {
        let response;
        try {
            response = await fetch(window.location.href, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": csrfToken(),
                },
                body: JSON.stringify(payload),
            });
        } catch (netErr) {
            return tampilkanError(
                "Gagal terhubung ke server. Periksa koneksi lalu coba lagi.",
            );
        }

        if (response.status === 419 || response.status === 401) {
            return tampilkanError(
                "Sesi sudah habis. Refresh halaman (Ctrl+F5) lalu ulangi transaksinya.",
            );
        }

        let result = null;
        try {
            result = await response.json();
        } catch (parseErr) {
            return tampilkanError(
                "Respons server tidak terbaca (kode " +
                    response.status +
                    "). Cek storage/logs/laravel.log.",
            );
        }

        if (response.ok && result.success) {
            if (result.qris) {
                bukaQris(result.qris);
                return;
            }

            const total = totalAkhir();
            const cara =
                state.bayar === "langsung"
                    ? "Lunas · Tunai"
                    : "Belum dibayar, atas nama " + nama.value.trim();

            state.cart = {};
            resetManual();
            nama.value = "";
            hp.value = "";
            catatan.value = "";

            showToast(
                "<strong>Transaksi tersimpan</strong><br>" +
                    rupiah(total) +
                    " · " +
                    cara,
            );
            setTimeout(() => window.location.reload(), 1500);
        } else {
            const detail =
                result && result.errors
                    ? Object.values(result.errors).flat()[0]
                    : null;
            tampilkanError(
                detail || result.message || "Terjadi kesalahan sistem.",
            );
        }
    } finally {
        btnSubmit.textContent = originalBtnText;
        btnSubmit.disabled = false;
    }
});

renderItems();
renderCart();

// Saat Kasir dibuka: rapikan QRIS yang menggantung.
if (window.dbKasir) {
    kirim(window.dbKasir.bereskanUrl, "POST")
        .then((r) => (r.ok ? r.json() : null))
        .then((d) => {
            if (!d) return;
            if (d.berubah > 0) return window.location.reload();
            if (d.lanjut) bukaQris(d.lanjut);
        })
        .catch(() => {});
}
