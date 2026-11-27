// Data dari PiutangController (hanya piutang yang belum lunas):
// { id, nama, hp, tanggal (ISO), items: [{nama, qty, total}], total, catatan }
const CFG = window.dbPiutang || {};
let DEBTS = CFG.debts || [];

const state = { cari: "", age: "semua" };
const $ = (id) => document.getElementById(id);
const rupiah = (n) => "Rp " + n.toLocaleString("id-ID");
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

// Tandai lunas -> simpan ke database
$("list").addEventListener("click", async (e) => {
    const b = e.target.closest("[data-act='paid']");
    if (!b || b.disabled) return;
    const id = +b.dataset.id;
    const d = DEBTS.find((x) => x.id === id);
    if (!d) return;

    if (
        !confirm(
            "Tandai piutang " +
                d.nama +
                " (" +
                rupiah(d.total) +
                ") sudah lunas?",
        )
    )
        return;

    const teksAsli = b.textContent;
    b.disabled = true;
    b.textContent = "Menyimpan...";

    const pulihkanTombol = () => {
        b.disabled = false;
        b.textContent = teksAsli;
    };

    const meta = document.querySelector('meta[name="csrf-token"]');
    const url = (CFG.lunasUrl || "").replace("__ID__", id);

    let response;
    try {
        response = await fetch(url, {
            method: "PATCH",
            headers: {
                Accept: "application/json",
                "X-CSRF-TOKEN": meta ? meta.getAttribute("content") : "",
            },
        });
    } catch (netErr) {
        pulihkanTombol();
        return toastError(
            "Gagal terhubung ke server. Periksa koneksi lalu coba lagi.",
        );
    }

    if (response.status === 419 || response.status === 401) {
        pulihkanTombol();
        return toastError(
            "Sesi sudah habis. Refresh halaman (Ctrl+F5) lalu ulangi.",
        );
    }

    let result = null;
    try {
        result = await response.json();
    } catch (parseErr) {
        pulihkanTombol();
        return toastError(
            "Respons server tidak terbaca (kode " +
                response.status +
                "). Cek storage/logs/laravel.log.",
        );
    }

    if (response.ok && result.success) {
        DEBTS = DEBTS.filter((x) => x.id !== id);
        render();
        toast(
            "<strong>Piutang lunas</strong><br>" +
                esc(d.nama) +
                " · " +
                rupiah(d.total),
        );
        return;
    }

    // Sudah lunas dari tab lain: buang kartunya dari daftar
    if (result && result.sudah_lunas) {
        DEBTS = DEBTS.filter((x) => x.id !== id);
        render();
        return toast("<strong>Sudah lunas</strong><br>" + esc(d.nama));
    }

    pulihkanTombol();
    toastError(result.message || "Terjadi kesalahan sistem.");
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

render();
