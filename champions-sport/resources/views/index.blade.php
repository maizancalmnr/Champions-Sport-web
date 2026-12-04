<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}" />
    <title>Champions - Made for the next point</title>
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

    <section class="hero">
      <div class="hero-image-wrapper">
        <img
          src="https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?q=80&w=2070&auto=format&fit=crop"
          alt="Shuttlecock"
        />
      </div>

      <div class="hero-content">
        <div class="hero-subtitle">Built for the game. Made for you.</div>
        <h1>Made for<br />the next point.</h1>
        <p>Exceptional gear. Expert stringing. An edge in every rally.</p>
        <!-- Link tombol hero diperbaiki -->
        <a href="{{ url('/katalog') }}" class="btn-primary">
          Find your edge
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
        <h4>Engineered to fly</h4>
        <p>Precision.<br />In every feather.</p>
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
        <h4>Your game, elevated</h4>
        <p style="font-size: 2rem; font-weight: 500">100%</p>
        <p style="font-size: 0.85rem; color: var(--text-muted)">
          Authentic. Always.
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
        <div class="ticker-item">✦ Authentic performance gear</div>
        <div class="ticker-item">✦ Expert racket stringing</div>
        <div class="ticker-item">✦ In-store pickup available</div>
      </div>
    </section>

    <section class="container">
      <div class="section-header scroll-item">
        <div>
          <div class="section-tag">01 / Find your discipline</div>
          <h2>A game for every ambition.</h2>
        </div>
        <!-- Link explore diperbaiki -->
        <a href="{{ url('/katalog') }}" class="link-arrow">Explore all sports ↗</a>
      </div>

      <div class="category-grid scroll-group">
        <!-- Link kategori diperbaiki -->
        <a href="{{ url('/katalog') }}?kategori={{ urlencode('Raket') }}" class="category-card scroll-item">
          <img
            src="https://images.unsplash.com/photo-1613918431703-aa50889e3be9?q=80&w=800&auto=format&fit=crop"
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
            <p>Rackets, shuttles & store</p>
          </div>
        </a>
       <a href="{{ url('/katalog') }}?kategori={{ urlencode('Sepatu') }}" class="category-card scroll-item">
          <img
            src="https://images.unsplash.com/photo-1542291026-7eec264c27ff?q=80&w=800&auto=format&fit=crop"
            alt="Shoes"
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
            <h3>Shoes</h3>
            <p>Made to move</p>
          </div>
        </a>
        <a href="{{ url('/katalog') }}?kategori={{ urlencode('Pakaian') }}" class="category-card scroll-item">
          <img
            src="https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?q=80&w=800&auto=format&fit=crop"
            alt="Apparel"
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
            <h3>Apparel</h3>
            <p>Performance, refined</p>
          </div>
        </a>
        <a href="{{ url('/katalog') }}?kategori={{ urlencode('Pakaian') }}" class="category-card scroll-item">
          <img
            src="https://images.unsplash.com/photo-1553062407-98eeb64c6a62?q=80&w=800&auto=format&fit=crop"
            alt="Accessories"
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
            <h3>Accessories</h3>
            <p>Grip, bags, essentials</p>
          </div>
        </a>
        <a href="{{ url('/katalog') }}?kategori={{ urlencode('Olahraga lainnya') }}" class="category-card scroll-item">
          <img
            src="https://images.unsplash.com/photo-1519861531473-9200262188bf?q=80&w=800&auto=format&fit=crop"
            alt="Other sports"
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
            <h3>Other sports</h3>
            <p>Beyond the court</p>
          </div>
        </a>
      </div>
    </section>

    <section class="container">
      <div class="section-header scroll-item">
        <div>
          <div class="section-tag">02 / The Champions Edit</div>
          <h2>Exceptional by design.</h2>
          <p>Considered gear. Uncompromising performance.</p>
        </div>
        <!-- Link shop all diperbaiki -->
        <a
          href="{{ url('/katalog') }}"
          class="btn-outline"
          style="padding: 0.75rem 1.5rem"
          >Shop all products ↗</a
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
            src="https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?q=80&w=1000&auto=format&fit=crop"
            alt="Stringing Machine"
          />
        </div>
        <div class="split-content scroll-item">
          <div class="section-tag">03 / The Stringing Studio</div>
          <h2>Your tension.<br />Your advantage.</h2>
          <p>
            A fresh feel. A sharper response. Fine-tune your racket with expert
            stringing, tailored to the way you play.
          </p>

          <div class="steps">
            <div class="step"><span>01</span> Choose your string</div>
            <div class="step"><span>02</span> Set your tension</div>
            <div class="step"><span>03</span> Own the court</div>
          </div>

          <div class="btn-group">
            <!-- Link senar diperbaiki -->
            <a href="{{ url('/senar') }}" class="btn-primary">
              Explore stringing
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
              >Professional care. Personal feel.</span
            >
          </div>
        </div>
      </div>
    </section>

    <section class="container">
      <div class="split-section scroll-group">
        <div class="split-content scroll-item">
          <div class="section-tag">04 / More than a sports store</div>
          <h2>Good gear.<br />Great company.</h2>
          <p>
            Come for the gear. Stay for the game. Discover your next favourite
            racket with people who know the difference.
          </p>

          <div class="store-tags">
            <span class="store-tag">Expert advice</span>
            <span class="store-tag">Try before you buy</span>
            <span class="store-tag">Stringing in store</span>
          </div>

          <div class="store-details">
            <div>
              <h4>Find us</h4>
              <p>
                Jl. H. Agus Salim No.16, Bonto Bontoa, Somba Opu,<br />Kabupaten
                Gowa
              </p>
            </div>
            <div>
              <h4>Opening hours</h4>
              <p>Mon-Sat: 10am-8pm<br />Sunday: 11am-6pm</p>
            </div>
          </div>

          <!-- Link toko diperbaiki -->
          <a href="{{ url('/toko-kami') }}" class="btn-outline">
            Visit our store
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
            src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?q=80&w=1000&auto=format&fit=crop"
            alt="Store Interior"
          />
        </div>
      </div>
    </section>

    <footer class="container">
      <div class="footer-top scroll-item">
        <div>
          <h2>Keep your game one step ahead.</h2>
          <p
            style="
              color: var(--text-muted);
              font-size: 0.9rem;
              margin-top: 0.5rem;
            "
          >
            New drops, expert advice, and a little competitive advantage.
          </p>
        </div>
        <!-- Link login diperbaiki -->
        <a href="{{ url('/login') }}" class="btn-primary">Join the club ↗</a>
      </div>

      <div class="footer-grid">
        <div class="footer-col"></div>
        <div class="footer-col">
          <h4>Explore</h4>
          <ul>
            <li><a href="{{ url('/katalog') }}">Shop all gear</a></li>
            <li><a href="{{ url('/senar') }}">Stringing service</a></li>
            <li><a href="{{ url('/toko-kami') }}">Our store</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h4>Need a hand?</h4>
          <ul>
            <li><a href="{{ url('/toko-kami') }}">Shipping &amp; returns</a></li>
            <li><a href="{{ url('/katalog') }}">Product care</a></li>
            <li><a href="{{ url('/toko-kami') }}">Contact us</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h4>Let's talk</h4>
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
          © 2026 Champions Sports. All rights reserved.
        </div>
        <div class="legal-links">
          <a href="{{ url('/toko-kami') }}">Privacy policy</a>
          <a href="{{ url('/toko-kami') }}">Terms of use</a>
        </div>
      </div>
    </footer>
    <!-- Link JS diperbaiki -->
    <script src="{{ asset('assets/js/index.js') }}"></script>
  </body>
</html>