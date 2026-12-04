<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}" />
    <title>Pasang Senar - Champions Sports Gowa</title>
    <meta
      name="description"
      content="Layanan pasang senar bulutangkis profesional di Champions Sports Gowa. Pilih senar, atur tarikan, selesai di hari yang sama."
    />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <!-- Link CSS diperbaiki -->
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/senar.css') }}" />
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
          <a href="{{ url('/senar') }}" aria-current="page">Pasang senar</a>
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

    <main>
      <section class="hero">
        <div class="hero-bg">
          <img
            src="https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?q=80&w=2000&auto=format&fit=crop"
            alt=""
          />
        </div>
        <div class="container">
          <div class="hero-inner">
            <div class="hero-subtitle">Layanan pasang senar</div>
            <h1>Senar baru.<br />Rally yang lebih tajam.</h1>
            <p>
              Dikerjakan sendiri oleh pemilik toko dengan mesin tarik
              elektronik. Selesai di hari yang sama, tarikan konsisten, siap
              dipakai bertanding.
            </p>
            <div class="hero-actions">
              <a
                href="https://wa.me/6285234563169?text=Halo%2C%20saya%20mau%20pasang%20senar"
                class="btn-primary"
              >
                Booking lewat WhatsApp
                <svg viewBox="0 0 24 24">
                  <line x1="7" y1="17" x2="17" y2="7"></line>
                  <polyline points="7 7 17 7 17 17"></polyline>
                </svg>
              </a>
              <a href="#tarikan" class="btn-outline">Lihat pilihan tarikan</a>
            </div>
          </div>
        </div>
      </section>

      <section
        class="container"
        style="
          padding-bottom: 80px;
          border-bottom: 1px solid var(--border-color);
          margin-bottom: 0;
        "
      >
        <div class="info-strip">
          <div class="info-cell ios-glass">
            <div class="lbl">Waktu pengerjaan</div>
            <div class="val">± 30 menit</div>
            <div class="note">Per raket, selesai hari itu</div>
          </div>
          <div class="info-cell ios-glass">
            <div class="lbl">Range tarikan</div>
            <div class="val">18–32 lbs</div>
            <div class="note">Sesuai kemampuan raket</div>
          </div>
          <div class="info-cell ios-glass">
            <div class="lbl">Biaya jasa</div>
            <div class="val">Rp 30.000</div>
            <div class="note">Belum termasuk senar</div>
          </div>
          <div class="info-cell ios-glass">
            <div class="lbl">Mesin</div>
            <div class="val">Elektronik</div>
            <div class="note">Tarikan presisi &amp; konsisten</div>
          </div>
        </div>
      </section>

      <section class="block" id="cek-pesanan">
        <div class="container">
          <div class="section-header">
            <div class="section-tag">01 / Cek pesanan</div>
            <h2>Cek status pesanan senar Anda</h2>
            <p>
              Masukkan nomor HP yang dipakai saat menitip raket. Status di sini
              mengikuti catatan terbaru dari toko.
            </p>
          </div>

          <div class="cek-card ios-glass">
            @auth
              <form
                id="formCekSenar"
                class="cek-form"
                action="{{ route('senar.cek') }}"
                method="post"
                data-login-url="{{ route('senar.masuk') }}"
                novalidate
              >
                @csrf
                <label for="cekHp">Nomor HP</label>
                <div class="cek-row">
                  <input
                    type="tel"
                    id="cekHp"
                    name="hp"
                    inputmode="numeric"
                    autocomplete="tel"
                    maxlength="20"
                    placeholder="08xxxxxxxxxx"
                    value="{{ auth()->user()->phone ?? '' }}"
                    required
                  />
                  <button type="submit" class="btn-primary cek-submit" id="cekTombol">
                    Cek pesanan
                  </button>
                </div>
                <p class="cek-hint">
                  Bisa pakai format 0812…, +62812…, atau 62812….
                </p>
                <div class="cek-aksi">
                  <button type="button" class="btn-outline cek-ulang" id="cekUlang" hidden>
                    Cek ulang
                  </button>
                </div>
              </form>
            @else
              <div class="cek-guest">
                <label for="cekHpGuest">Nomor HP</label>
                <div class="cek-row">
                  <input
                    type="tel"
                    id="cekHpGuest"
                    inputmode="numeric"
                    placeholder="Login dulu untuk mengisi nomor"
                    disabled
                  />
                  <a href="{{ route('senar.masuk') }}" class="btn-primary cek-submit">
                    Login untuk mengecek
                  </a>
                </div>
                <p class="cek-hint">
                  Masuk dulu supaya status pesananmu bisa ditampilkan.
                </p>
              </div>
            @endauth

            <div id="cekHasil" class="cek-hasil" aria-live="polite"></div>
          </div>
        </div>
      </section>

      <section class="block" id="tarikan">
        <div class="container">
          <div class="section-header">
            <div class="section-tag">02 / Tarikan</div>
            <h2>Berapa lbs yang pas?</h2>
            <p>
              Belum yakin? Kami bantu pilih berdasarkan level dan gaya bermain.
              Range di bawah ini panduan umum.
            </p>
          </div>
          <div class="range-list">
            <div class="range-card ios-glass">
              <div class="tag">Pemula</div>
              <div class="lbs">20–24 lbs</div>
              <div class="untuk">
                Lebih mudah memantulkan, nyaman untuk belajar. Cocok untuk
                rekreasi dan pemain baru.
              </div>
            </div>
            <div class="range-card ios-glass">
              <div class="tag">Menengah</div>
              <div class="lbs">24–27 lbs</div>
              <div class="untuk">
                Keseimbangan antara kontrol dan tenaga. Pilihan paling umum
                untuk pemain klub dan turnamen lokal.
              </div>
            </div>
            <div class="range-card ios-glass">
              <div class="tag">Mahir</div>
              <div class="lbs">27–32 lbs</div>
              <div class="untuk">
                Kontrol maksimal, butuh teknik yang sudah matang. Perhatikan
                batas tarikan raketmu.
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="block">
        <div class="container">
          <div class="section-header">
            <div class="section-tag">03 / Alur</div>
            <h2>Empat langkah, selesai.</h2>
            <p>
              Antre raketmu sebelum jam 4 sore, biasanya sudah bisa diambil di
              hari yang sama.
            </p>
          </div>
          <div class="steps-grid">
            <div class="step-card ios-glass">
              <div class="step-num">01</div>
              <h3>Titip raket</h3>
              <p>
                Datang ke toko atau chat WhatsApp dulu untuk memastikan senar
                yang diinginkan tersedia.
              </p>
            </div>
            <div class="step-card ios-glass">
              <div class="step-num">02</div>
              <h3>Pilih senar &amp; tarikan</h3>
              <p>
                Tentukan jenis senar dan tarikan. Kami catat supaya kunjungan
                berikutnya bisa mengulang spesifikasi.
              </p>
            </div>
            <div class="step-card ios-glass">
              <div class="step-num">03</div>
              <h3>Kami pasang</h3>
              <p>
                Sekitar 30 menit per raket. Kami kabari lewat WhatsApp begitu
                selesai.
              </p>
            </div>
            <div class="step-card ios-glass">
              <div class="step-num">04</div>
              <h3>Ambil &amp; bayar</h3>
              <p>
                Ambil di toko, bayar langsung. Kami simpan riwayat tarikan untuk
                kunjungan berikutnya.
              </p>
            </div>
          </div>
        </div>
      </section>

      <section class="container" style="padding: 100px 5%">
        <div class="cta-card ios-glass">
          <div>
            <h2>Mau pasang senar hari ini?</h2>
            <p>
              Chat dulu untuk cek antrean dan ketersediaan senar. Kami balas
              cepat di jam buka toko.
            </p>
            <div class="hero-actions">
              <a
                href="https://wa.me/6285234563169?text=Halo%2C%20saya%20mau%20pasang%20senar"
                class="btn-primary"
              >
                Chat WhatsApp
                <svg viewBox="0 0 24 24">
                  <line x1="7" y1="17" x2="17" y2="7"></line>
                  <polyline points="7 7 17 7 17 17"></polyline>
                </svg>
              </a>
              <!-- Link lokasi diperbaiki -->
              <a href="{{ url('/toko-kami') }}" class="btn-outline">Lihat lokasi toko</a>
            </div>
          </div>
          <div class="cta-list">
            <div class="cta-item">
              <span class="n">01</span>
              <div>
                <strong>Senin – Sabtu</strong><br /><span
                  >10.00 – 20.00 WITA</span
                >
              </div>
            </div>
            <div class="cta-item">
              <span class="n">02</span>
              <div>
                <strong>Minggu</strong><br /><span>11.00 – 18.00 WITA</span>
              </div>
            </div>
            <div class="cta-item">
              <span class="n">03</span>
              <div>
                <strong>Antrean hari ini</strong><br /><span id="antreanInfo"
                  >—</span
                >
              </div>
            </div>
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

    <!-- Link JS diperbaiki -->
    <script src="{{ asset('assets/js/senar.js') }}"></script>
    <script src="{{ asset('assets/js/senar-cek.js') }}"></script>
  </body>
</html>