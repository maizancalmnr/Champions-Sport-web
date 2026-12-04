<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}" />
    <title>Katalog - Champions Sports Gowa</title>
    <meta
      name="description"
      content="Katalog perlengkapan bulutangkis Champions Sports Gowa: raket, senar, grip, sepatu, dan pakaian. Cek stok sebelum datang ke toko."
    />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/katalog.css') }}" />
  </head>
  <body>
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
          <a href="{{ url('/katalog') }}" aria-current="page">Katalog</a>
          <a href="{{ url('/senar') }}">Pasang senar</a>
          <a href="{{ url('/toko-kami') }}">Toko kami</a>
        </nav>
        <div class="nav-actions">
          <a href="#cari" aria-label="Cari barang">
            <svg viewBox="0 0 24 24">
              <circle cx="11" cy="11" r="8"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
          </a>
          @auth
            @php
              $bolehAdmin = \App\Http\Middleware\EnsureAdmin::bolehMasukAdmin(auth()->user());
            @endphp
            <a
              href="{{ $bolehAdmin ? route('profil') : route('akun') }}"
              class="login-btn user-name"
              title="{{ auth()->user()->name }}"
            >{{ auth()->user()->name }}</a>
          @else
            <a href="{{ url('/login') }}" class="login-btn">Masuk</a>
          @endauth
        </div>
      </div>
    </header>

    <main>
      <div class="container">
        <div class="page-head">
          <h1>Katalog</h1>
          <p>
            Lihat barang dan stoknya dari rumah. Harga di sini adalah harga
            label, tawar langsung di toko.
          </p>
        </div>

        <div class="toolbar ios-glass">
          <div class="toolbar-top">
            <div class="search">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <label for="cari" class="sr-only">Cari barang</label>
              <input
                type="search"
                id="cari"
                placeholder="Cari raket, senar, sepatu..."
                autocomplete="off"
              />
            </div>
            <div>
              <label for="urut" class="sr-only">Urutkan</label>
              <select id="urut" class="sort">
                <option value="terbaru">Terbaru</option>
                <option value="murah">Harga terendah</option>
                <option value="mahal">Harga tertinggi</option>
                <option value="nama">Nama A-Z</option>
              </select>
            </div>
          </div>

          <div
            class="filters"
            id="kategori"
            role="group"
            aria-label="Filter kategori"
          >
            <button class="filter-btn" aria-pressed="true" data-cat="semua">
              Semua
            </button>
            @foreach ($categories as $k)
              <button class="filter-btn" aria-pressed="false" data-cat="{{ $k }}">
                {{ $k }}
              </button>
            @endforeach
            <span class="filter-sep" aria-hidden="true"></span>
            <button class="filter-btn" id="hanyaReady" aria-pressed="false">
              Hanya yang ada stok
            </button>
          </div>
        </div>

        <div class="result-bar">
          <span id="jumlah" role="status" aria-live="polite"></span>
          <button class="reset-btn" id="resetBtn" hidden>Hapus filter</button>
        </div>

        {{-- Grid dikosongkan; katalog.js yang merender kartu dari window.dbKatalog --}}
        <div class="product-grid" id="grid"></div>

        <div class="more-wrap">
          <button class="btn-outline" id="moreBtn" hidden>
            Tampilkan lebih banyak
          </button>
        </div>

        <div class="help-card ios-glass">
          <div>
            <h2>Tidak menemukan yang kamu cari?</h2>
            <p>
              Tidak semua barang sudah masuk katalog. Tanya langsung lewat
              WhatsApp, kami cek stoknya.
            </p>
          </div>
          <a href="https://wa.me/6285234563169" class="btn-primary"
            >Tanya lewat WhatsApp</a
          >
        </div>
      </div>
    </main>

    <footer>
      <div class="container">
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
      </div>
    </footer>

    <script>
      window.dbKatalog = @json($katalogData);
      window.dbDetailUrl = "{{ url('/detail-barang') }}";
    </script>
    <script src="{{ asset('assets/js/katalog.js') }}"></script>
  </body>
</html>