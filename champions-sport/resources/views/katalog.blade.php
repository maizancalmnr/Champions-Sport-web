<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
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
        <a href="{{ url('/') }}" class="logo"
          >Champ<span class="logo-dot"></span>ons</a
        >
        <!-- NAVBAR DIPERBAIKI -->
        <nav class="nav-links" aria-label="Navigasi utama">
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
          <a href="{{ url('/login') }}" class="login-btn">Masuk</a>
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
            <button class="filter-btn" aria-pressed="false" data-cat="Raket">
              Raket
            </button>
            <button
              class="filter-btn"
              aria-pressed="false"
              data-cat="Senar & grip"
            >
              Senar & grip
            </button>
            <button class="filter-btn" aria-pressed="false" data-cat="Sepatu">
              Sepatu
            </button>
            <button class="filter-btn" aria-pressed="false" data-cat="Pakaian">
              Pakaian
            </button>
            <button
              class="filter-btn"
              aria-pressed="false"
              data-cat="Tas & aksesori"
            >
              Tas & aksesori
            </button>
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

        <!-- LOOPING PRODUK DARI DATABASE -->
        <div class="product-grid" id="grid">
            @foreach($products as $product)
                <article class="product-card ios-glass">
                    <div style="height: 150px; background: rgba(255,255,255,0.05); display: flex; align-items: center; justify-content: center; border-radius: 12px; margin-bottom: 12px;">
                        <span style="color: rgba(255,255,255,0.3); font-size: 0.8rem;">Gambar Produk</span>
                    </div>
                    
                    <div class="product-info">
                        <span style="font-size: 0.75rem; color: #60a5fa; text-transform: uppercase; letter-spacing: 1px;">{{ $product->category->name }}</span>
                        <h3 style="font-size: 1.1rem; margin: 4px 0; font-weight: 600;">{{ $product->name }}</h3>
                        
                        <p style="color: #34d399; font-weight: 700; font-size: 1rem; margin-top: 8px;">
                            Rp {{ number_format($product->base_price, 0, ',', '.') }}
                        </p>

                        @php
                            $totalStok = $product->variants->sum('stock');
                        @endphp
                        
                        <div style="margin-top: 12px;">
                            @if($totalStok > 5)
                                <span style="background: rgba(34, 197, 94, 0.15); color: #4ade80; padding: 4px 10px; border-radius: 99px; font-size: 0.75rem; font-weight: 500;">Tersedia</span>
                            @elseif($totalStok > 0)
                                <span style="background: rgba(234, 179, 8, 0.15); color: #facc15; padding: 4px 10px; border-radius: 99px; font-size: 0.75rem; font-weight: 500;">Tinggal Sedikit</span>
                            @else
                                <span style="background: rgba(239, 68, 68, 0.15); color: #f87171; padding: 4px 10px; border-radius: 99px; font-size: 0.75rem; font-weight: 500;">Habis</span>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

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
          <a href="https://wa.me/628xxxxxxxxxx" class="btn-primary"
            >Tanya lewat WhatsApp</a
          >
        </div>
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
          <!-- FOOTER DIPERBAIKI -->
          <div class="legal-links">
            <a href="{{ url('/toko-kami') }}">Kebijakan privasi</a>
            <a href="{{ url('/toko-kami') }}">Syarat penggunaan</a>
          </div>
        </div>
      </div>
    </footer>

    <script src="{{ asset('assets/js/katalog.js') }}"></script>
  </body>
</html>