const $ = (id) => document.getElementById(id);
const esc = (s) =>
  String(s).replace(
    /[&<>"]/g,
    (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c],
  );

// ---- Form data pribadi ----
$("formData").addEventListener("submit", (e) => {
  e.preventDefault();
  const err = $("errData"),
    ok = $("okData");
  err.classList.remove("show");
  ok.classList.remove("show");
  document
    .querySelectorAll("#formData [aria-invalid]")
    .forEach((x) => x.removeAttribute("aria-invalid"));

  const nama = $("fNama").value.trim();
  const email = $("fEmail").value.trim();
  const hp = $("fHp").value.trim();
  const emailToko = $("fEmail2").value.trim();

  if (!nama) {
    err.textContent = "Nama belum diisi.";
    err.classList.add("show");
    return $("fNama").focus();
  }
  if (!/^\S+@\S+\.\S+$/.test(email)) {
    err.textContent = "Email tidak valid.";
    err.classList.add("show");
    return $("fEmail").focus();
  }
  if (!/^(\+62|62|0)8[0-9]{7,12}$/.test(hp.replace(/[\s-]/g, ""))) {
    err.textContent = "Nomor WhatsApp tidak valid. Contoh: 081234567890.";
    err.classList.add("show");
    return $("fHp").focus();
  }
  if (emailToko && !/^\S+@\S+\.\S+$/.test(emailToko)) {
    err.textContent = "Email toko tidak valid.";
    err.classList.add("show");
    return $("fEmail2").focus();
  }

  // Update tampilan kartu profil
  $("profilNama").textContent = nama;
  $("profilEmail").textContent = email;

  ok.textContent = "Data berhasil disimpan.";
  ok.classList.add("show");
  toast("<strong>Tersimpan</strong><br>Data pribadi diperbarui.");
});

// ---- Form kata sandi ----
$("formPw").addEventListener("submit", (e) => {
  e.preventDefault();
  const err = $("errPw"),
    ok = $("okPw");
  err.classList.remove("show");
  ok.classList.remove("show");
  document
    .querySelectorAll("#formPw [aria-invalid]")
    .forEach((x) => x.removeAttribute("aria-invalid"));

  const lama = $("fPwLama").value;
  const baru = $("fPwBaru").value;
  const ulang = $("fPwUlang").value;

  if (!lama) {
    err.textContent = "Kata sandi saat ini belum diisi.";
    err.classList.add("show");
    return $("fPwLama").focus();
  }
  if (baru.length < 8) {
    err.textContent = "Kata sandi baru minimal 8 karakter.";
    err.classList.add("show");
    return $("fPwBaru").focus();
  }
  if (baru !== ulang) {
    err.textContent = "Kata sandi baru dan ulangannya tidak sama.";
    err.classList.add("show");
    return $("fPwUlang").focus();
  }
  if (baru === lama) {
    err.textContent =
      "Kata sandi baru tidak boleh sama dengan yang lama.";
    err.classList.add("show");
    return $("fPwBaru").focus();
  }

  // Di backend: verifikasi lama, hash baru, simpan.
  $("formPw").reset();
  ok.textContent = "Kata sandi berhasil diubah.";
  ok.classList.add("show");
  toast(
    "<strong>Kata sandi diperbarui</strong><br>Gunakan kata sandi baru saat masuk berikutnya.",
  );
});

// ---- Logout ----
$("logoutBtn").addEventListener("click", () => {
  if (!confirm("Keluar dari akun?")) return;
  // Di backend: POST /logout, hapus session, redirect.
  window.location.href = "../login-register.html";
});

// ---- Toast ----
function toast(html) {
  const t = $("toast");
  t.innerHTML = html;
  t.classList.add("show");
  clearTimeout(toast.timer);
  toast.timer = setTimeout(() => t.classList.remove("show"), 3200);
}
