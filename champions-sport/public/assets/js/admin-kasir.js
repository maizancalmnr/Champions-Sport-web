// Data sudah diratakan oleh KasirController:
// { id (id varian), nama, kat, harga, stok } — stok null = jasa (tanpa stok)
let PRODUCTS = window.dbProducts || [];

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
const jumlahItem = () => Object.values(state.cart).reduce((t, q) => t + q, 0);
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
    b.dataset.act === "tambah" ? tambah(+b.dataset.id) : kurang(+b.dataset.id);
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
        // Isian HP dan catatan hanya relevan untuk bayar nanti
        $("piutangFields").hidden = state.bayar !== "nanti";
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

    // Nomor HP boleh kosong, tapi kalau diisi harus 8-15 digit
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

    // Siapkan data untuk dikirim ke Controller
    const cartData = Object.entries(state.cart).map(([id, qty]) => ({
        id: parseInt(id),
        qty: qty,
    }));

    const payload = {
        cart: cartData,
        total_akhir: totalAkhir(),
        cara_bayar: state.bayar,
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
    btnSubmit.textContent = "Menyimpan...";
    btnSubmit.disabled = true;

    try {
        const meta = document.querySelector('meta[name="csrf-token"]');

        let response;
        try {
            response = await fetch(window.location.href, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": meta ? meta.getAttribute("content") : "",
                },
                body: JSON.stringify(payload),
            });
        } catch (netErr) {
            // Benar-benar tidak bisa menghubungi server
            return tampilkanError(
                "Gagal terhubung ke server. Periksa koneksi lalu coba lagi.",
            );
        }

        // Sesi habis atau token kedaluwarsa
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
            const total = totalAkhir();
            const cara =
                state.bayar === "langsung"
                    ? "Lunas"
                    : "Belum dibayar, atas nama " + nama.value.trim();

            state.cart = {};
            resetManual();
            nama.value = "";
            hp.value = "";
            catatan.value = "";

            // Reload halaman agar stok terbaru dari database langsung ter-render
            showToast(
                "<strong>Transaksi tersimpan</strong><br>" +
                    rupiah(total) +
                    " · " +
                    cara,
            );
            setTimeout(() => window.location.reload(), 1500);
        } else {
            // Pesan validasi Laravel (422) ada di result.errors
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
