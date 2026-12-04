<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}" />
    <title>Akun Saya - Champions Sports Gowa</title>
    <meta name="robots" content="noindex, nofollow" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/admin-profil.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/akun.css') }}" />
  </head>
  <body>
    @php
      $inisial = strtoupper(mb_substr($user->name ?? 'P', 0, 1));
    @endphp

    <header>
      <div class="nav-container ios-glass">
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
        <div class="nav-actions">
          <a href="{{ url('/katalog') }}" aria-label="Cari barang">
            <svg viewBox="0 0 24 24">
              <circle cx="11" cy="11" r="8"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
          </a>
          <a
            href="{{ route('akun') }}"
            class="login-btn user-name"
            title="{{ $user->name }}"
          >{{ $user->name }}</a>
        </div>
      </div>
    </header>

    <main>
      <div class="page-head">
        <h1>Akun saya</h1>
        <p>Kelola nama dan nomor WhatsApp yang dipakai saat pasang senar.</p>
      </div>

      <section class="identity-card ios-glass" aria-label="Identitas akun">
        <div class="identity-main">
          @if (filled($user->avatar))
            <img
              class="avatar-big avatar-img"
              src="{{ $user->avatar }}"
              alt="Foto profil {{ $user->name }}"
              referrerpolicy="no-referrer"
            />
          @else
            <div class="avatar-big">{{ $inisial }}</div>
          @endif
          <div class="identity-text">
            <div class="identity-name-row">
              <h2 id="akunNama">{{ $user->name }}</h2>
              <span class="role">Pembeli</span>
            </div>
            <div class="email" id="akunEmail">{{ $user->email }}</div>
          </div>
        </div>
      </section>

      <section class="card ios-glass akun-card" aria-labelledby="akunDataTitle">
        <div class="card-head">
          <div>
            <h2 id="akunDataTitle">Data pribadi</h2>
            <p>Email mengikuti akun Google dan tidak bisa diubah di sini.</p>
          </div>
        </div>

        <div class="form-error" id="errAkun" role="alert"></div>
        <div class="form-success" id="okAkun" role="status"></div>

        <form
          id="formAkun"
          data-url="{{ route('akun.data') }}"
          novalidate
        >
          <div class="field">
            <label for="aNama">Nama lengkap</label>
            <input
              type="text"
              id="aNama"
              name="nama"
              value="{{ $user->name }}"
              autocomplete="name"
              required
            />
          </div>

          <div class="field">
            <label for="aEmail">Email</label>
            <input
              type="email"
              id="aEmail"
              value="{{ $user->email }}"
              autocomplete="email"
              readonly
            />
            <div class="hint">Email dari akun Google, tidak bisa diubah.</div>
          </div>

          <div class="field">
            <label for="aHp">Nomor WhatsApp</label>
            <input
              type="tel"
              id="aHp"
              name="hp"
              value="{{ $user->phone }}"
              placeholder="081234567890"
              inputmode="numeric"
              autocomplete="tel"
            />
          </div>

          <div class="form-actions akun-actions">
            <button type="submit" class="btn-primary">
              Simpan perubahan
            </button>
            <button type="button" class="btn-ghost danger" id="akunLogoutBtn">
              Keluar
            </button>
          </div>
        </form>
      </section>

      <div class="toast ios-glass" id="toast" role="status" aria-live="polite"></div>

      <form
        id="logoutForm"
        method="POST"
        action="{{ route('logout') }}"
        style="display: none"
      >
        @csrf
      </form>
    </main>

    <footer>
      <div class="footer-bottom">
        <a
          href="{{ url('/') }}"
          class="logo logo-image logo-footer"
          aria-label="Champions Sports Gowa"
        >
          <img
            src="{{ asset('assets/img/logo-champions.png') }}"
            alt="Champions Sports Gowa"
          />
        </a>
        <address>
          Champions Sports Gowa, Jl. H. Agus Salim No.16, Somba Opu
        </address>
        <div class="legal-links">
          <a href="{{ url('/toko-kami') }}">Kebijakan privasi</a>
          <a href="{{ url('/toko-kami') }}">Syarat penggunaan</a>
        </div>
      </div>
    </footer>

    <script src="{{ asset('assets/js/akun.js') }}"></script>
  </body>
</html>
