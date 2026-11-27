<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Aero Pro 88 - Champions Sports Gowa</title>
    <meta
      name="description"
      content="Raket bulutangkis Aero Pro 88 di Champions Sports Gowa. Cek stok dan harga sebelum datang ke toko."
    />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <!-- Link CSS diperbaiki -->
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/detail-barang.css') }}" />
  </head>
  <body>
    <header>
      <div class="nav-container ios-glass">
        <!-- Link Logo & Navigasi diperbaiki -->
        <a href="{{ url('/') }}" class="logo"
          >Champ<span class="logo-dot"></span>ons</a
        >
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
          <a href="{{ url('/login') }}" class="login-btn">Masuk</a>
        </div>
      </div>
    </header>

    <main>
      <div class="container">
        <!-- Breadcrumb diperbaiki -->
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="{{ url('/') }}">Beranda</a><span>/</span>
          <a href="{{ url('/katalog') }}">Katalog</a><span>/</span>
          <a href="{{ url('/katalog') }}">Raket</a><span>/</span>
          <span aria-current="page">Aero Pro 88</span>
        </nav>

        <div class="detail">
          <div class="gallery">
            <div class="gallery-main">
              <img
                id="mainImage"
                src="https://images.unsplash.com/photo-1613918431703-aa50889e3be9?q=80&w=1200&auto=format&fit=crop"
                alt="Raket bulutangkis Aero Pro 88"
              />
              <div class="gallery-badge ios-glass" id="galleryBadge">
                Tersedia
              </div>
            </div>
            <div class="thumbs">
              <button
                class="thumb"
                aria-pressed="true"
                aria-label="Foto 1"
                data-src="https://images.unsplash.com/photo-1613918431703-aa50889e3be9?q=80&w=1200&auto=format&fit=crop"
              >
                <img
                  src="https://images.unsplash.com/photo-1613918431703-aa50889e3be9?q=80&w=300&auto=format&fit=crop"
                  alt=""
                />
              </button>
              <button
                class="thumb"
                aria-pressed="false"
                aria-label="Foto 2"
                data-src="https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?q=80&w=1200&auto=format&fit=crop"
              >
                <img
                  src="https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?q=80&w=300&auto=format&fit=crop"
                  alt=""
                />
              </button>
              <button
                class="thumb"
                aria-pressed="false"
                aria-label="Foto 3"
                data-src="https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?q=80&w=1200&auto=format&fit=crop"
              >
                <img
                  src="https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?q=80&w=300&auto=format&fit=crop"
                  alt=""
                />
              </button>
              <button
                class="thumb"
                aria-pressed="false"
                aria-label="Foto 4"
                data-src="https://images.unsplash.com/photo-1553062407-98eeb64c6a62?q=80&w=1200&auto=format&fit=crop"
              >
                <img
                  src="https://images.unsplash.com/photo-1553062407-98eeb64c6a62?q=80&w=300&auto=format&fit=crop"
                  alt=""
                />
              </button>
            </div>
          </div>

          <div class="info">
            <div class="product-category">Raket Bulutangkis</div>
            <h1>Aero Pro 88</h1>
            <p class="lead">
              Raket ringan dengan kepala seimbang. Kontrol di depan net, tenaga
              saat smash.
            </p>

            <div class="price-row">
              <div class="price">Rp 1.850.000</div>
              <div class="price-note">
                Harga label. Bisa ditawar langsung di toko.
              </div>
            </div>

            <div class="option-label">
              <span>Ukuran grip: <strong id="variantName">G4</strong></span>
            </div>
            <div
              class="variants"
              id="variants"
              role="group"
              aria-label="Pilih ukuran grip"
            >
              <button
                class="variant-btn"
                aria-pressed="true"
                data-name="G4"
                data-stock="5"
              >
                G4
              </button>
              <button
                class="variant-btn"
                aria-pressed="false"
                data-name="G5"
                data-stock="2"
              >
                G5
              </button>
              <button
                class="variant-btn habis"
                aria-pressed="false"
                data-name="G6"
                data-stock="0"
              >
                G6
              </button>
            </div>

            <div class="stock-status" id="stockStatus" role="status">
              Tersedia, sisa 5
            </div>

            <div class="cta-row">
              <a
                href="https://wa.me/628xxxxxxxxxx?text=Halo%2C%20saya%20mau%20tanya%20Aero%20Pro%2088"
                class="btn-primary"
                >Tanya lewat WhatsApp</a
              >
              <!-- Link lokasi toko diperbaiki -->
              <a href="{{ url('/toko-kami') }}" class="btn-outline">Lihat lokasi toko</a>
            </div>

            <a
              href="https://wa.me/?text=Aero%20Pro%2088%20di%20Champions%20Sports%20Gowa"
              class="share-link"
            >
              <svg
                width="16"
                height="16"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
              >
                <circle cx="18" cy="5" r="3"></circle>
                <circle cx="6" cy="12" r="3"></circle>
                <circle cx="18" cy="19" r="3"></circle>
                <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
              </svg>
              Bagikan ke WhatsApp
            </a>

            <div class="pickup-card ios-glass" id="lokasi">
              <h3>Beli dan bayar di toko</h3>
              <div>
                <h4>Alamat</h4>
                <p>
                  Jl. H. Agus Salim No.16, Bonto Bontoa, Somba Opu, Kabupaten
                  Gowa
                </p>
              </div>
              <p class="muted">
                Stok di halaman ini mengikuti catatan toko. Untuk memastikan,
                tanya dulu lewat WhatsApp sebelum berangkat.
              </p>
            </div>
          </div>
        </div>

        <section class="specs-section" aria-labelledby="specs-title">
          <div class="specs-grid">
            <div>
              <h2 id="specs-title">Spesifikasi</h2>
              <p>
                Data singkat untuk membantu kamu membandingkan sebelum datang.
              </p>
            </div>
            <dl class="specs-list">
              <div class="spec-row">
                <dt>Merek</dt>
                <dd>Contoh Merek</dd>
              </div>
              <div class="spec-row">
                <dt>Berat</dt>
                <dd>4U (83 g)</dd>
              </div>
              <div class="spec-row">
                <dt>Keseimbangan</dt>
                <dd>Head light</dd>
              </div>
              <div class="spec-row">
                <dt>Kekakuan shaft</dt>
                <dd>Medium</dd>
              </div>
              <div class="spec-row">
                <dt>Tarikan senar maksimal</dt>
                <dd>28 lbs</dd>
              </div>
              <div class="spec-row">
                <dt>Paket</dt>
                <dd>Raket dan tas</dd>
              </div>
            </dl>
          </div>
        </section>

        <section class="related" aria-labelledby="related-title">
          <div class="section-header">
            <h2 id="related-title">Produk serupa</h2>
            <!-- Link katalog diperbaiki -->
            <a href="{{ url('/katalog') }}" class="link-arrow">Lihat semua raket ↗</a>
          </div>

          <div class="product-grid">
            <!-- Link detail diperbaiki -->
            <a href="{{ url('/detail-barang') }}" class="product-card">
              <div class="product-badge">Tersedia</div>
              <div class="product-image">
                <img
                  src="https://images.unsplash.com/photo-1613918431703-aa50889e3be9?q=80&w=600&auto=format&fit=crop"
                  alt="Raket Smash Lite"
                />
              </div>
              <div class="product-category">Raket Bulutangkis</div>
              <h3 class="product-title">Smash Lite 70</h3>
              <div class="product-price">Rp 1.350.000</div>
            </a>
            <a href="{{ url('/detail-barang') }}" class="product-card">
              <div class="product-badge sedikit">Tinggal sedikit</div>
              <div class="product-image">
                <img
                  src="https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?q=80&w=600&auto=format&fit=crop"
                  alt="Raket Control X"
                />
              </div>
              <div class="product-category">Raket Bulutangkis</div>
              <h3 class="product-title">Control X 90</h3>
              <div class="product-price">Rp 2.100.000</div>
            </a>
            <a href="{{ url('/detail-barang') }}" class="product-card">
              <div class="product-badge">Tersedia</div>
              <div class="product-image">
                <img
                  src="https://images.unsplash.com/photo-1553062407-98eeb64c6a62?q=80&w=600&auto=format&fit=crop"
                  alt="Tas raket"
                />
              </div>
              <div class="product-category">Aksesori</div>
              <h3 class="product-title">Tas Raket Tour</h3>
              <div class="product-price">Rp 450.000</div>
            </a>
            <a href="{{ url('/detail-barang') }}" class="product-card">
              <div class="product-badge habis">Habis</div>
              <div class="product-image">
                <img
                  src="https://images.unsplash.com/photo-1542291026-7eec264c27ff?q=80&w=600&auto=format&fit=crop"
                  alt="Sepatu Court"
                />
              </div>
              <div class="product-category">Sepatu</div>
              <h3 class="product-title">Court Flow 01</h3>
              <div class="product-price">Rp 890.000</div>
            </a>
          </div>
        </section>
      </div>
    </main>

    <footer>
      <div class="container">
        <div class="footer-bottom">
          <div class="logo" style="font-size: 1.5rem; color: var(--text-main)">
            Champ<span class="logo-dot"></span>ons
          </div>
          <address>
            Champions Sports Gowa, Jl. H. Agus Salim No.16, Somba Opu
          </address>
          <div class="legal-links">
            <!-- Link footer diperbaiki -->
            <a href="{{ url('/toko-kami') }}">Kebijakan privasi</a>
            <a href="{{ url('/toko-kami') }}">Syarat penggunaan</a>
          </div>
        </div>
      </div>
    </footer>

    <!-- Link JS diperbaiki -->
    <script src="{{ asset('assets/js/detail-barang.js') }}"></script>
  </body>
</html>