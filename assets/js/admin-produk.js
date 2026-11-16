// Data contoh. Nanti diganti data dari database Laravel.
// jenis: barang | paket | jasa. Barang tanpa variasi memakai satu varian bernama "Standar".
const KATEGORI = [
  "Raket",
  "Senar & grip",
  "Sepatu",
  "Pakaian",
  "Tas & aksesori",
  "Jasa",
];

let PRODUCTS = [
  {
    id: 1,
    jenis: "jasa",
    nama: "Pasang senar",
    kat: "Jasa",
    harga: 30000,
    min: 0,
    tampil: false,
    desc: "",
    varian: [],
  },
  {
    id: 2,
    jenis: "jasa",
    nama: "Ganti grip",
    kat: "Jasa",
    harga: 10000,
    min: 0,
    tampil: false,
    desc: "",
    varian: [],
  },
  {
    id: 3,
    jenis: "barang",
    nama: "Aero Pro 88",
    kat: "Raket",
    harga: 1850000,
    min: 3,
    tampil: true,
    desc: "Ringan, kontrol di depan net.",
    varian: [
      { nama: "G4", stok: 5 },
      { nama: "G5", stok: 2 },
    ],
  },
  {
    id: 4,
    jenis: "barang",
    nama: "Smash Lite 70",
    kat: "Raket",
    harga: 1350000,
    min: 3,
    tampil: true,
    desc: "",
    varian: [{ nama: "G4", stok: 4 }],
  },
  {
    id: 5,
    jenis: "barang",
    nama: "Senar Power 66",
    kat: "Senar & grip",
    harga: 85000,
    min: 5,
    tampil: true,
    desc: "",
    varian: [{ nama: "Standar", stok: 30 }],
  },
  {
    id: 6,
    jenis: "barang",
    nama: "Court Flow 01",
    kat: "Sepatu",
    harga: 890000,
    min: 2,
    tampil: true,
    desc: "",
    varian: [
      { nama: "41", stok: 0 },
      { nama: "42", stok: 0 },
    ],
  },
  {
    id: 7,
    jenis: "barang",
    nama: "Court Max 02",
    kat: "Sepatu",
    harga: 1050000,
    min: 2,
    tampil: true,
    desc: "",
    varian: [
      { nama: "41", stok: 2 },
      { nama: "42", stok: 1 },
    ],
  },
  {
    id: 8,
    jenis: "barang",
    nama: "Motion Essential Tee",
    kat: "Pakaian",
    harga: 185000,
    min: 4,
    tampil: true,
    desc: "",
    varian: [
      { nama: "M", stok: 5 },
      { nama: "L", stok: 7 },
    ],
  },
  {
    id: 9,
    jenis: "barang",
    nama: "Tas Raket Tour",
    kat: "Tas & aksesori",
    harga: 450000,
    min: 2,
    tampil: true,
    desc: "",
    varian: [{ nama: "Standar", stok: 5 }],
  },
  {
    id: 10,
    jenis: "paket",
    nama: "Paket Raket + Tas Starter",
    kat: "Raket",
    harga: 650000,
    min: 2,
    tampil: true,
    desc: "Raket dan tas dalam satu paket.",
    varian: [],
    komp: [
      { id: 4, qty: 1 },
      { id: 9, qty: 1 },
    ],
  },
];

