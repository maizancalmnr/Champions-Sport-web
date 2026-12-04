<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $produk->name }} - Champions Sports Gowa</title>
    <meta
      name="description"
      content="{{ $produk->description ? Str::limit(strip_tags($produk->description), 150) : 'Cek stok dan harga ' . $produk->name . ' di Champions Sports Gowa.' }}"
    />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/detail-barang.css') }}" />
  </head>
  <body>
    <header>
      <div class="nav-container ios-glass">
        <a href="{{ url('/') }}" class="logo"
          >Champ<span class="logo-dot"></span>ons</a
        >
        <nav class="nav-links" aria-label="Navigasi utama">
          <a href="{{ url('/') }}">Beranda</a>
          <a href="{{ url('/katalog') }}" aria-current="page">Katalog</a>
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

    @php
      $stokAwal = $varianAktif->first() ? (int) $varianAktif->first()->stock : 0;
      if ($stokAwal === 0) {
          $state = 'habis';
          $teksStok = 'Habis. Tanya dulu apakah bisa dipesan.';
          $badge = 'Habis';
      } elseif ($stokAwal <= 3) {
          $state = 'sedikit';
          $teksStok = 'Tinggal sedikit, sisa ' . $stokAwal;
          $badge = 'Tinggal sedikit';
      } else {
          $state = '';
          $teksStok = 'Tersedia, sisa ' . $stokAwal;
          $badge = 'Tersedia';
      }
      $jenisLabel = [
          'barang' => 'Barang',
          'paket'  => 'Paket',
          'jasa'   => 'Jasa',
      ][$produk->type] ?? ucfirst((string) $produk->type);
      $waText    = urlencode('Halo, saya mau tanya ' . $produk->name);
      $shareText = urlencode($produk->name . ' di Champions Sports Gowa — ' . url('/detail-barang?id=' . $produk->id));
    @endphp

    <main>
      <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="{{ url('/') }}">Beranda</a><span>/</span>
          <a href="{{ url('/katalog') }}">Katalog</a><span>/</span>
          <a href="{{ url('/katalog') }}">{{ $kategoriNama }}</a><span>/</span>
          <span aria-current="page">{{ $produk->name }}</span>
        </nav>

        <div class="detail">
          <div class="gallery">
            <div class="gallery-main">
              @if ($gambarUrl)
                <img id="mainImage" src="{{ $gambarUrl }}" alt="{{ $produk->name }}" />
              @else
                <div id="mainImage" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.3);font-size:.9rem;">
                  Tanpa foto
                </div>
              @endif
              <div class="gallery-badge ios-glass {{ $state }}" id="galleryBadge">{{ $badge }}</div>
            </div>
          </div>

          <div class="info">
            <div class="product-category">{{ $kategoriNama }}</div>
            <h1>{{ $produk->name }}</h1>
            <p class="lead">
              {{ $produk->description ?: 'Belum ada deskripsi untuk produk ini.' }}
            </p>

            <div class="price-row">
              <div class="price">Rp {{ number_format($produk->base_price, 0, ',', '.') }}</div>
              <div class="price-note">Harga label. Bisa ditawar langsung di toko.</div>
            </div>

            @if ($varianAktif->count() > 1)
              <div class="option-label">
                <span>Pilih varian: <strong id="variantName">{{ $varianAktif->first()->name }}</strong></span>
              </div>
              <div class="variants" id="variants" role="group" aria-label="Pilih varian">
                @foreach ($varianAktif as $v)
                  <button
                    class="variant-btn {{ (int) $v->stock === 0 ? 'habis' : '' }}"
                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                    data-name="{{ $v->name }}"
                    data-stock="{{ (int) $v->stock }}"
                  >{{ $v->name }}</button>
                @endforeach
              </div>
            @endif

            <div class="stock-status {{ $state }}" id="stockStatus" role="status">{{ $teksStok }}</div>

            <div class="cta-row">
              <a
                href="https://wa.me/6285234563169?text={{ $waText }}"
                class="btn-primary"
                >Tanya lewat WhatsApp</a
              >
              <a href="{{ url('/katalog') }}" class="btn-outline">Kembali ke katalog</a>
            </div>

            <a
              href="https://wa.me/?text={{ $shareText }}"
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
              <p>Data singkat untuk membantu kamu membandingkan sebelum datang.</p>
            </div>
            <dl class="specs-list">
              <div class="spec-row">
                <dt>Kategori</dt>
                <dd>{{ $kategoriNama }}</dd>
              </div>
              <div class="spec-row">
                <dt>Jenis</dt>
                <dd>{{ $jenisLabel }}</dd>
              </div>
              <div class="spec-row">
                <dt>Harga label</dt>
                <dd>Rp {{ number_format($produk->base_price, 0, ',', '.') }}</dd>
              </div>
              @if ($varianAktif->count() > 1)
                @foreach ($varianAktif as $v)
                  <div class="spec-row">
                    <dt>Stok {{ $v->name }}</dt>
                    <dd>{{ (int) $v->stock }}</dd>
                  </div>
                @endforeach
              @else
                <div class="spec-row">
                  <dt>Stok tersedia</dt>
                  <dd>{{ $stokTotal }}</dd>
                </div>
              @endif
            </dl>
          </div>
        </section>

        @if (count($relatedData) > 0)
          <section class="related" aria-labelledby="related-title">
            <div class="section-header">
              <h2 id="related-title">Produk serupa</h2>
              <a href="{{ url('/katalog') }}" class="link-arrow">Lihat semua produk ↗</a>
            </div>

            <div class="product-grid">
              @foreach ($relatedData as $r)
                @php
                  $st  = $r['stok'] == 0 ? 'habis' : ($r['stok'] <= 3 ? 'sedikit' : '');
                  $lbl = $r['stok'] == 0 ? 'Habis' : ($r['stok'] <= 3 ? 'Tinggal sedikit' : 'Tersedia');
                @endphp
                <a href="{{ url('/detail-barang?id=' . $r['id']) }}" class="product-card">
                  <div class="product-badge {{ $st }}">{{ $lbl }}</div>
                  <div class="product-image">
                    @if ($r['img'])
                      <img src="{{ $r['img'] }}" alt="{{ $r['nama'] }}" loading="lazy" />
                    @else
                      <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.3);font-size:.75rem;">Tanpa foto</div>
                    @endif
                  </div>
                  <div class="product-category">{{ $r['kat'] }}</div>
                  <h3 class="product-title">{{ $r['nama'] }}</h3>
                  <div class="product-price">Rp {{ number_format($r['harga'], 0, ',', '.') }}</div>
                </a>
              @endforeach
            </div>
          </section>
        @endif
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
            <a href="{{ url('/toko-kami') }}">Kebijakan privasi</a>
            <a href="{{ url('/toko-kami') }}">Syarat penggunaan</a>
          </div>
        </div>
      </div>
    </footer>

    <script src="{{ asset('assets/js/detail-barang.js') }}"></script>
  </body>
</html>