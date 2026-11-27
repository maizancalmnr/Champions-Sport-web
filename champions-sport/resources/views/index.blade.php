<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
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
        <a href="{{ url('/') }}" class="logo"
          >Champ<span class="logo-dot"></span>ons</a
        >
        <nav class="nav-links">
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
        <a href="{{ url('/katalog') }}" class="category-card scroll-item">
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
        <a href="{{ url('/katalog') }}" class="category-card scroll-item">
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
        <a href="{{ url('/katalog') }}" class="category-card scroll-item">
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
        <a href="{{ url('/katalog') }}" class="category-card scroll-item">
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
        <a href="{{ url('/katalog') }}" class="category-card scroll-item">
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

      <div class="filters scroll-item">
        <button class="filter-btn active">All gear</button>
        <button class="filter-btn">Rackets</button>
        <button class="filter-btn">Footwear</button>
        <button class="filter-btn">Apparel</button>
      </div>

      <div class="product-grid scroll-group">
        <!-- Link produk diperbaiki ke detail-barang -->
        <a href="{{ url('/detail-barang') }}" class="product-card scroll-item">
          <div class="product-badge">In Stock</div>
          <button class="favorite-btn" aria-label="Simpan ke favorit">
            <svg
              width="20"
              height="20"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path
                d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"
              ></path>
            </svg>
          </button>
          <div class="product-image">
            <img
              src="https://images.unsplash.com/photo-1613918431703-aa50889e3be9?q=80&w=600&auto=format&fit=crop"
              alt="Racket"
            />
          </div>
          <div class="product-info">
            <div class="product-category">Badminton Racket</div>
            <h3 class="product-title">Aero Pro 88</h3>
            <p class="product-desc">Control. Meet power.</p>
            <div class="product-bottom">
              <div class="product-price">Rp 189.000</div>
              <span class="add-btn">+</span>
            </div>
          </div>
        </a>

        <a href="{{ url('/detail-barang') }}" class="product-card scroll-item">
          <div class="product-badge" style="color: #ffaa00">
            Low Stock - 3 left
          </div>
          <button class="favorite-btn" aria-label="Simpan ke favorit">
            <svg
              width="20"
              height="20"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path
                d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"
              ></path>
            </svg>
          </button>
          <div class="product-image">
            <img
              src="https://images.unsplash.com/photo-1542291026-7eec264c27ff?q=80&w=600&auto=format&fit=crop"
              alt="Shoes"
            />
          </div>
          <div class="product-info">
            <div class="product-category">Performance Footwear</div>
            <h3 class="product-title">Court Flow 01</h3>
            <p class="product-desc">Light on your feet.</p>
            <div class="product-bottom">
              <div class="product-price">Rp 129.000</div>
              <span class="add-btn">+</span>
            </div>
          </div>
        </a>

        <a href="{{ url('/detail-barang') }}" class="product-card scroll-item">
          <div class="product-badge">In Stock</div>
          <button class="favorite-btn" aria-label="Simpan ke favorit">
            <svg
              width="20"
              height="20"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path
                d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"
              ></path>
            </svg>
          </button>
          <div class="product-image">
            <img
              src="https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?q=80&w=600&auto=format&fit=crop"
              alt="T-shirt"
            />
          </div>
          <div class="product-info">
            <div class="product-category">Technical Apparel</div>
            <h3 class="product-title">Motion Essential Tee</h3>
            <p class="product-desc">Built for every session.</p>
            <div class="product-bottom">
              <div class="product-price">Rp 45.000</div>
              <span class="add-btn">+</span>
            </div>
          </div>
        </a>

        <a href="{{ url('/detail-barang') }}" class="product-card scroll-item">
          <div class="product-badge out-of-stock">Out of Stock</div>
          <button class="favorite-btn" aria-label="Simpan ke favorit">
            <svg
              width="20"
              height="20"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
            >
              <path
                d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"
              ></path>
            </svg>
          </button>
          <div class="product-image">
            <img
              src="https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?q=80&w=600&auto=format&fit=crop"
              alt="Shuttlecock"
            />
          </div>
          <div class="product-info">
            <div class="product-category">Tournament Shuttlecocks</div>
            <h3 class="product-title">Feather Pro 12</h3>
            <p class="product-desc">Consistency in flight.</p>
            <div class="product-bottom">
              <div class="product-price">Rp 32.000</div>
              <span class="notify-btn">Notify me</span>
            </div>
          </div>
        </a>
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
          <p>+62 8xx xxxx xxxx</p>
          <p>
            Jl. H. Agus Salim No.16, Bonto Bontoa, Somba Opu, Kabupaten Gowa
          </p>
        </div>
      </div>

      <div class="footer-bottom">
        <div class="logo" style="font-size: 1.5rem">
          Champ<span class="logo-dot"></span>ons
        </div>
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