// Login Google memakai Firebase Authentication.
// SDK dimuat saat tombol diklik supaya halaman login tetap ringan
// walaupun konfigurasi Firebase belum diisi.
const config = window.firebaseConfig || {};
const buttons = document.querySelectorAll("[data-google-login]");

let clientPromise = null;

function showError(button, message) {
  const panel = button.closest('[role="tabpanel"]');
  const box = panel ? panel.querySelector(".form-error") : null;

  if (box) {
    box.textContent = message;
    box.classList.add("show");
    return;
  }

  window.alert(message);
}

function clearError(button) {
  const panel = button.closest('[role="tabpanel"]');
  const box = panel ? panel.querySelector(".form-error") : null;
  if (box) box.classList.remove("show");
}

function errorMessage(error) {
  switch (error && error.code) {
    case "auth/popup-closed-by-user":
      return "Jendela login Google ditutup sebelum selesai.";
    case "auth/popup-blocked":
      return "Popup Google diblokir browser. Izinkan popup lalu coba lagi.";
    case "auth/unauthorized-domain":
      return "Domain ini belum diizinkan di Firebase Console (Authentication > Settings > Authorized domains).";
    case "auth/operation-not-allowed":
      return "Provider Google belum diaktifkan di Firebase Console (Authentication > Sign-in method).";
    case "auth/cancelled-popup-request":
      return "Permintaan login Google dibatalkan.";
    default:
      return (
        (error && error.message) ||
        "Gagal masuk dengan Google. Silakan coba lagi."
      );
  }
}

async function getFirebaseClient() {
  if (!clientPromise) {
    clientPromise = (async () => {
      const [appModule, authModule] = await Promise.all([
        import("https://www.gstatic.com/firebasejs/11.0.2/firebase-app.js"),
        import("https://www.gstatic.com/firebasejs/11.0.2/firebase-auth.js"),
      ]);

      const app = appModule.initializeApp(config);

      return {
        auth: authModule.getAuth(app),
        GoogleAuthProvider: authModule.GoogleAuthProvider,
        signInWithPopup: authModule.signInWithPopup,
      };
    })();
  }

  return clientPromise;
}

buttons.forEach((button) => {
  button.addEventListener("click", async () => {
    clearError(button);

    if (
      !config.apiKey ||
      !config.authDomain ||
      !config.projectId ||
      !config.appId
    ) {
      showError(
        button,
        "Login Google belum aktif. Lengkapi FIREBASE_API_KEY, FIREBASE_AUTH_DOMAIN, FIREBASE_PROJECT_ID, dan FIREBASE_APP_ID di .env.",
      );
      return;
    }

    const originalText = button.innerHTML;
    button.disabled = true;
    button.textContent = "Menghubungkan ke Google...";

    try {
      const { auth, GoogleAuthProvider, signInWithPopup } =
        await getFirebaseClient();

      const result = await signInWithPopup(auth, new GoogleAuthProvider());
      const idToken = await result.user.getIdToken();

      const response = await fetch(config.loginUrl, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-TOKEN": config.csrfToken,
        },
        credentials: "same-origin",
        body: JSON.stringify({ id_token: idToken }),
      });

      const data = await response.json().catch(() => ({}));

      if (!response.ok) {
        throw new Error(
          data.message || "Server menolak sesi Google. Silakan coba lagi.",
        );
      }

      window.location.href = data.redirect || "/";
    } catch (error) {
      showError(button, errorMessage(error));
    } finally {
      button.disabled = false;
      button.innerHTML = originalText;
    }
  });
});
