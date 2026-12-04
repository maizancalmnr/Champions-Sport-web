@extends('layouts.admin')

@section('title', 'Piutang')

@section('css')
  <link rel="stylesheet" href="{{ asset('assets/css/admin-piutang.css') }}" />
@endsection

@section('content')
  <div class="page-head">
    <div>
      <h1>Piutang pelanggan</h1>
      <p>
        Transaksi "bayar nanti" dari kasir. Utang hanya bisa dilunasi lewat
        pembayaran Tunai atau QRIS.
      </p>
    </div>
  </div>

  <div class="stats" aria-live="polite">
    <div class="stat ios-glass">
      <div class="label">Total piutang</div>
      <div class="value bad" id="sTotal">—</div>
      <div class="note" id="sTotalNote"></div>
    </div>
    <div class="stat ios-glass">
      <div class="label">Pelanggan</div>
      <div class="value" id="sCust">—</div>
      <div class="note">Dengan utang belum lunas</div>
    </div>
    <div class="stat ios-glass">
      <div class="label">Terlama</div>
      <div class="value warn" id="sOldest">—</div>
      <div class="note" id="sOldestNote"></div>
    </div>
  </div>

  <div class="toolbar">
    <div class="search">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="11" cy="11" r="8"></circle>
        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
      </svg>
      <label for="cari" class="sr-only">Cari pelanggan</label>
      <input
        type="search"
        id="cari"
        placeholder="Cari nama atau nomor HP"
        autocomplete="off"
      />
    </div>
    <div class="filters" role="group" aria-label="Filter umur piutang">
      <button class="filter-btn" data-age="semua" aria-pressed="true">
        Semua
      </button>
      <button class="filter-btn" data-age="baru" aria-pressed="false">
        ≤ 7 hari
      </button>
      <button class="filter-btn" data-age="lama" aria-pressed="false">
        &gt; 7 hari
      </button>
      <button class="filter-btn" data-age="sangat" aria-pressed="false">
        &gt; 30 hari
      </button>
    </div>
  </div>

  <div class="debtors" id="list"></div>

  <!-- Dialog: terima pembayaran (pilih Tunai / QRIS) -->
  <dialog id="dlgBayar" aria-labelledby="dlgBayarTitle">
    <div class="dlg-head">
      <h2 id="dlgBayarTitle">Terima pembayaran</h2>
      <button type="button" class="close-btn" id="closeBayar">Tutup</button>
    </div>

    <div class="dlg-body">
      <div class="form-error" id="errBayar" role="alert"></div>

     <div class="bayar-ringkas">
    <div class="bayar-nama" id="bNama"></div>
    <div class="bayar-raket" id="bInfo"></div>
</div>

<div class="bayar-items" id="bItems"></div>

<div class="bayar-total" id="bTotal">Rp 0</div>

      <div class="metode" id="metodeBayar" role="group" aria-label="Metode bayar">
        <button type="button" class="metode-btn" data-metode="tunai" aria-pressed="true">Tunai</button>
        <button type="button" class="metode-btn" data-metode="qris" aria-pressed="false">QRIS</button>
      </div>

      <div class="dlg-actions">
        <button type="button" class="btn-outline" id="batalBayar">Batal</button>
        <button type="button" class="btn-primary" id="bayarBtn">Terima tunai</button>
      </div>
    </div>
  </dialog>

  <!-- Dialog: QRIS menunggu pembayaran -->
  <dialog id="dlgQr" aria-labelledby="dlgQrTitle">
    <div class="dlg-head">
      <h2 id="dlgQrTitle">Bayar dengan QRIS</h2>
      <button type="button" class="close-btn" id="closeQr">Tutup</button>
    </div>

    <div class="dlg-body qr-body">
      <div class="form-error" id="errQr" role="alert"></div>

      <div class="bayar-nama" id="qNama"></div>
      <div class="bayar-total" id="qTotal">Rp 0</div>

      <div class="qr-frame">
        <img id="qImg" alt="Kode QRIS pembayaran" />
      </div>

      <div class="qr-timer" id="qTimer"></div>
      <div class="hint">
        Menunggu pembayaran. Menutup jendela ini tidak membatalkan QR; buka
        lagi lewat tombol Lihat QR.
      </div>

      <div class="dlg-actions">
        <button type="button" class="btn-outline" id="qBatal">Batalkan QRIS</button>
      </div>
    </div>
  </dialog>

  <div class="toast ios-glass" id="toast" role="status" aria-live="polite"></div>
@endsection

@section('js')
  <script>
      window.dbPiutang = {
          debts: @json($debts),
          base: @json(route('admin.piutang', [], false)),
          kasirUrl: @json(route('admin.kasir')),
      };
  </script>
  <script src="{{ asset('assets/js/admin-piutang.js') }}"></script>
@endsection