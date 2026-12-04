const $ = (id) => document.getElementById(id);

const formAkun = $("formAkun");
const csrfMeta = document.querySelector('meta[name="csrf-token"]');
const csrf = csrfMeta ? csrfMeta.getAttribute("content") : "";

// ---- Kirim PUT JSON ke server ----
async function kirim(url, payload) {
  let res;
  try {
    res = await fetch(url, {
      method: "PUT",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
        "X-CSRF-TOKEN": csrf,
        "X-Requested-With": "XMLHttpRequest",
      },
      body: JSON.stringify(payload),
    });
  } catch (e) {
    return {
      error: "Tidak bisa terhubung ke server. Periksa koneksi lalu coba lagi.",
    };
  }

  if (res.status === 419) {
    return {
      error:
        "Sesi halaman sudah habis. Muat ulang halaman (Ctrl+F5) lalu coba lagi.",
    };
  }
  if (res.status === 401) {
    return { error: "Sesi login berakhir. Silakan masuk lagi." };
  }
  if (res.status === 429) {
    return {
      error: "Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.",
    };
  }

  let data = null;
  try {
    data = await res.json();
  } catch (e) {
    return {
      error:
        "Respons server tidak bisa dibaca (kode " +
        res.status +
        "). Coba muat ulang halaman.",
    };
  }

  if (!res.ok) {
    let pesan = null;
    if (data && data.errors) {
      const semua = Object.values(data.errors);
      if (semua.length && semua[0].length) pesan = semua[0][0];
    }
    return {
      error:
        pesan ||
        (data && data.message) ||
        "Gagal menyimpan (kode " + res.status + ").",
    };
  }

  return { data };
}

function tampilError(box, pesan, fokusId) {
  box.textContent = pesan;
  box.classList.add("show");
  if (fokusId) $(fokusId).focus();
}

function tampilToast(pesan) {
  const t = $("toast");
  if (!t) return;
  t.textContent = pesan;
  t.classList.add("show");
  clearTimeout(tampilToast.timer);
  tampilToast.timer = setTimeout(() => t.classList.remove("show"), 3200);
}

// ---- Simpan nama dan nomor WhatsApp ----
formAkun.addEventListener("submit", async (e) => {
  e.preventDefault();

  const err = $("errAkun");
  const ok = $("okAkun");
  err.classList.remove("show");
  ok.classList.remove("show");

  const nama = $("aNama").value.trim();
  const hp = $("aHp").value.trim();
  const hpBersih = hp.replace(/[\s-]/g, "");

  if (!nama) return tampilError(err, "Nama belum diisi.", "aNama");
  if (hpBersih && !/^(\+62|62|0)8[0-9]{7,12}$/.test(hpBersih)) {
    return tampilError(
      err,
      "Nomor WhatsApp tidak valid. Contoh: 081234567890.",
      "aHp",
    );
  }

  const btn = formAkun.querySelector('button[type="submit"]');
  btn.disabled = true;

  const hasil = await kirim(formAkun.dataset.url, { nama, hp });

  btn.disabled = false;

  if (hasil.error) return tampilError(err, hasil.error);

  const u = hasil.data.user;
  $("akunNama").textContent = u.nama;
  $("akunEmail").textContent = u.email;
  $("aHp").value = u.phone || "";

  const avatar = document.querySelector(".avatar-big");
  if (avatar && avatar.tagName !== "IMG") {
    avatar.textContent = (u.nama.trim().charAt(0) || "P").toUpperCase();
  }

  ok.textContent = "Data berhasil disimpan.";
  ok.classList.add("show");
  tampilToast("Data akun diperbarui.");
});

// ---- Keluar lewat form POST + CSRF ----
$("akunLogoutBtn").addEventListener("click", () => {
  if (!confirm("Keluar dari akun?")) return;
  $("logoutForm").submit();
});
