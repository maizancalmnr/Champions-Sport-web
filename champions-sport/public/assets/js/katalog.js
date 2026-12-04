// Data dari server (dikirim lewat @json di blade sebagai window.dbKatalog).
// Struktur tiap item: { id, nama, kat, desc, harga, stok, img }
const PRODUCTS = Array.isArray(window.dbKatalog) ? window.dbKatalog : [];
const DETAIL_URL = window.dbDetailUrl || "/detail-barang";

const PER_HALAMAN = 8;
const state = {
    cat: "semua",
    cari: "",
    urut: "terbaru",
    ready: false,
    tampil: PER_HALAMAN,
};

const rupiah = (n) => "Rp " + Number(n || 0).toLocaleString("id-ID");
const status = (s) => (s === 0 ? "habis" : s <= 3 ? "sedikit" : "tersedia");
const labelStatus = {
    tersedia: "Tersedia",
    sedikit: "Tinggal sedikit",
    habis: "Habis",
};

function escapeHtml(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
        return {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#39;",
        }[c];
    });
}

function filtered() {
    let list = PRODUCTS.filter((p) => {
        if (state.cat !== "semua" && p.kat !== state.cat) return false;
        if (state.ready && p.stok === 0) return false;
        if (
            state.cari &&
            !(p.nama + " " + p.kat + " " + (p.desc || ""))
                .toLowerCase()
                .includes(state.cari)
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

    const img = p.img
        ? '<img src="' +
          p.img +
          '" alt="' +
          escapeHtml(p.nama) +
          '" loading="lazy" />'
        : '<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.3);font-size:.8rem;">Tanpa foto</div>';

    return (
        '<a href="' +
        DETAIL_URL +
        "?id=" +
        p.id +
        '" class="product-card' +
        (st === "habis" ? " is-habis" : "") +
        '">' +
        '<div class="product-badge ' +
        (st === "tersedia" ? "" : st) +
        '">' +
        labelStatus[st] +
        "</div>" +
        '<div class="product-image">' +
        img +
        "</div>" +
        '<div class="product-category">' +
        escapeHtml(p.kat) +
        "</div>" +
        '<h3 class="product-title">' +
        escapeHtml(p.nama) +
        "</h3>" +
        '<p class="product-desc">' +
        escapeHtml(p.desc || "") +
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
    document.getElementById("hanyaReady").setAttribute("aria-pressed", "false");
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

// Kalau datang dari Beranda (/katalog?kategori=Raket), langsung terfilter.
// Hanya dipakai kalau nama kategorinya ada di tombol filter.
const kategoriAwal = new URLSearchParams(window.location.search).get(
    "kategori",
);
if (
    kategoriAwal &&
    Array.from(document.querySelectorAll("[data-cat]")).some(
        (b) => b.dataset.cat === kategoriAwal,
    )
) {
    state.cat = kategoriAwal;
    syncCat();
}

render();
