@extends('layouts.admin')

@section('title', 'Dashboard')

@section('css')
  <link rel="stylesheet" href="{{ asset('assets/css/admin-dashboard.css') }}" />
@endsection

@section('content')
  <div class="page-head">
    <div>
      <h1>Dashboard</h1>
      <p id="tanggal"></p>
    </div>
    <div class="actions">
      <a href="{{ url('/admin/kasir') }}" class="btn-primary">Buka kasir</a>
      <a href="{{ url('/admin/stok') }}" class="btn-outline">Catat stok masuk</a>
    </div>
  </div>

  <div class="seg" id="periode" role="group" aria-label="Periode penjualan">
    <button aria-pressed="true" data-p="hari">Hari ini</button>
    <button aria-pressed="false" data-p="minggu">7 hari</button>
    <button aria-pressed="false" data-p="bulan">Bulan ini</button>
  </div>

  <div class="stats" aria-live="polite">
    <div class="stat ios-glass">
      <div class="label">Penjualan</div>
      <div class="value" id="sTotal"></div>
      <div class="note" id="sTotalNote"></div>
    </div>
    <div class="stat ios-glass">
      <div class="label">Transaksi</div>
      <div class="value" id="sTrx"></div>
      <div class="note" id="sTrxNote"></div>
    </div>
    <div class="stat ios-glass">
      <div class="label">Belum dibayar pelanggan</div>
      <div class="value" id="sUtang"></div>
      <div class="note" id="sUtangNote"></div>
    </div>
  </div>

  <div class="grid">
    <div class="col">
      <section class="card ios-glass" aria-labelledby="chartTitle">
        <div class="card-head"><h2 id="chartTitle">Penjualan</h2></div>
        <div class="readout" id="readout" role="status" aria-live="polite"></div>
        <div class="chart" id="chart"></div>
        <div class="axis" id="axis" aria-hidden="true"></div>
      </section>

      <section class="card ios-glass" aria-labelledby="topTitle">
        <div class="card-head">
          <h2 id="topTitle">Barang / Jasa terlaris</h2>
          <span class="sub" id="topPeriode" style="font-size: 0.82rem; color: var(--text-muted)"></span>
        </div>
        <div class="rank" id="rank"></div>
      </section>
    </div>

    <div class="col">
      <section class="card ios-glass" aria-labelledby="lowTitle">
        <div class="card-head">
          <h2 id="lowTitle">Stok menipis</h2>
          <a href="{{ url('/admin/stok') }}">Catat stok masuk</a>
        </div>
        <div class="list" id="low"></div>
      </section>

      <section class="card ios-glass" aria-labelledby="billTitle">
        <div class="card-head">
          <h2 id="billTitle">Tagihan supplier</h2>
          <a href="{{ url('/admin/stok') }}">Kelola</a>
        </div>
        <div class="list" id="bills"></div>
      </section>
    </div>
  </div>
@endsection

@section('js')
  <!-- Tambahkan baris ini untuk mengirim data dari Laravel ke JS -->
  <script>
      window.dbData = @json($dashboardData);
  </script>
  <script src="{{ asset('assets/js/admin-dashboard.js') }}"></script>
@endsection