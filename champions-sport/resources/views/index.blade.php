<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}" />
    <title>Champions Sports Gowa | Badminton Gear &amp; Stringing</title>
    <meta
      name="description"
      content="Toko perlengkapan badminton di Gowa. Raket, kok, sepatu, pakaian, dan jasa pasang senar raket."
    />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <!-- Link CSS diperbaiki -->
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/index.css') }}" />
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
        <nav class="nav-links">
          <a href="{{ url('/') }}" aria-current="page">Beranda</a>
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

    @if (session('error'))
      <div class="flash-alert ios-glass" role="alert">
        {{ session('error') }}
      </div>
    @endif

    <section class="hero" lang="en">
      <div class="hero-image-wrapper">
        <img
          src="https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?q=80&w=2070&auto=format&fit=crop"
          alt="Shuttlecock"
        />
      </div>

      <div class="hero-content">
        <div class="hero-subtitle">Badminton gear and racket stringing in Gowa.</div>
        <h1>Made for<br />the next <span class="hero-accent">point</span>.</h1>
        <p>Original gear and in-store racket stringing, all in one place.</p>
        <!-- Link tombol hero diperbaiki -->
        <a href="{{ url('/katalog') }}" class="btn-primary">
          Shop the collection
          <svg
            width="16"
            height="16"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
          >
            <line x1="7" y1="17" x2="17" y2="7"></line>
            <polyline points="7 7 17 7 17 17"></polyline>
          </svg>
        </a>
      </div>

      <div class="floating-card left ios-glass">
        <h4>Shuttlecocks</h4>
        <p>Feather and nylon, in stock.</p>
        <svg
          class="arrow-icon"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
        >
          <line x1="7" y1="17" x2="17" y2="7"></line>
          <polyline points="7 7 17 7 17 17"></polyline>
        </svg>
      </div>

      <div class="floating-card right ios-glass">
        <h4>Genuine products</h4>
        <p style="font-size: 2rem; font-weight: 500">100%</p>
        <p style="font-size: 0.85rem; color: var(--text-muted)">
          Every item is original.
        </p>
        <svg
          class="arrow-icon"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
        >
          <line x1="7" y1="17" x2="17" y2="7"></line>
          <polyline points="7 7 17 7 17 17"></polyline>
        </svg>
      </div>

      <div class="ticker-bar ios-glass">
        <div class="ticker-item">✦ Original gear</div>
        <div class="ticker-item">✦ Racket stringing</div>
        <div class="ticker-item">✦ Pickup in store</div>
      </div>
    </section>

    <section class="container">
      <div class="section-header scroll-item">
        <div>
          <div class="section-tag">01 / Pilih kebutuhanmu</div>
          <h2>Apa pun kebutuhanmu di lapangan.</h2>
        </div>
        <!-- Link explore diperbaiki -->
        <a href="{{ url('/katalog') }}" class="link-arrow">Lihat semua olahraga ↗</a>
      </div>

      <div class="category-grid scroll-group">
        <!-- Link kategori diperbaiki -->
        <a href="{{ url('/katalog') }}?kategori={{ urlencode('Raket') }}" class="category-card scroll-item">
          <img
            src="{{ asset('assets/img/disiplin/badminton.jpg') }}"
            alt="Badminton"
          />
          <svg
            class="arrow"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
          >
            <line x1="7" y1="17" x2="17" y2="7"></line>
            <polyline points="7 7 17 7 17 17"></polyline>
          </svg>
          <div class="category-card-content">
            <h3>Badminton</h3>
            <p>Raket, shuttlecock, dan lainnya</p>
          </div>
        </a>
       <a href="{{ url('/katalog') }}?kategori={{ urlencode('Sepatu') }}" class="category-card scroll-item">
          <img
            src="{{ asset('assets/img/disiplin/shoes.jpg') }}"
            alt="Sepatu"
          />
          <svg
            class="arrow"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
          >
            <line x1="7" y1="17" x2="17" y2="7"></line>
            <polyline points="7 7 17 7 17 17"></polyline>
          </svg>
          <div class="category-card-content">
            <h3>Sepatu</h3>
            <p>Sepatu badminton, futsal dan lainnya</p>
          </div>
        </a>
        <a href="{{ url('/katalog') }}?kategori={{ urlencode('Pakaian') }}" class="category-card scroll-item">
          <img
            src="{{ asset('assets/img/disiplin/apparel.jpg') }}"
            alt="Pakaian"
          />
          <svg
            class="arrow"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
          >
            <line x1="7" y1="17" x2="17" y2="7"></line>
            <polyline points="7 7 17 7 17 17"></polyline>
          </svg>
          <div class="category-card-content">
            <h3>Pakaian</h3>
            <p>jersey, celana, jacket dan lainnya</p>
          </div>
        </a>
        <a href="{{ url('/katalog') }}?kategori={{ urlencode('Tas & aksesori') }}" class="category-card scroll-item">
          <img
            src="{{ asset('assets/img/disiplin/accessories.jpg') }}"
            alt="Aksesori"
          />
          <svg
            class="arrow"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
          >
            <line x1="7" y1="17" x2="17" y2="7"></line>
            <polyline points="7 7 17 7 17 17"></polyline>
          </svg>
          <div class="category-card-content">
            <h3>Aksesori</h3>
            <p>Grip, tas, dan aksesori lainnya</p>
          </div>
        </a>
        <a href="{{ url('/katalog') }}?kategori={{ urlencode('Olahraga lainnya') }}" class="category-card scroll-item">
          <img
            src="{{ asset('assets/img/disiplin/other-sports.jpg') }}"
            alt="Olahraga lain"
          />
          <svg
            class="arrow"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
          >
            <line x1="7" y1="17" x2="17" y2="7"></line>
            <polyline points="7 7 17 7 17 17"></polyline>
          </svg>
          <div class="category-card-content">
            <h3>Olahraga lain</h3>
            <p>Selain badminton</p>
          </div>
        </a>
      </div>
    </section>

    <section class="container">
      <div class="section-header scroll-item">
        <div>
          <div class="section-tag">02 / Pilihan Champions</div>
          <h2>Dipilih dengan teliti.</h2>
          <p>Perlengkapan untuk permainan yang serius.</p>
        </div>
        <!-- Link shop all diperbaiki -->
        <a
          href="{{ url('/katalog') }}"
          class="btn-outline"
          style="padding: 0.75rem 1.5rem"
          >Lihat semua produk ↗</a
        >
      </div>

            <div class="product-grid scroll-group">
        @forelse ($berandaData as $p)
          @php
            $st  = $p['stok'] == 0 ? 'habis' : ($p['stok'] <= 3 ? 'sedikit' : '');
            $lbl = $p['stok'] == 0 ? 'Habis' : ($p['stok'] <= 3 ? 'sisa ' . $p['stok'] : 'Tersedia');
          @endphp
          <a href="{{ url('/detail-barang?id=' . $p['id']) }}" class="product-card scroll-item">
            <div class="product-badge {{ $st === 'habis' ? 'out-of-stock' : '' }}" @if ($st === 'sedikit') style="color: #ffaa00" @endif>
              {{ $lbl }}
            </div>
            <div class="product-image">
              @if ($p['img'])
                <img src="{{ $p['img'] }}" alt="{{ $p['nama'] }}" loading="lazy" />
              @else
                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.3);font-size:.75rem;">Tanpa foto</div>
              @endif
            </div>
            <div class="product-info">
              <div class="product-category">{{ $p['kat'] }}</div>
              <h3 class="product-title">{{ $p['nama'] }}</h3>
              <p class="product-desc">{{ \Illuminate\Support\Str::limit(strip_tags($p['desc']), 40) }}</p>
              <div class="product-bottom">
                <div class="product-price">Rp {{ number_format($p['harga'], 0, ',', '.') }}</div>
                @if ($p['stok'] == 0)
                  <span class="notify-btn">Tanya stok</span>
                @else
                  <span class="add-btn">+</span>
                @endif
              </div>
            </div>
          </a>
        @empty
          <p style="color: var(--text-muted)">Belum ada produk yang ditampilkan.</p>
        @endforelse
      </div>
    </section>

    <section class="container">
      <div class="split-section scroll-group">
        <div class="split-image scroll-item">
          <img
            src="{{ asset('assets/img/stringing-studio.jpg') }}"
            alt="Mesin pasang senar"
          />
        </div>
        <div class="split-content scroll-item">
          <div class="section-tag">03 / Pasang senar</div>
          <h2>Tarikanmu,<br />keunggulanmu.</h2>
          <p>
            Senar baru membuat pukulan terasa lebih segar dan responsif. Pasang
            senar raketmu sesuai gaya mainmu, dikerjakan oleh ahlinya.
          </p>

          <div class="steps">
            <div class="step"><span>01</span> Pilih senar</div>
            <div class="step"><span>02</span> Tentukan tarikan</div>
            <div class="step"><span>03</span> Kembali ke lapangan</div>
          </div>

          <div class="btn-group">
            <!-- Link senar diperbaiki -->
            <a href="{{ url('/senar') }}" class="btn-primary">
              Lihat layanan 
              <svg
                width="16"
                height="16"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
              >
                <line x1="7" y1="17" x2="17" y2="7"></line>
                <polyline points="7 7 17 7 17 17"></polyline>
              </svg>
            </a>
            <span style="font-size: 0.85rem; color: var(--text-muted)"
              >Dikerjakan profesional, disesuaikan denganmu.</span
            >
          </div>
        </div>
      </div>
    </section>

    <section class="container">
      <div class="split-section scroll-group">
        <div class="split-content scroll-item">
          <div class="section-tag">04 / Lebih dari sekadar toko olahraga</div>
          <h2>Barang bagus,<br />dan autentik.</h2>
          <p>
            Datang untuk cari perlengkapan, betah untuk ngobrol soal main.
            Temukan raket favoritmu berikutnya bersama orang yang paham bedanya.
          </p>

          <div class="store-tags">
            <span class="store-tag">Saran dari ahlinya</span>
            <span class="store-tag">Boleh dicoba dulu</span>
            <span class="store-tag">Pasang senar di tempat</span>
          </div>

          <div class="store-details">
            <div>
              <h4>Alamat</h4>
              <p>
                Jl. H. Agus Salim No.16, Bonto Bontoa, Somba Opu,<br />Kabupaten
                Gowa
              </p>
            </div>
            <div>
              <h4>Jam buka</h4>
              <p>Senin sampai Sabtu: 10.00 sampai 20.00<br />Minggu: 11.00 sampai 18.00</p>
            </div>
          </div>

          <!-- Link toko diperbaiki -->
          <a href="{{ url('/toko-kami') }}" class="btn-outline">
            Datang ke toko
            <svg
              width="16"
              height="16"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <line x1="7" y1="17" x2="17" y2="7"></line>
              <polyline points="7 7 17 7 17 17"></polyline>
            </svg>
          </a>
        </div>
        <div class="split-image scroll-item" style="aspect-ratio: 4/3">
          <img
            src="{{ asset('assets/img/tentang-toko.jpg') }}"
            alt="Bagian dalam toko"
          />
        </div>
      </div>
    </section>

    <footer class="container">
      <div class="footer-top scroll-item">
        <div>
          <h2>Tetap selangkah di depan.</h2>
          <p
            style="
              color: var(--text-muted);
              font-size: 0.9rem;
              margin-top: 0.5rem;
            "
          >
            Info barang baru dan saran dari ahlinya.
          </p>
        </div>
        <!-- Link login diperbaiki -->
        <a href="{{ url('/login') }}" class="btn-primary">bergabung ↗</a>
      </div>

      <div class="footer-grid">
        <div class="footer-col"></div>
        <div class="footer-col">
          <h4>Jelajahi</h4>
          <ul>
            <li><a href="{{ url('/katalog') }}">Semua perlengkapan</a></li>
            <li><a href="{{ url('/senar') }}">Layanan pasang senar</a></li>
            <li><a href="{{ url('/toko-kami') }}">Toko kami</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h4>Butuh bantuan?</h4>
          <ul>
            <li><a href="{{ url('/toko-kami') }}">Hubungi kami</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h4>Kontak</h4>
          <p>hello@championsports.example</p>
          <p>+62 8523 4563 196</p>
          <p>
            Jl. H. Agus Salim No.16, Bonto Bontoa, Somba Opu, Kabupaten Gowa
          </p>
        </div>
      </div>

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
        <div style="font-size: 0.8rem">
          © 2026 Champions Sports. Hak cipta dilindungi.
        </div>
      </div>
    </footer>
    <!-- Link JS diperbaiki -->
    <script src="{{ asset('assets/js/index.js') }}"></script>
  </body>
</html>