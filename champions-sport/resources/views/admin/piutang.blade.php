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
        Transaksi "bayar nanti" dari kasir. Tandai lunas begitu pelanggan
        membayar.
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

  <div class="toast ios-glass" id="toast" role="status" aria-live="polite"></div>
@endsection

@section('js')
  <script>
      window.dbPiutang = {
          debts: @json($debts),
          lunasUrl: @json(route('admin.piutang.lunas', ['debt' => '__ID__'])),
          kasirUrl: @json(route('admin.kasir')),
      };
  </script>
  <script src="{{ asset('assets/js/admin-piutang.js') }}"></script>
@endsection