// Pindah antara tab Masuk dan Daftar
const tabs = { login: "tab-login", register: "tab-register" };
const panels = { login: "panel-login", register: "panel-register" };

function showTab(name) {
  Object.keys(tabs).forEach((key) => {
    const active = key === name;
    document
      .getElementById(tabs[key])
      .setAttribute("aria-selected", active);
    document.getElementById(panels[key]).hidden = !active;
  });
  history.replaceState(null, "", "#" + name);
}

document.querySelectorAll(".tab").forEach((t) => {
  t.addEventListener("click", () =>
    showTab(t.id === "tab-login" ? "login" : "register"),
  );
});
document.querySelectorAll("[data-switch]").forEach((b) => {
  b.addEventListener("click", () => showTab(b.dataset.switch));
});
if (location.hash === "#register") showTab("register");

// Tampilkan / sembunyikan kata sandi
document.querySelectorAll(".toggle-pw").forEach((btn) => {
  btn.addEventListener("click", () => {
    const input = document.getElementById(btn.dataset.target);
    const show = input.type === "password";
    input.type = show ? "text" : "password";
    input.classList.toggle("pw-visible", show);
    btn.textContent = show ? "Sembunyikan" : "Tampilkan";
    btn.setAttribute(
      "aria-label",
      show ? "Sembunyikan kata sandi" : "Tampilkan kata sandi",
    );
  });
});

// Validasi sederhana di sisi pengguna (validasi utama tetap di server)
function fail(form, errorBox, message, field) {
  errorBox.textContent = message;
  errorBox.classList.add("show");
  form
    .querySelectorAll("input")
    .forEach((i) => i.removeAttribute("aria-invalid"));
  if (field) {
    field.setAttribute("aria-invalid", "true");
    field.focus();
  }
}

document.getElementById("form-login").addEventListener("submit", (e) => {
  const f = e.target;
  const box = document.getElementById("login-error");
  const email = f.email,
    pw = f.password;
  if (!email.value.trim() || !/^\S+@\S+\.\S+$/.test(email.value)) {
    e.preventDefault();
    return fail(f, box, "Masukkan alamat email yang valid.", email);
  }
  if (!pw.value) {
    e.preventDefault();
    return fail(f, box, "Kata sandi belum diisi.", pw);
  }
  box.classList.remove("show");
});

document
  .getElementById("form-register")
  .addEventListener("submit", (e) => {
    const f = e.target;
    const box = document.getElementById("register-error");
    if (!f.name.value.trim()) {
      e.preventDefault();
      return fail(f, box, "Nama lengkap belum diisi.", f.name);
    }
    if (!/^\S+@\S+\.\S+$/.test(f.email.value)) {
      e.preventDefault();
      return fail(f, box, "Masukkan alamat email yang valid.", f.email);
    }
    if (
      !/^(\+62|62|0)8[0-9]{7,12}$/.test(
        f.phone.value.replace(/[\s-]/g, ""),
      )
    ) {
      e.preventDefault();
      return fail(
        f,
        box,
        "Nomor WhatsApp tidak valid. Contoh: 081234567890.",
        f.phone,
      );
    }
    if (f.password.value.length < 8) {
      e.preventDefault();
      return fail(f, box, "Kata sandi minimal 8 karakter.", f.password);
    }
    if (f.password.value !== f.password_confirmation.value) {
      e.preventDefault();
      return fail(
        f,
        box,
        "Kata sandi dan ulangannya tidak sama.",
        f.password_confirmation,
      );
    }
    if (!f.agree.checked) {
      e.preventDefault();
      return fail(
        f,
        box,
        "Centang persetujuan untuk melanjutkan.",
        f.agree,
      );
    }
    box.classList.remove("show");
  });
