@extends('layouts.admin')

@section('title', 'Laporan - Champions Sports Gowa')

@section('css')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-laporan-penjualan.css') }}" />
@endsection

@section('content')
      <div class="print-head">
        <h1>Laporan Penjualan — Champions Sports Gowa</h1>
        <p id="printPeriode"></p>
      </div>

      <div class="page-head">
        <div>
          <h1>Laporan</h1>
          <p>Ringkasan penjualan untuk pembukuan dan keperluan pajak.</p>
        </div>
        <div class="actions">
          <button class="btn-outline" id="printBtn">
            <svg viewBox="0 0 24 24">
              <polyline points="6 9 6 2 18 2 18 9"></polyline>
              <path
                d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"
              ></path>
              <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Cetak / PDF
          </button>
          <button class="btn-primary" id="exportBtn">
            <svg viewBox="0 0 24 24">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
              <polyline points="7 10 12 15 17 10"></polyline>
              <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
            Ekspor CSV
          </button>
        </div>
      </div>

      <div class="period-row">
        <div class="seg" id="periode" role="group" aria-label="Periode">
          <button aria-pressed="true" data-p="hari">Hari ini</button>
          <button aria-pressed="false" data-p="minggu">7 hari</button>
          <button aria-pressed="false" data-p="bulan">Bulan ini</button>
          <button aria-pressed="false" data-p="custom">Pilih tanggal</button>
        </div>

        <div class="custom-range" id="customRange" hidden>
          <label for="dari">Dari</label>
          <input type="date" id="dari" />
          <label for="sampai">s.d.</label>
          <input type="date" id="sampai" />
          <button id="applyRange">Terapkan</button>
        </div>
      </div>

      <div class="filters" role="group" aria-label="Filter kategori">
        <button class="filter-btn" data-kat="semua" aria-pressed="true">
          Semua kategori
        </button>
        @foreach ($categories as $kategori)
          <button class="filter-btn" data-kat="{{ $kategori }}" aria-pressed="false">
            {{ $kategori }}
          </button>
        @endforeach
        <span class="filter-sep" aria-hidden="true"></span>
        <button class="filter-btn" data-bayar="semua" aria-pressed="true">
          Semua bayar
        </button>
        <button class="filter-btn" data-bayar="lunas" aria-pressed="false">
          Lunas
        </button>
        <button class="filter-btn" data-bayar="belum" aria-pressed="false">
          Belum lunas
        </button>
      </div>

      <div class="stats" aria-live="polite">
        <div class="stat ios-glass">
          <div class="label">Total penjualan</div>
          <div class="value" id="sTotal">—</div>
          <div class="note" id="sTotalNote"></div>
        </div>
        <div class="stat ios-glass">
          <div class="label">Transaksi</div>
          <div class="value" id="sTrx">—</div>
          <div class="note" id="sTrxNote"></div>
        </div>
        <div class="stat ios-glass">
          <div class="label">Pendapatan jasa</div>
          <div class="value" id="sJasa">—</div>
          <div class="note">Pasang senar, ganti grip</div>
        </div>
        <div class="stat ios-glass">
          <div class="label">Pendapatan barang</div>
          <div class="value" id="sBarang">—</div>
          <div class="note">Raket, senar, apparel, dll.</div>
        </div>
      </div>

      <div class="grid">
        <section class="card ios-glass">
          <h2>Penjualan per hari</h2>
          <div class="chart-wrap" id="chart"></div>
          <div class="axis" id="axis" aria-hidden="true"></div>
          <div class="chart-legend" id="legend"></div>
        </section>

        <section class="card ios-glass">
          <h2>Ringkasan pembayaran</h2>
          <div class="pay-row">
            <span class="lbl"><span class="dot ok"></span>Lunas</span>
            <span class="val" id="pLunas">—</span>
          </div>
          <div class="pay-row">
            <span class="lbl"><span class="dot bad"></span>Belum lunas</span>
            <span class="val" id="pBelum">—</span>
          </div>
          <div class="pay-row">
            <span class="lbl">Rata-rata per transaksi</span>
            <span class="val" id="pAvg">—</span>
          </div>
          <div style="margin-top: 1.25rem">
            <h3>Penjualan per kategori</h3>
            <div class="rank" id="rankKat"></div>
          </div>
        </section>
      </div>

      <section class="card ios-glass">
        <h2>Daftar transaksi</h2>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Item</th>
                <th>Total</th>
                <th>Metode</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody id="tbody"></tbody>
          </table>
        </div>
        <div class="foot">
          <span id="footInfo"></span>
          <span id="footTotal"></span>
        </div>
      </section>

    <div
      class="toast ios-glass"
      id="toast"
      role="status"
      aria-live="polite"
    ></div>
@endsection

@section('js')
    <script>
      window.dbLaporan = { url: @json(route('admin.laporan-penjualan.data')) };
    </script>
    <script src="{{ asset('assets/js/admin-laporan-penjualan.js') }}"></script>
@endsection