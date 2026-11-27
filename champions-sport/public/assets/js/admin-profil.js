const $ = (id) => document.getElementById(id);
const cfg = window.dbProfil || {};
const csrf = document.querySelector('meta[name="csrf-token"]').content;

// ---- Kirim PUT JSON ke server, pesan error dipisah ----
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
            error: "Sesi halaman sudah habis. Muat ulang halaman (Ctrl+F5) lalu coba lagi.",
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
                "). Cek storage/logs/laravel.log.",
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

// ---- Form data pribadi ----
$("formData").addEventListener("submit", async (e) => {
    e.preventDefault();
    const err = $("errData"),
        ok = $("okData");
    err.classList.remove("show");
    ok.classList.remove("show");

    const nama = $("fNama").value.trim();
    const email = $("fEmail").value.trim();
    const hp = $("fHp").value.trim();
    const emailToko = $("fEmail2").value.trim();

    if (!nama) return tampilError(err, "Nama belum diisi.", "fNama");
    if (!/^\S+@\S+\.\S+$/.test(email))
        return tampilError(err, "Email tidak valid.", "fEmail");
    if (!/^(\+62|62|0)8[0-9]{7,12}$/.test(hp.replace(/[\s-]/g, "")))
        return tampilError(
            err,
            "Nomor WhatsApp tidak valid. Contoh: 081234567890.",
            "fHp",
        );
    if (emailToko && !/^\S+@\S+\.\S+$/.test(emailToko))
        return tampilError(err, "Email toko tidak valid.", "fEmail2");

    const btn = $("formData").querySelector('button[type="submit"]');
    btn.disabled = true;

    const hasil = await kirim(cfg.dataUrl, {
        nama,
        email,
        hp,
        email_toko: emailToko,
    });

    btn.disabled = false;

    if (hasil.error) return tampilError(err, hasil.error);

    // Segarkan tampilan dari data yang benar-benar tersimpan di server
    const u = hasil.data.user;
    $("profilNama").textContent = u.nama;
    $("profilEmail").textContent = u.email;
    const inisial = (u.nama.trim().charAt(0) || "A").toUpperCase();
    const avatarBesar = document.querySelector(".avatar-big");
    const avatarChip = document.querySelector(".user-chip .avatar");
    if (avatarBesar) avatarBesar.textContent = inisial;
    if (avatarChip) avatarChip.textContent = inisial;

    ok.textContent = "Data berhasil disimpan.";
    ok.classList.add("show");
    toast("<strong>Tersimpan</strong><br>Data pribadi diperbarui.");
});

// ---- Form kata sandi ----
$("formPw").addEventListener("submit", async (e) => {
    e.preventDefault();
    const err = $("errPw"),
        ok = $("okPw");
    err.classList.remove("show");
    ok.classList.remove("show");

    const lama = $("fPwLama").value;
    const baru = $("fPwBaru").value;
    const ulang = $("fPwUlang").value;

    if (!lama)
        return tampilError(err, "Kata sandi saat ini belum diisi.", "fPwLama");
    if (baru.length < 8)
        return tampilError(
            err,
            "Kata sandi baru minimal 8 karakter.",
            "fPwBaru",
        );
    if (baru !== ulang)
        return tampilError(
            err,
            "Kata sandi baru dan ulangannya tidak sama.",
            "fPwUlang",
        );
    if (baru === lama)
        return tampilError(
            err,
            "Kata sandi baru tidak boleh sama dengan yang lama.",
            "fPwBaru",
        );

    const btn = $("formPw").querySelector('button[type="submit"]');
    btn.disabled = true;

    const hasil = await kirim(cfg.passwordUrl, {
        password_lama: lama,
        password_baru: baru,
        password_baru_confirmation: ulang,
    });

    btn.disabled = false;

    if (hasil.error) return tampilError(err, hasil.error);

    $("formPw").reset();
    ok.textContent = "Kata sandi berhasil diubah.";
    ok.classList.add("show");
    toast(
        "<strong>Kata sandi diperbarui</strong><br>Gunakan kata sandi baru saat masuk berikutnya.",
    );
});

// ---- Logout (POST /logout lewat form tersembunyi) ----
$("logoutBtn").addEventListener("click", () => {
    if (!confirm("Keluar dari akun?")) return;
    $("logoutForm").submit();
});

// ---- Toast ----
function toast(html) {
    const t = $("toast");
    t.innerHTML = html;
    t.classList.add("show");
    clearTimeout(toast.timer);
    toast.timer = setTimeout(() => t.classList.remove("show"), 3200);
}
