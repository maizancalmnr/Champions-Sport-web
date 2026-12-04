@extends('layouts.admin')

@section('title', 'Kasir')

@section('css')
  <link rel="stylesheet" href="{{ asset('assets/css/admin-kasir.css') }}" />
@endsection

@section('content')
  <!-- Pilih barang -->
  <section class="picker" aria-labelledby="judul">
    <h1 id="judul">Kasir</h1>

    <div class="search">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="11" cy="11" r="8"></circle>
        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
      </svg>
      <label for="cari" class="sr-only">Cari barang atau jasa</label>
      <input
        type="search"
        id="cari"
        placeholder="Cari barang atau jasa"
        autocomplete="off"
      />
    </div>

    <div class="filters" id="kategori">
      <label for="filterKategori" class="sr-only">Filter kategori</label>
      <select
        id="filterKategori"
        class="filter-select"
        aria-label="Filter kategori"
      >
        <option value="semua">Semua</option>
        <option value="Jasa">Jasa</option>
        @foreach ($kategori as $k)
          <option value="{{ $k }}">{{ $k }}</option>
        @endforeach
      </select>
    </div>

    <!-- Daftar produk akan dirender oleh JS di sini -->
    <div class="items" id="items"></div>
  </section>

  <!-- Keranjang -->
  <aside class="cart ios-glass" id="cart" aria-labelledby="cart-title">
    <div class="cart-head">
      <h2 id="cart-title">Keranjang</h2>
      <div>
        <button class="clear-btn" id="clearBtn" hidden>Kosongkan</button>
        <button class="close-sheet" id="closeSheet">Tutup</button>
      </div>
    </div>

    <div id="cartBody"></div>

    <form id="payForm" novalidate hidden>
      <div class="sum-row">
        <span>Harga label</span><span id="subtotal"></span>
      </div>

      <div class="field total-field">
        <label for="totalAkhir">Total akhir (hasil tawar)</label>
        <input
          type="text"
          id="totalAkhir"
          inputmode="numeric"
          autocomplete="off"
        />
        <div class="hint" id="selisih"></div>
      </div>

      <div class="seg" role="group" aria-label="Cara bayar">
        <button type="button" aria-pressed="true" data-bayar="langsung">
          Bayar langsung
        </button>
        <button type="button" aria-pressed="false" data-bayar="nanti">
          Bayar nanti
        </button>
      </div>

      <!-- Hanya tampil kalau Bayar langsung -->
      <div id="metodeField">
        <div class="seg" role="group" aria-label="Metode bayar">
          <button type="button" aria-pressed="true" data-metode="tunai">
            Tunai
          </button>
          <button type="button" aria-pressed="false" data-metode="qris">
            QRIS
          </button>
        </div>
      </div>

      <div class="field" id="namaField">
        <label for="nama" id="namaLabel">Nama pelanggan (boleh kosong)</label>
        <input
          type="text"
          id="nama"
          placeholder="Nama pelanggan"
          autocomplete="off"
        />
      </div>

      <!-- Hanya tampil kalau Bayar nanti -->
      <div id="piutangFields" hidden>
        <div class="field">
          <label for="hp">Nomor HP (untuk pengingat WhatsApp)</label>
          <input
            type="tel"
            id="hp"
            inputmode="tel"
            placeholder="08xxxxxxxxxx"
            autocomplete="off"
          />
        </div>
        <div class="field">
          <label for="catatan">Catatan (boleh kosong)</label>
          <input
            type="text"
            id="catatan"
            maxlength="255"
            placeholder="Misal: akan diambil akhir minggu"
            autocomplete="off"
          />
        </div>
      </div>

      <div class="form-error" id="err" role="alert"></div>

      <button type="submit" class="btn-primary" id="submitBtn">
        Simpan transaksi
      </button>
    </form>
  </aside>

  <!-- HP: bar ringkasan dan latar sheet -->
  <div class="cart-bar ios-glass" id="cartBar" hidden>
    <div><span id="barCount"></span><strong id="barTotal"></strong></div>
    <button id="openSheet">Lihat keranjang</button>
  </div>
  <div class="backdrop" id="backdrop"></div>

  <!-- Jendela pembayaran QRIS -->
  <div class="qris-overlay" id="qrisOverlay" hidden>
    <div
      class="qris-box ios-glass"
      role="dialog"
      aria-modal="true"
      aria-labelledby="qrisJudul"
    >
      <h2 id="qrisJudul">Pembayaran QRIS</h2>
      <div class="qris-total" id="qrisTotal"></div>
      <div class="qris-img" id="qrisImgWrap">
        <img id="qrisImg" alt="Kode QRIS untuk pembayaran" />
      </div>
      <div class="qris-status" id="qrisStatus" role="status" aria-live="polite">
        Menunggu pembayaran…
      </div>
      <div class="qris-timer" id="qrisTimer"></div>
      <div class="form-error" id="qrisErr" role="alert"></div>
      <button type="button" class="qris-cancel" id="qrisBatal">
        Batalkan transaksi
      </button>
    </div>
  </div>

  <div class="toast ios-glass" id="toast" role="status" aria-live="polite"></div>
@endsection

@section('js')
  <!-- Suntikkan data produk dari Laravel ke Javascript -->
  <script>
      window.dbProducts = @json($products);
      window.dbKasir = {
          statusUrl:   @json(route('admin.kasir.qris.status', ['sale' => '__ID__'])),
          batalUrl:    @json(route('admin.kasir.qris.batal', ['sale' => '__ID__'])),
          bereskanUrl: @json(route('admin.kasir.qris.bereskan')),
      };
  </script>
  <script src="{{ asset('assets/js/admin-kasir.js') }}"></script>
@endsection