const state = {
  cat: "semua",
  cari: "",
  stok: "semua",
  editId: null,
  jenis: "barang",
  draftVar: [],
  draftKomp: [],
};
const $ = (id) => document.getElementById(id);
const rupiah = (n) => "Rp " + n.toLocaleString("id-ID");
const byId = (id) => PRODUCTS.find((p) => p.id === id);
const esc = (s) =>
  String(s).replace(
    /[&<>"]/g,
    (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c],
  );
const num = (v) => {
  const d = String(v).replace(/\D/g, "");
  return d === "" ? null : parseInt(d, 10);
};

function stokOf(p) {
  if (p.jenis === "jasa") return null;
  if (p.jenis === "barang")
    return p.varian.reduce((t, v) => t + v.stok, 0);
  if (!p.komp || !p.komp.length) return 0;
  return Math.min(
    ...p.komp.map((k) => {
      const c = byId(k.id);
      return c ? Math.floor(stokOf(c) / k.qty) : 0;
    }),
  );
}

function statusOf(p) {
  const s = stokOf(p);
  if (s === null) return "jasa";
  if (s === 0) return "habis";
  return s <= p.min ? "menipis" : "tersedia";
}

const statusLabel = {
  jasa: "Tanpa stok",
  habis: "Habis",
  menipis: "Menipis",
  tersedia: "Tersedia",
};
const jenisLabel = { barang: "", paket: "Paket", jasa: "Jasa" };

function renderFilters() {
  const dipakai = ["semua"].concat(KATEGORI);
  $("kategori").innerHTML = dipakai
    .map(
      (k) =>
        '<button class="filter-btn" aria-pressed="' +
        (state.cat === k) +
        '" data-cat="' +
        esc(k) +
        '">' +
        (k === "semua" ? "Semua kategori" : esc(k)) +
        "</button>",
    )
    .join("");
  $("fKat").innerHTML = KATEGORI.map(
    (k) => "<option>" + esc(k) + "</option>",
  ).join("");
}

function renderList() {
  const menipis = PRODUCTS.filter(
    (p) => statusOf(p) === "menipis",
  ).length;
  const habis = PRODUCTS.filter((p) => statusOf(p) === "habis").length;
  $("fMenipis").textContent = "Stok menipis (" + menipis + ")";
  $("fHabis").textContent = "Habis (" + habis + ")";

  const list = PRODUCTS.filter((p) => {
    if (state.cat !== "semua" && p.kat !== state.cat) return false;
    if (state.stok !== "semua" && statusOf(p) !== state.stok)
      return false;
    return (
      !state.cari ||
      (p.nama + " " + p.kat).toLowerCase().includes(state.cari)
    );
  });

  $("jumlah").textContent = list.length + " produk";

  if (!list.length) {
    $("rows").innerHTML =
      '<div class="empty">Produk tidak ditemukan. Ubah pencarian atau filter, atau tambah produk baru.</div>';
    return;
  }

  $("rows").innerHTML = list
    .map((p) => {
      const st = statusOf(p),
        s = stokOf(p);
      let sub = "";
      if (p.jenis === "barang" && p.varian.length > 1)
        sub = p.varian.length + " variasi";
      else if (p.jenis === "paket")
        sub = (p.komp || []).length + " barang dalam paket";
      if (!p.tampil)
        sub += (sub ? " · " : "") + "Tidak tampil di katalog";
      return (
        '<article class="row' +
        (p.tampil ? "" : " nonaktif") +
        '">' +
        '<div class="c-nama"><div class="name">' +
        esc(p.nama) +
        (jenisLabel[p.jenis]
          ? '<span class="tag">' + jenisLabel[p.jenis] + "</span>"
          : "") +
        "</div>" +
        (sub ? '<div class="sub">' + sub + "</div>" : "") +
        "</div>" +
        '<div class="cell c-kat">' +
        esc(p.kat) +
        "</div>" +
        '<div class="cell c-harga">' +
        rupiah(p.harga) +
        "</div>" +
        '<div class="cell c-stok stok"><span class="dot ' +
        (st === "tersedia" ? "" : st) +
        '"></span>' +
        (s === null ? "Tanpa stok" : s + " · " + statusLabel[st]) +
        "</div>" +
        '<div class="c-aksi"><button class="edit-btn" data-id="' +
        p.id +
        '" aria-label="Ubah ' +
        esc(p.nama) +
        '">Ubah</button></div>' +
        "</article>"
      );
    })
    .join("");
}

// ---- Form ----
function setJenis(j) {
  state.jenis = j;
  document
    .querySelectorAll("[data-jenis]")
    .forEach((b) =>
      b.setAttribute("aria-pressed", b.dataset.jenis === j),
    );
  $("secBarang").hidden = j !== "barang";
  $("secPaket").hidden = j !== "paket";
  $("fotoField").hidden = j === "jasa";
  $("jenisHint").textContent = {
    barang: "Barang fisik dengan stok sendiri.",
    paket:
      "Gabungan beberapa barang. Menjual paket otomatis mengurangi stok barang di dalamnya.",
    jasa: "Layanan seperti pasang senar. Tidak punya stok.",
  }[j];
  if (j === "paket") renderKomp();
}

function renderVarian() {
  $("varianRows").innerHTML = state.draftVar
    .map(
      (v, i) =>
        '<div class="sub-row"><input type="text" data-vi="' +
        i +
        '" data-f="nama" value="' +
        esc(v.nama) +
        '" placeholder="Contoh: G4 atau Hitam" aria-label="Nama variasi ' +
        (i + 1) +
        '"' +
        (v.baru ? "" : " disabled") +
        " />" +
        '<input type="text" inputmode="numeric" data-vi="' +
        i +
        '" data-f="stok" value="' +
        (v.baru ? v.stok || "" : v.stok) +
        '" placeholder="Stok awal" aria-label="Stok variasi ' +
        (i + 1) +
        '"' +
        (v.baru ? "" : " disabled") +
        " />" +
        (v.baru
          ? '<button type="button" class="rm-btn" data-rmv="' +
            i +
            '" aria-label="Hapus variasi ' +
            (i + 1) +
            '">×</button>'
          : '<span class="rm-spacer"></span>') +
        "</div>",
    )
    .join("");
}

function renderKomp() {
  const opsi = PRODUCTS.filter(
    (p) => p.jenis === "barang" && p.id !== state.editId,
  );
  $("kompRows").innerHTML = state.draftKomp
    .map(
      (k, i) =>
        '<div class="sub-row"><select data-ki="' +
        i +
        '" data-f="id" aria-label="Barang ' +
        (i + 1) +
        '"><option value="">Pilih barang</option>' +
        opsi
          .map(
            (p) =>
              '<option value="' +
              p.id +
              '"' +
              (k.id === p.id ? " selected" : "") +
              ">" +
              esc(p.nama) +
              "</option>",
          )
          .join("") +
        "</select>" +
        '<input type="text" inputmode="numeric" data-ki="' +
        i +
        '" data-f="qty" value="' +
        k.qty +
        '" aria-label="Jumlah barang ' +
        (i + 1) +
        '" />' +
        '<button type="button" class="rm-btn" data-rmk="' +
        i +
        '" aria-label="Hapus barang ' +
        (i + 1) +
        '">×</button></div>',
    )
    .join("");
  updateCalc();
}

function updateCalc() {
  const valid = state.draftKomp.filter((k) => k.id && k.qty > 0);
  if (!valid.length) {
    $("paketCalc").textContent = "Pilih barang untuk melihat stok paket.";
    return;
  }
  const s = Math.min(
    ...valid.map((k) => Math.floor(stokOf(byId(k.id)) / k.qty)),
  );
  $("paketCalc").innerHTML =
    "Stok paket dihitung otomatis: <strong>" +
    s +
    "</strong> paket bisa dijual saat ini.";
}

function openForm(id) {
  state.editId = id || null;
  const p = id ? byId(id) : null;
  $("err").classList.remove("show");
  document
    .querySelectorAll("#form [aria-invalid]")
    .forEach((x) => x.removeAttribute("aria-invalid"));
  $("dlgTitle").textContent = p ? "Ubah produk" : "Tambah produk";
  $("jenisSeg").classList.toggle("locked", !!p);

  $("fNama").value = p ? p.nama : "";
  $("fKat").value = p ? p.kat : KATEGORI[0];
  $("fHarga").value = p ? p.harga.toLocaleString("id-ID") : "";
  $("fMin").value = p ? p.min : 3;
  $("fDesc").value = p ? p.desc : "";
  $("fTampil").checked = p ? p.tampil : true;
  $("fFoto").value = "";

  state.draftVar = [];
  state.draftKomp = [];
  const punya =
    !!p &&
    p.jenis === "barang" &&
    !(p.varian.length === 1 && p.varian[0].nama === "Standar");
  $("fPunyaVarian").checked = punya;
  $("fPunyaVarian").disabled = !!p && p.jenis === "barang" && punya;

  if (p && p.jenis === "barang") {
    if (punya)
      state.draftVar = p.varian.map((v) => ({
        nama: v.nama,
        stok: v.stok,
        baru: false,
      }));
    $("fStok").value = p.varian.reduce((t, v) => t + v.stok, 0);
    $("fStok").disabled = true;
    $("fStokLabel").textContent = "Stok saat ini";
    $("stokHint").textContent =
      "Ubah stok lewat Stok masuk atau Stok opname.";
  } else {
    $("fStok").value = "";
    $("fStok").disabled = false;
    $("fStokLabel").textContent = "Stok awal";
    $("stokHint").textContent = "";
  }
  if (!punya && !p) state.draftVar = [{ nama: "", stok: 0, baru: true }];
  if (p && p.jenis === "paket")
    state.draftKomp = p.komp.map((k) => ({ ...k }));
  if (!p) state.draftKomp = [{ id: null, qty: 1 }];

  syncVarianBox();
  setJenis(p ? p.jenis : "barang");
  $("dlg").showModal();
  $("fNama").focus();
}

function syncVarianBox() {
  const on = $("fPunyaVarian").checked;
  $("boxVarian").hidden = !on;
  $("boxStokTunggal").hidden = on;
  if (on) {
    if (!state.draftVar.length)
      state.draftVar = [{ nama: "", stok: 0, baru: true }];
    renderVarian();
  }
}

function fail(msg, el) {
  $("err").textContent = msg;
  $("err").classList.add("show");
  if (el) {
    el.setAttribute("aria-invalid", "true");
    el.focus();
  }
  $("dlg").scrollTo({ top: 0, behavior: "smooth" });
}

function toast(html) {
  const t = $("toast");
  t.innerHTML = html;
  t.classList.add("show");
  clearTimeout(toast.timer);
  toast.timer = setTimeout(() => t.classList.remove("show"), 3500);
}

function save(e) {
  e.preventDefault();
  $("err").classList.remove("show");
  document
    .querySelectorAll("#form [aria-invalid]")
    .forEach((x) => x.removeAttribute("aria-invalid"));

  const jenis = state.jenis;
  const nama = $("fNama").value.trim();
  const harga = num($("fHarga").value);
  if (!nama) return fail("Nama produk belum diisi.", $("fNama"));
  if (!harga || harga <= 0)
    return fail("Harga label harus lebih dari Rp 0.", $("fHarga"));

  const edit = state.editId ? byId(state.editId) : null;
  const obj = {
    id: edit ? edit.id : Math.max(0, ...PRODUCTS.map((p) => p.id)) + 1,
    jenis,
    nama,
    kat: $("fKat").value,
    harga,
    min: 0,
    tampil: $("fTampil").checked,
    desc: $("fDesc").value.trim(),
    varian: [],
  };

  if (jenis === "barang") {
    const min = num($("fMin").value);
    if (min === null)
      return fail("Isi batas stok menipis, misalnya 3.", $("fMin"));
    obj.min = min;

    if ($("fPunyaVarian").checked) {
      const rows = Array.from(
        document.querySelectorAll("#varianRows .sub-row"),
      );
      const namaSet = new Set();
      for (let i = 0; i < state.draftVar.length; i++) {
        const v = state.draftVar[i];
        const nm = v.nama.trim();
        const field = rows[i] && rows[i].querySelector('[data-f="nama"]');
        if (!nm) return fail("Nama variasi belum diisi.", field);
        if (namaSet.has(nm.toLowerCase()))
          return fail('Nama variasi "' + nm + '" dobel.', field);
        namaSet.add(nm.toLowerCase());
        obj.varian.push({
          nama: nm,
          stok: v.baru ? num(v.stok) || 0 : v.stok,
        });
      }
    } else if (edit) {
      obj.varian = edit.varian.map((v) => ({ ...v }));
    } else {
      obj.varian = [
        { nama: "Standar", stok: num($("fStok").value) || 0 },
      ];
    }
  }

  if (jenis === "paket") {
    obj.min = num($("fMin").value) ?? 2;
    const rows = Array.from(
      document.querySelectorAll("#kompRows .sub-row"),
    );
    const komp = [];
    for (let i = 0; i < state.draftKomp.length; i++) {
      const k = state.draftKomp[i];
      if (!k.id)
        return fail(
          "Pilih barang untuk isi paket.",
          rows[i].querySelector("select"),
        );
      if (!(k.qty > 0))
        return fail(
          "Jumlah barang dalam paket minimal 1.",
          rows[i].querySelector("input"),
        );
      if (komp.some((x) => x.id === k.id))
        return fail(
          "Barang yang sama dipilih dua kali.",
          rows[i].querySelector("select"),
        );
      komp.push({ id: k.id, qty: k.qty });
    }
    if (!komp.length)
      return fail("Paket harus berisi minimal satu barang.");
    obj.komp = komp;
  }

  if (jenis === "jasa") obj.tampil = false;

  if (edit) PRODUCTS[PRODUCTS.indexOf(edit)] = obj;
  else PRODUCTS.push(obj);
  $("dlg").close();
  renderList();
  toast("<strong>Produk tersimpan</strong><br>" + esc(nama));
}

// ---- Event ----
$("kategori").addEventListener("click", (e) => {
  const b = e.target.closest("[data-cat]");
  if (!b) return;
  state.cat = b.dataset.cat;
  renderFilters();
  renderList();
});

$("stokFilter").addEventListener("click", (e) => {
  const b = e.target.closest("[data-stok]");
  if (!b) return;
  state.stok = b.dataset.stok;
  document
    .querySelectorAll("[data-stok]")
    .forEach((x) => x.setAttribute("aria-pressed", x === b));
  renderList();
});

$("cari").addEventListener("input", (e) => {
  state.cari = e.target.value.trim().toLowerCase();
  renderList();
});
$("rows").addEventListener("click", (e) => {
  const b = e.target.closest(".edit-btn");
  if (b) openForm(+b.dataset.id);
});
$("addBtn").addEventListener("click", () => openForm());
$("closeBtn").addEventListener("click", () => $("dlg").close());
$("cancelBtn").addEventListener("click", () => $("dlg").close());
$("form").addEventListener("submit", save);

$("jenisSeg").addEventListener("click", (e) => {
  const b = e.target.closest("[data-jenis]");
  if (b && !$("jenisSeg").classList.contains("locked"))
    setJenis(b.dataset.jenis);
});
$("fPunyaVarian").addEventListener("change", syncVarianBox);

$("addVarian").addEventListener("click", () => {
  state.draftVar.push({ nama: "", stok: 0, baru: true });
  renderVarian();
});
$("varianRows").addEventListener("input", (e) => {
  const i = e.target.dataset.vi;
  if (i === undefined) return;
  if (e.target.dataset.f === "nama")
    state.draftVar[i].nama = e.target.value;
  else {
    const d = e.target.value.replace(/\D/g, "");
    e.target.value = d;
    state.draftVar[i].stok = d;
  }
});
$("varianRows").addEventListener("click", (e) => {
  const b = e.target.closest("[data-rmv]");
  if (!b) return;
  state.draftVar.splice(+b.dataset.rmv, 1);
  renderVarian();
});

$("addKomp").addEventListener("click", () => {
  state.draftKomp.push({ id: null, qty: 1 });
  renderKomp();
});
$("kompRows").addEventListener("input", (e) => {
  const i = e.target.dataset.ki;
  if (i === undefined) return;
  if (e.target.dataset.f === "id")
    state.draftKomp[i].id = e.target.value ? +e.target.value : null;
  else {
    const d = e.target.value.replace(/\D/g, "");
    e.target.value = d;
    state.draftKomp[i].qty = d ? parseInt(d, 10) : 0;
  }
  updateCalc();
});
$("kompRows").addEventListener("click", (e) => {
  const b = e.target.closest("[data-rmk]");
  if (!b) return;
  state.draftKomp.splice(+b.dataset.rmk, 1);
  renderKomp();
});

["fHarga"].forEach((id) =>
  $(id).addEventListener("input", (e) => {
    const n = num(e.target.value);
    e.target.value = n === null ? "" : n.toLocaleString("id-ID");
  }),
);
["fStok", "fMin"].forEach((id) =>
  $(id).addEventListener("input", (e) => {
    e.target.value = e.target.value.replace(/\D/g, "");
  }),
);

renderFilters();
renderList();
