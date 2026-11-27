// Data dari Laravel (disuntik di resources/views/admin/stok.blade.php)
let SKUS = window.dbSkus || [];
let BILLS = window.dbBills || [];
let SUPPLIERS = new Set(window.dbSuppliers || []);
const KATEGORI = window.dbKategori || [];
const ROUTES = window.stokRoutes || {};

// ---- Util tanggal & angka ----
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
        year: "numeric",
    });
const rupiah = (n) => "Rp " + n.toLocaleString("id-ID");
const num = (v) => {
    const d = String(v).replace(/\D/g, "");
    return d === "" ? null : parseInt(d, 10);
};
const esc = (s) =>
    String(s).replace(
        /[&<>"]/g,
        (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c],
    );
const byId = (id) => SKUS.find((s) => s.id === id);

function toast(html) {
    const t = $("toast");
    t.innerHTML = html;
    t.classList.add("show");
    clearTimeout(toast.timer);
    toast.timer = setTimeout(() => t.classList.remove("show"), 3500);
}

function fail(boxId, msg, el) {
    const box = $(boxId);
    box.textContent = msg;
    box.classList.add("show");
    if (el) {
        el.setAttribute("aria-invalid", "true");
        el.focus();
    }
}
function clearErr(boxId, scope) {
    $(boxId).classList.remove("show");
    document
        .querySelectorAll(scope + " [aria-invalid]")
        .forEach((x) => x.removeAttribute("aria-invalid"));
}

// ---- Kirim ke server ----
async function kirim(url, method, body) {
    const meta = document.querySelector('meta[name="csrf-token"]');
    let res;
    try {
        res = await fetch(url, {
            method,
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": meta ? meta.content : "",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: body ? JSON.stringify(body) : undefined,
        });
    } catch (err) {
        throw new Error(
            "Gagal terhubung ke server. Cek koneksi lalu coba lagi.",
        );
    }
    let j = null;
    try {
        j = await res.json();
    } catch (err) {
        j = null;
    }
    if (res.status === 419)
        throw new Error(
            "Sesi sudah habis. Refresh halaman (Ctrl+F5) lalu coba lagi.",
        );
    if (!res.ok)
        throw new Error(
            (j && j.message) ||
                "Terjadi kesalahan di server (kode " + res.status + ").",
        );
    return j;
}

// Pakai data terbaru yang dibalas server
function terapkanData(j) {
    if (j.skus) SKUS = j.skus;
    if (j.bills) BILLS = j.bills;
    if (j.suppliers) SUPPLIERS = new Set(j.suppliers);
}

// ---- Tab ----
function showTab(name) {
    ["masuk", "opname", "impor"].forEach((t) => {
        $("tab-" + t).setAttribute("aria-selected", t === name);
        $("panel-" + t).hidden = t !== name;
    });
    history.replaceState(null, "", "#" + name);
    if (name === "opname") renderOpname();
}
document
    .querySelectorAll("[data-tab]")
    .forEach((b) => b.addEventListener("click", () => showTab(b.dataset.tab)));

// ================= STOK MASUK =================
const m = { rows: [{ id: null, qty: "" }], bayar: "lunas", busy: false };

function renderRows() {
    $("mRows").innerHTML = m.rows
        .map(
            (r, i) =>
                '<div class="sub-row"><select data-i="' +
                i +
                '" data-f="id" aria-label="Barang ' +
                (i + 1) +
                '"><option value="">Pilih barang</option>' +
                SKUS.map(
                    (s) =>
                        '<option value="' +
                        s.id +
                        '"' +
                        (r.id === s.id ? " selected" : "") +
                        ">" +
                        esc(s.nama) +
                        " (stok " +
                        s.stok +
                        ")</option>",
                ).join("") +
                "</select>" +
                '<input type="text" inputmode="numeric" data-i="' +
                i +
                '" data-f="qty" value="' +
                r.qty +
                '" placeholder="Jumlah" aria-label="Jumlah barang ' +
                (i + 1) +
                '" />' +
                (m.rows.length > 1
                    ? '<button type="button" class="rm-btn" data-rm="' +
                      i +
                      '" aria-label="Hapus baris ' +
                      (i + 1) +
                      '">×</button>'
                    : '<span style="width:36px"></span>') +
                "</div>",
        )
        .join("");
}

function renderSuppliers() {
    $("supplierList").innerHTML = Array.from(SUPPLIERS)
        .map((s) => '<option value="' + esc(s) + '"></option>')
        .join("");
}

function renderBills() {
    const list = BILLS.slice().sort((a, b) =>
        (a.jatuh || "").localeCompare(b.jatuh || ""),
    );
    $("billTotal").textContent = rupiah(list.reduce((t, b) => t + b.total, 0));
    if (!list.length) {
        $("bills").innerHTML =
            '<div class="empty">Tidak ada tagihan yang belum dibayar.</div>';
        return;
    }
    $("bills").innerHTML = list
        .map((b) => {
            let dueHTML = "";
            if (b.jatuh) {
                const d = daysUntil(b.jatuh);
                const cls = d < 0 ? "bad" : d <= 7 ? "warn" : "";
                const txt =
                    d < 0
                        ? "Terlambat " + Math.abs(d) + " hari"
                        : d === 0
                          ? "Jatuh tempo hari ini"
                          : d + " hari lagi";
                dueHTML =
                    '<div class="due ' +
                    cls +
                    '"><span class="dot"></span>' +
                    txt +
                    " · " +
                    fmtDate(b.jatuh) +
                    "</div>";
            }
            return (
                '<div class="bill"><div><div class="bill-name">' +
                esc(b.supplier) +
                "</div>" +
                dueHTML +
                "</div>" +
                '<div class="bill-amt">' +
                rupiah(b.total) +
                "</div>" +
                '<button class="paid-btn" data-paid="' +
                b.id +
                '" style="grid-column: 1 / -1">Tandai lunas</button></div>'
            );
        })
        .join("");
}

$("mRows").addEventListener("input", (e) => {
    const i = e.target.dataset.i;
    if (i === undefined) return;
    if (e.target.dataset.f === "id")
        m.rows[i].id = e.target.value ? +e.target.value : null;
    else {
        const d = e.target.value.replace(/\D/g, "");
        e.target.value = d;
        m.rows[i].qty = d;
    }
});
$("mRows").addEventListener("click", (e) => {
    const b = e.target.closest("[data-rm]");
    if (b) {
        m.rows.splice(+b.dataset.rm, 1);
        renderRows();
    }
});
$("addRow").addEventListener("click", () => {
    m.rows.push({ id: null, qty: "" });
    renderRows();
});
$("mTotal").addEventListener("input", (e) => {
    const n = num(e.target.value);
    e.target.value = n === null ? "" : n.toLocaleString("id-ID");
});

document.querySelectorAll("[data-bayar]").forEach((b) =>
    b.addEventListener("click", () => {
        m.bayar = b.dataset.bayar;
        document
            .querySelectorAll("[data-bayar]")
            .forEach((x) => x.setAttribute("aria-pressed", x === b));
        $("jatuhField").hidden = m.bayar !== "tempo";
        if (m.bayar === "tempo" && !$("mJatuh").value)
            $("mJatuh").value = addDays(14);
    }),
);

$("bills").addEventListener("click", async (e) => {
    const b = e.target.closest("[data-paid]");
    if (!b || b.disabled) return;
    b.disabled = true;
    try {
        const url = (ROUTES.lunas || "").replace(":id", b.dataset.paid);
        const j = await kirim(url, "PATCH");
        terapkanData(j);
        renderBills();
        toast(
            "<strong>Tagihan lunas</strong><br>" +
                esc(j.supplier) +
                " · " +
                rupiah(j.total),
        );
    } catch (err) {
        b.disabled = false;
        toast("<strong>Gagal</strong><br>" + esc(err.message));
    }
});

$("formMasuk").addEventListener("submit", async (e) => {
    e.preventDefault();
    if (m.busy) return;
    clearErr("errMasuk", "#formMasuk");

    const supplier = $("mSupplier").value.trim();
    const tgl = $("mTanggal").value;
    const total = num($("mTotal").value);
    if (!supplier)
        return fail("errMasuk", "Nama supplier belum diisi.", $("mSupplier"));
    if (!tgl)
        return fail(
            "errMasuk",
            "Tanggal barang masuk belum diisi.",
            $("mTanggal"),
        );

    const seen = new Set();
    let totalUnit = 0;
    const selects = $("mRows").querySelectorAll(".sub-row");
    for (let i = 0; i < m.rows.length; i++) {
        const r = m.rows[i],
            row = selects[i];
        if (!r.id)
            return fail(
                "errMasuk",
                "Pilih barang di baris " + (i + 1) + ".",
                row.querySelector("select"),
            );
        if (!(parseInt(r.qty, 10) > 0))
            return fail(
                "errMasuk",
                "Jumlah di baris " + (i + 1) + " harus lebih dari 0.",
                row.querySelector("input"),
            );
        if (seen.has(r.id))
            return fail(
                "errMasuk",
                "Barang yang sama dipilih dua kali. Gabungkan jumlahnya jadi satu baris.",
                row.querySelector("select"),
            );
        seen.add(r.id);
        totalUnit += parseInt(r.qty, 10);
    }
    if (!total || total <= 0)
        return fail(
            "errMasuk",
            "Total tagihan harus lebih dari Rp 0.",
            $("mTotal"),
        );

    let jatuh = null;
    if (m.bayar === "tempo") {
        jatuh = $("mJatuh").value;
        if (!jatuh)
            return fail("errMasuk", "Isi tanggal jatuh tempo.", $("mJatuh"));
        if (jatuh < tgl)
            return fail(
                "errMasuk",
                "Jatuh tempo tidak boleh sebelum tanggal barang masuk.",
                $("mJatuh"),
            );
    }

    const btn = $("saveMasuk");
    m.busy = true;
    btn.disabled = true;
    try {
        const j = await kirim(ROUTES.masuk, "POST", {
            supplier,
            tanggal: tgl,
            total,
            bayar: m.bayar,
            jatuh,
            catatan: $("mCatatan").value.trim(),
            rows: m.rows.map((r) => ({ id: r.id, qty: parseInt(r.qty, 10) })),
        });
        terapkanData(j);

        m.rows = [{ id: null, qty: "" }];
        $("formMasuk").reset();
        $("mTanggal").value = iso(new Date());
        m.bayar = "lunas";
        document
            .querySelectorAll("[data-bayar]")
            .forEach((x) =>
                x.setAttribute("aria-pressed", x.dataset.bayar === "lunas"),
            );
        $("jatuhField").hidden = true;

        renderRows();
        renderSuppliers();
        renderBills();
        toast(
            "<strong>Stok masuk tersimpan</strong><br>" +
                totalUnit +
                " unit dari " +
                esc(supplier) +
                (jatuh ? " · jatuh tempo " + fmtDate(jatuh) : ""),
        );
    } catch (err) {
        fail("errMasuk", err.message);
    } finally {
        m.busy = false;
        btn.disabled = false;
    }
});

// ================= OPNAME =================
const op = { cari: "", hitung: {}, busy: false };

function selisihHTML(s) {
    const v = op.hitung[s.id];
    if (v === undefined || v === "") return '<span class="diff zero">-</span>';
    const d = parseInt(v, 10) - s.stok;
    return d === 0
        ? '<span class="diff zero">Sama</span>'
        : '<span class="diff ' +
              (d > 0 ? "plus" : "minus") +
              '">' +
              (d > 0 ? "+" : "") +
              d +
              "</span>";
}

function renderOpname() {
    const list = SKUS.filter(
        (s) => !op.cari || s.nama.toLowerCase().includes(op.cari),
    );
    $("oRows").innerHTML = list.length
        ? list
              .map((s) => {
                  const st =
                      s.stok === 0 ? "habis" : s.stok <= s.min ? "menipis" : "";
                  const color =
                      st === "habis"
                          ? "var(--bad)"
                          : st === "menipis"
                            ? "var(--warn)"
                            : "var(--ok)";
                  return (
                      '<div class="o-row"><div><div class="o-name">' +
                      esc(s.nama) +
                      '</div><div class="o-sub"><span class="dot" style="color:' +
                      color +
                      '"></span>' +
                      esc(s.kat) +
                      "</div></div>" +
                      '<div class="o-sys">' +
                      s.stok +
                      "</div>" +
                      '<div class="o-in"><input type="text" inputmode="numeric" data-o="' +
                      s.id +
                      '" value="' +
                      (op.hitung[s.id] ?? "") +
                      '" placeholder="Hasil hitung" aria-label="Hasil hitung ' +
                      esc(s.nama) +
                      '" /></div>' +
                      '<div class="o-diff" data-d="' +
                      s.id +
                      '">' +
                      selisihHTML(s) +
                      "</div></div>"
                  );
              })
              .join("")
        : '<div class="empty">Barang tidak ditemukan.</div>';
    updateOpnameSummary();
}

function opnameChanges() {
    return SKUS.filter(
        (s) =>
            op.hitung[s.id] !== undefined &&
            op.hitung[s.id] !== "" &&
            parseInt(op.hitung[s.id], 10) !== s.stok,
    );
}

function updateOpnameSummary() {
    const diff = opnameChanges();
    const filled = Object.values(op.hitung).filter((v) => v !== "").length;
    const net = diff.reduce(
        (t, s) => t + (parseInt(op.hitung[s.id], 10) - s.stok),
        0,
    );
    $("oSummary").innerHTML = filled
        ? "<strong>" +
          filled +
          "</strong> barang dihitung, <strong>" +
          diff.length +
          "</strong> berbeda" +
          (diff.length
              ? " (total " + (net > 0 ? "+" : "") + net + " unit)"
              : "")
        : "Belum ada hasil hitung yang diisi.";
}

$("oRows").addEventListener("input", (e) => {
    const id = e.target.dataset.o;
    if (!id) return;
    const d = e.target.value.replace(/\D/g, "");
    e.target.value = d;
    op.hitung[id] = d;
    $("oRows").querySelector('[data-d="' + id + '"]').innerHTML = selisihHTML(
        byId(+id),
    );
    updateOpnameSummary();
});
$("oCari").addEventListener("input", (e) => {
    op.cari = e.target.value.trim().toLowerCase();
    renderOpname();
});

$("saveOpname").addEventListener("click", async () => {
    if (op.busy) return;
    clearErr("errOpname", "#panel-opname");
    const diff = opnameChanges();
    if (!Object.values(op.hitung).some((v) => v !== ""))
        return fail("errOpname", "Isi hasil hitung minimal satu barang.");
    if (!diff.length) {
        op.hitung = {};
        renderOpname();
        return toast(
            "<strong>Stok sudah sesuai</strong><br>Tidak ada yang perlu diubah.",
        );
    }
    if (!$("oAlasan").value)
        return fail(
            "errOpname",
            "Pilih alasan penyesuaian karena ada selisih.",
            $("oAlasan"),
        );

    const btn = $("saveOpname");
    op.busy = true;
    btn.disabled = true;
    try {
        const j = await kirim(ROUTES.opname, "POST", {
            alasan: $("oAlasan").value,
            items: diff.map((s) => ({
                id: s.id,
                hitung: parseInt(op.hitung[s.id], 10),
            })),
        });
        terapkanData(j);
        op.hitung = {};
        $("oAlasan").value = "";
        renderOpname();
        renderRows();
        toast(
            "<strong>Stok disesuaikan</strong><br>" +
                j.diubah +
                " barang diperbarui",
        );
    } catch (err) {
        fail("errOpname", err.message);
    } finally {
        op.busy = false;
        btn.disabled = false;
    }
});

// ================= IMPOR CSV =================
let importRows = [];
let importBusy = false;

function parseCSV(text) {
    text = text.replace(/^\uFEFF/, "");
    const first = text.split(/\r?\n/)[0] || "";
    const delim =
        (first.match(/;/g) || []).length > (first.match(/,/g) || []).length
            ? ";"
            : ",";
    const rows = [];
    let row = [],
        cur = "",
        q = false;
    for (let i = 0; i < text.length; i++) {
        const c = text[i];
        if (q) {
            if (c === '"') {
                if (text[i + 1] === '"') {
                    cur += '"';
                    i++;
                } else q = false;
            } else cur += c;
        } else if (c === '"') q = true;
        else if (c === delim) {
            row.push(cur);
            cur = "";
        } else if (c === "\n" || c === "\r") {
            if (c === "\r" && text[i + 1] === "\n") i++;
            row.push(cur);
            rows.push(row);
            row = [];
            cur = "";
        } else cur += c;
    }
    if (cur !== "" || row.length) {
        row.push(cur);
        rows.push(row);
    }
    return rows.filter((r) => r.some((x) => x.trim() !== ""));
}

function checkRows(raw) {
    const head = raw[0].map((h) => h.trim().toLowerCase().replace(/\s+/g, "_"));
    const col = (name) => head.indexOf(name);
    const need = ["nama", "harga", "stok"].filter((c) => col(c) === -1);
    if (need.length)
        return {
            error:
                "Kolom wajib tidak ditemukan: " +
                need.join(", ") +
                ". Cek baris pertama file.",
        };

    const existing = new Set(SKUS.map((s) => s.nama.toLowerCase()));
    const seen = new Set();
    const out = raw.slice(1).map((r, i) => {
        const get = (n) => (col(n) === -1 ? "" : (r[col(n)] || "").trim());
        const nama = get("nama"),
            varian = get("varian"),
            kat = get("kategori");
        const full = varian ? nama + " - " + varian : nama;
        const harga = num(get("harga")),
            stok = get("stok") === "" ? null : num(get("stok"));
        const minStr = get("batas_menipis"),
            min = minStr === "" ? 3 : num(minStr);
        const katOk = KATEGORI.find(
            (k) => k.toLowerCase() === kat.toLowerCase(),
        );
        let status = "ok",
            note = "Siap diimpor";
        if (!nama) {
            status = "bad";
            note = "Nama kosong";
        } else if (!katOk) {
            status = "bad";
            note =
                'Kategori "' +
                kat +
                '" tidak dikenal. Pilihan: ' +
                KATEGORI.join(", ");
        } else if (!harga || harga <= 0) {
            status = "bad";
            note = "Harga tidak valid";
        } else if (stok === null) {
            status = "bad";
            note = "Stok kosong atau bukan angka";
        } else if (min === null) {
            status = "bad";
            note = "Batas menipis bukan angka";
        } else if (seen.has(full.toLowerCase())) {
            status = "bad";
            note = "Dobel di dalam file";
        } else if (existing.has(full.toLowerCase())) {
            status = "skip";
            note = "Sudah ada, dilewati";
        }
        if (nama) seen.add(full.toLowerCase());
        return {
            baris: i + 2,
            nama,
            varian,
            full,
            kat: katOk || kat,
            harga,
            stok,
            min,
            status,
            note,
        };
    });
    return { rows: out };
}

function renderPreview() {
    const ok = importRows.filter((r) => r.status === "ok").length;
    const skip = importRows.filter((r) => r.status === "skip").length;
    const bad = importRows.filter((r) => r.status === "bad").length;
    $("previewWrap").hidden = false;
    $("previewSummary").innerHTML =
        "<strong>" +
        ok +
        "</strong> siap diimpor, " +
        skip +
        " dilewati, " +
        bad +
        " bermasalah";
    $("importBtn").disabled = ok === 0;
    $("importBtn").textContent = ok
        ? "Impor " + ok + " barang"
        : "Tidak ada yang bisa diimpor";
    $("previewBody").innerHTML =
        importRows
            .slice(0, 100)
            .map(
                (r) =>
                    "<tr><td>" +
                    r.baris +
                    "</td><td>" +
                    esc(r.full || "-") +
                    "</td><td>" +
                    esc(r.kat || "-") +
                    "</td><td>" +
                    (r.harga ? rupiah(r.harga) : "-") +
                    "</td><td>" +
                    (r.stok ?? "-") +
                    "</td>" +
                    '<td class="st-' +
                    r.status +
                    '">' +
                    esc(r.note) +
                    "</td></tr>",
            )
            .join("") +
        (importRows.length > 100
            ? '<tr><td colspan="6" class="st-skip">Menampilkan 100 baris pertama dari ' +
              importRows.length +
              ".</td></tr>"
            : "");
}

$("csvFile").addEventListener("change", (e) => {
    const f = e.target.files[0];
    clearErr("errImpor", "#panel-impor");
    $("previewWrap").hidden = true;
    if (!f) return;
    $("fileName").textContent = f.name;
    if (f.size > 2 * 1024 * 1024)
        return fail("errImpor", "File terlalu besar. Maksimal 2 MB.");
    const reader = new FileReader();
    reader.onload = () => {
        const raw = parseCSV(String(reader.result));
        if (raw.length < 2)
            return fail(
                "errImpor",
                "File kosong atau hanya berisi judul kolom.",
            );
        const res = checkRows(raw);
        if (res.error) return fail("errImpor", res.error);
        importRows = res.rows;
        renderPreview();
    };
    reader.onerror = () =>
        fail(
            "errImpor",
            "File tidak bisa dibaca. Coba simpan ulang sebagai CSV.",
        );
    reader.readAsText(f);
});

$("importBtn").addEventListener("click", async () => {
    if (importBusy) return;
    const ok = importRows.filter((r) => r.status === "ok");
    if (!ok.length) return;
    clearErr("errImpor", "#panel-impor");

    const btn = $("importBtn");
    importBusy = true;
    btn.disabled = true;
    try {
        const j = await kirim(ROUTES.impor, "POST", {
            rows: ok.map((r) => ({
                nama: r.nama,
                varian: r.varian,
                kategori: r.kat,
                harga: r.harga,
                stok: r.stok,
                min: r.min,
            })),
        });
        terapkanData(j);

        importRows = [];
        $("previewWrap").hidden = true;
        $("csvFile").value = "";
        $("fileName").textContent = "Belum ada file dipilih.";
        renderRows();
        renderOpname();
        toast(
            "<strong>Impor selesai</strong><br>" +
                j.ditambah +
                " barang ditambahkan" +
                (j.dilewati ? ", " + j.dilewati + " dilewati" : ""),
        );
    } catch (err) {
        fail("errImpor", err.message);
        btn.disabled = false;
    } finally {
        importBusy = false;
    }
});

$("tplBtn").addEventListener("click", () => {
    const csv =
        "nama,varian,kategori,harga,stok,batas_menipis\nAero Pro 88,G4,Raket,1850000,5,3\nSenar Power 66,,Senar & grip,85000,30,5\n";
    const a = document.createElement("a");
    a.href = URL.createObjectURL(new Blob([csv], { type: "text/csv" }));
    a.download = "contoh-impor-stok.csv";
    a.click();
    URL.revokeObjectURL(a.href);
});

// ---- Mulai ----
$("mTanggal").value = iso(new Date());
renderRows();
renderSuppliers();
renderBills();
const h = location.hash.replace("#", "");
showTab(["masuk", "opname", "impor"].includes(h) ? h : "masuk");
