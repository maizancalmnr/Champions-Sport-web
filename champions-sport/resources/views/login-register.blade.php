<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}" />
    <title>Masuk atau Daftar - Champions Sports Gowa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <!-- Link CSS diperbaiki -->
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/login-register.css') }}" />
  </head>
  <body>
    <header>
      <div class="nav-container ios-glass">
        <!-- Link Logo & Navigasi diperbaiki -->
        <a href="{{ url('/') }}" class="logo logo-image">
          <img
            src="{{ asset('assets/img/logo-champions.png') }}"
            alt="Champions Sports Gowa"
          />
        </a>
        <nav class="nav-links" aria-label="Navigasi utama">
          <a href="{{ url('/') }}">Beranda</a>
          <a href="{{ url('/katalog') }}">Katalog</a>
          <a href="{{ url('/senar') }}">Pasang senar</a>
          <a href="{{ url('/toko-kami') }}">Toko kami</a>
        </nav>
        <a href="{{ url('/') }}" class="back-btn">Kembali ke beranda</a>
      </div>
    </header>

    <main>
      <div class="auth">
        <div class="intro">
          <h1>Cek stok dulu,<br />baru berangkat.</h1>
          <p>
            Masuk untuk melihat ketersediaan barang dan mulai tawar harga
            sebelum datang ke toko.
          </p>
          <div class="intro-cards">
            <div class="intro-card ios-glass">
              <h3>Stok terkini</h3>
              <p>Mengikuti catatan toko, jadi perjalananmu tidak sia-sia.</p>
            </div>
            <div class="intro-card ios-glass">
              <h3>Bayar di toko</h3>
              <p>Tidak ada pembayaran online. Ambil dan bayar langsung.</p>
            </div>
          </div>
        </div>

        <div class="auth-card ios-glass">
          <div class="tabs" role="tablist" aria-label="Masuk atau daftar">
            <button
              class="tab"
              role="tab"
              id="tab-login"
              aria-selected="true"
              aria-controls="panel-login"
            >
              Masuk
            </button>
            <button
              class="tab"
              role="tab"
              id="tab-register"
              aria-selected="false"
              aria-controls="panel-register"
            >
              Daftar
            </button>
          </div>

          <!-- MASUK -->
          <div id="panel-login" role="tabpanel" aria-labelledby="tab-login">
            <div class="panel-head">
              <h2>Selamat datang kembali</h2>
              <p>Masuk dengan email dan kata sandi kamu.</p>
            </div>

            <!-- Form Login: Ditambahkan @csrf -->
            <form id="form-login" action="{{ route('login') }}" method="post" novalidate>
              @csrf
              <div class="form-error {{ $errors->any() ? 'show' : '' }}" id="login-error" role="alert">{{ $errors->first() }}</div>

              <div class="field">
                <label for="login-email">Email</label>
                <input
                  type="email"
                  id="login-email"
                  name="email"
                  placeholder="nama@email.com"
                  autocomplete="email"
                  required
                />
              </div>

              <div class="field">
                <label for="login-password"
                  >Kata sandi <a href="#">Lupa kata sandi?</a></label
                >
                <div class="input-wrap">
                  <input
                    type="password"
                    id="login-password"
                    name="password"
                    placeholder="Masukkan kata sandi"
                    autocomplete="current-password"
                    required
                  />
                  <button
                    type="button"
                    class="toggle-pw"
                    data-target="login-password"
                    aria-label="Tampilkan kata sandi"
                  >
                    Tampilkan
                  </button>
                </div>
              </div>

              <div class="check">
                <input type="checkbox" id="remember" name="remember" />
                <label for="remember">Ingat saya di perangkat ini</label>
              </div>

              <button type="submit" class="btn-primary">Masuk</button>
            </form>

            <div class="divider">atau</div>

            <a href="{{ route('auth.google') }}" class="btn-google">
              <svg
                width="18"
                height="18"
                viewBox="0 0 48 48"
                aria-hidden="true"
              >
                <path
                  fill="#EA4335"
                  d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"
                />
                <path
                  fill="#4285F4"
                  d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17.5z"
                />
                <path
                  fill="#FBBC05"
                  d="M10.5 28.7c-.5-1.4-.8-3-.8-4.7s.3-3.2.8-4.7l-7.9-6.1C.9 16.4 0 20.1 0 24s.9 7.6 2.6 10.8l7.9-6.1z"
                />
                <path
                  fill="#34A853"
                  d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.5-5.8c-2.1 1.4-4.9 2.3-8.4 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"
                />
              </svg>
              Lanjut dengan Google
            </a>

            <p class="switch-note">
              Belum punya akun?
              <button type="button" data-switch="register">
                Daftar sekarang
              </button>
            </p>
          </div>

          <!-- DAFTAR -->
          <div
            id="panel-register"
            role="tabpanel"
            aria-labelledby="tab-register"
            hidden
          >
            <div class="panel-head">
              <h2>Buat akun</h2>
              <p>Gratis, dan hanya butuh satu menit.</p>
            </div>

            <!-- Form Register: Ditambahkan @csrf -->
            <form id="form-register" action="#" method="post" novalidate>
              @csrf
              <div class="form-error" id="register-error" role="alert"></div>

              <div class="field">
                <label for="reg-name">Nama lengkap</label>
                <input
                  type="text"
                  id="reg-name"
                  name="name"
                  placeholder="Nama kamu"
                  autocomplete="name"
                  required
                />
              </div>

              <div class="field">
                <label for="reg-email">Email</label>
                <input
                  type="email"
                  id="reg-email"
                  name="email"
                  placeholder="nama@email.com"
                  autocomplete="email"
                  required
                />
              </div>

              <div class="field">
                <label for="reg-phone">Nomor WhatsApp</label>
                <input
                  type="tel"
                  id="reg-phone"
                  name="phone"
                  placeholder="08xxxxxxxxxx"
                  autocomplete="tel"
                  required
                />
              </div>

              <div class="field">
                <label for="reg-password">Kata sandi</label>
                <div class="input-wrap">
                  <input
                    type="password"
                    id="reg-password"
                    name="password"
                    placeholder="Minimal 8 karakter"
                    autocomplete="new-password"
                    required
                  />
                  <button
                    type="button"
                    class="toggle-pw"
                    data-target="reg-password"
                    aria-label="Tampilkan kata sandi"
                  >
                    Tampilkan
                  </button>
                </div>
              </div>

              <div class="field">
                <label for="reg-password2">Ulangi kata sandi</label>
                <div class="input-wrap">
                  <input
                    type="password"
                    id="reg-password2"
                    name="password_confirmation"
                    placeholder="Ketik ulang kata sandi"
                    autocomplete="new-password"
                    required
                  />
                  <button
                    type="button"
                    class="toggle-pw"
                    data-target="reg-password2"
                    aria-label="Tampilkan kata sandi"
                  >
                    Tampilkan
                  </button>
                </div>
              </div>

              <div class="check">
                <input type="checkbox" id="agree" name="agree" required />
                <label for="agree"
                  >Saya setuju dengan <a href="{{ url('/toko-kami') }}">syarat penggunaan</a> dan
                  <a href="{{ url('/toko-kami') }}">kebijakan privasi</a>.</label
                >
              </div>

              <button type="submit" class="btn-primary">Buat akun</button>
            </form>

            <div class="divider">atau</div>

            <a href="{{ route('auth.google') }}" class="btn-google">
              <svg
                width="18"
                height="18"
                viewBox="0 0 48 48"
                aria-hidden="true"
              >
                <path
                  fill="#EA4335"
                  d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"
                />
                <path
                  fill="#4285F4"
                  d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17.5z"
                />
                <path
                  fill="#FBBC05"
                  d="M10.5 28.7c-.5-1.4-.8-3-.8-4.7s.3-3.2.8-4.7l-7.9-6.1C.9 16.4 0 20.1 0 24s.9 7.6 2.6 10.8l7.9-6.1z"
                />
                <path
                  fill="#34A853"
                  d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.5-5.8c-2.1 1.4-4.9 2.3-8.4 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"
                />
              </svg>
              Lanjut dengan Google
            </a>

            <p class="switch-note">
              Sudah punya akun?
              <button type="button" data-switch="login">Masuk</button>
            </p>
          </div>
        </div>
      </div>
    </main>

    <!-- Link JS diperbaiki -->
    <script src="{{ asset('assets/js/login-register.js') }}"></script>
  </body>
</html>