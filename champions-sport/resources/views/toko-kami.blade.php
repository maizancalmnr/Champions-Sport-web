<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}" />
    <title>Toko Kami - Champions Sports Gowa</title>
    <meta
      name="description"
      content="Kunjungi Champions Sports Gowa di Jl. H. Agus Salim No.16, Somba Opu, Kabupaten Gowa. Perlengkapan bulutangkis dan layanan pasang senar."
    />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <!-- Link CSS diperbaiki -->
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/toko-kami.css') }}" />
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
          <a href="{{ url('/toko-kami') }}" aria-current="page">Toko kami</a>
        </nav>
        <div class="nav-actions">
          <a href="{{ url('/katalog') }}" aria-label="Cari barang">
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
      <section class="hero">
        <div class="container">
          <div class="hero-inner">
            <div class="hero-subtitle">Toko kami</div>
            <h1>Toko kecil,<br />barang serius.</h1>
            <p>
              Berdiri sejak 2021 di Kabupaten Gowa. Dikelola langsung oleh
              pemilik, bukan cabang. Kalau kamu mampir, kemungkinan besar yang
              menyambut adalah orang yang juga memasang senarmu.
            </p>
          </div>
        </div>
      </section>

      <section class="container">
        <div class="info-grid">
          <div class="info-card ios-glass">
            <div class="info-row">
              <div class="lbl">Alamat</div>
              <div class="val">
                Jl. H. Agus Salim No.16, Bonto Bontoa, Somba Opu, Kabupaten
                Gowa, Sulawesi Selatan 92111<small
                  >Depan pertokoan, mudah dilihat dari jalan.</small
                >
              </div>
            </div>
            <div class="info-row">
              <div class="lbl">Jam buka</div>
              <div class="val">
                Senin – Sabtu: 10.00 – 20.00 WITA<br />Minggu: 11.00 – 18.00
                WITA
              </div>
            </div>
            <div class="info-row">
              <div class="lbl">Kontak</div>
              <div class="val">
                +62 8523 4563 196 (WhatsApp)<small
                  >Balasan cepat di jam buka toko.</small
                >
              </div>
            </div>
            <div class="info-row">
              <div class="lbl">Layanan</div>
              <div class="val">
                Perlengkapan bulutangkis, pasang senar, ganti grip, konsultasi
                raket.
              </div>
            </div>
            <div class="info-actions">
              <a
                href="https://maps.google.com/?q=Champions+Sports+Gowa"
                target="_blank"
                rel="noopener"
                class="btn-primary"
              >
                Buka di Google Maps
                <svg viewBox="0 0 24 24">
                  <line x1="7" y1="17" x2="17" y2="7"></line>
                  <polyline points="7 7 17 7 17 17"></polyline>
                </svg>
              </a>
              <a href="https://wa.me/6285234563196" class="btn-outline"
                >Hubungi lewat WhatsApp</a
              >
            </div>
          </div>
          <div class="map-wrap ios-glass">
            <iframe
              title="Lokasi Champions Sports Gowa"
              src="https://www.google.com/maps?q=Champions%20Sports%20Gowa%20Jl%20H%20Agus%20Salim%20Somba%20Opu&output=embed"
              loading="lazy"
              referrerpolicy="no-referrer-when-downgrade"
            ></iframe>
          </div>
        </div>

        <div class="gallery">
          <figure>
            <img
              src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?q=80&w=1200&auto=format&fit=crop"
              alt="Tampak depan toko"
            />
          </figure>
          <figure>
            <img
              src="https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?q=80&w=800&auto=format&fit=crop"
              alt="Raket dan senar di rak"
            />
          </figure>
          <figure>
            <img
              src="https://images.unsplash.com/photo-1613918431703-aa50889e3be9?q=80&w=800&auto=format&fit=crop"
              alt="Raket bulutangkis"
            />
          </figure>
          <figure>
            <img
              src="https://images.unsplash.com/photo-1542291026-7eec264c27ff?q=80&w=800&auto=format&fit=crop"
              alt="Sepatu olahraga"
            />
          </figure>
          <figure>
            <img
              src="https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?q=80&w=800&auto=format&fit=crop"
              alt="Pakaian olahraga"
            />
          </figure>
        </div>

        <div class="services">
          <div class="section-header">
            <div class="section-tag">Layanan</div>
            <h2>Yang bisa kamu lakukan di sini.</h2>
            <p>
              Tidak semua barang masuk ke katalog. Kalau tidak yakin, mampir
              saja — biasanya ada yang belum tampil.
            </p>
          </div>
          <div class="services-grid">
            <div class="service-card ios-glass">
              <div class="service-num">01</div>
              <h3>Coba raket langsung</h3>
              <p>
                Rasakan berat dan keseimbangan sebelum memutuskan. Boleh
                ayun-ayun di depan toko.
              </p>
            </div>
            <div class="service-card ios-glass">
              <div class="service-num">02</div>
              <h3>Pasang senar &amp; ganti grip</h3>
              <p>
                Dikerjakan di tempat, selesai hari itu. Simpan riwayat tarikan
                supaya kunjungan berikutnya lebih cepat.
              </p>
            </div>
            <div class="service-card ios-glass">
              <div class="service-num">03</div>
              <h3>Konsultasi gear</h3>
              <p>
                Tanya bebas soal raket, senar, sepatu. Kami tidak jual yang
                tidak cocok dengan gaya bermainmu.
              </p>
            </div>
          </div>
        </div>

        <div class="facility-grid">
          <div class="facility ios-glass">
            <span class="dot"></span>Bisa bayar langsung di toko
          </div>
          <div class="facility ios-glass">
            <span class="dot"></span>Parkir di depan
          </div>
          <div class="facility ios-glass">
            <span class="dot"></span>Terima pesanan senar
          </div>
          <div class="facility ios-glass">
            <span class="dot"></span>Ramah untuk pemula
          </div>
        </div>
      </section>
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
          <!-- Link footer diperbaiki -->
          <div class="legal-links">
            <a href="{{ url('/toko-kami') }}">Kebijakan privasi</a>
            <a href="{{ url('/toko-kami') }}">Syarat penggunaan</a>
          </div>
        </div>
      </div>
    </footer>
  </body>
</html>