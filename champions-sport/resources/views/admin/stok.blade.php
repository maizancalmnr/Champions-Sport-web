@extends('layouts.admin')

@section('title', 'Stok - Champions Sports Gowa')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/admin-stok.css') }}" />

<div class="page-head">
  <h1>Stok</h1>
  <p>
    Catat barang masuk, koreksi stok setelah menghitung, atau isi stok
    awal dari file.
  </p>
</div>

<div class="tabs" role="tablist" aria-label="Menu stok">
  <button class="tab" role="tab" id="tab-masuk" aria-selected="true" aria-controls="panel-masuk" data-tab="masuk">
    Stok masuk
  </button>
  <button class="tab" role="tab" id="tab-opname" aria-selected="false" aria-controls="panel-opname" data-tab="opname">
    Stok opname
  </button>
  <button class="tab" role="tab" id="tab-impor" aria-selected="false" aria-controls="panel-impor" data-tab="impor">
    Impor CSV
  </button>
</div>

<!-- STOK MASUK -->
<section id="panel-masuk" role="tabpanel" aria-labelledby="tab-masuk">
  <div class="layout">
    <form class="card ios-glass" id="formMasuk" novalidate>
      <h2>Catat barang masuk</h2>
      <p class="lead">
        Isi sesuai nota dari supplier. Stok langsung bertambah setelah
        disimpan.
      </p>

      <div class="form-error" id="errMasuk" role="alert"></div>

      <div class="grid2">
        <div class="field">
          <label for="mSupplier">Nama supplier</label>
          <input type="text" id="mSupplier" list="supplierList" placeholder="Contoh: UD Sinar Raket" autocomplete="off" />
          <datalist id="supplierList"></datalist>
        </div>
        <div class="field">
          <label for="mTanggal">Tanggal barang masuk</label>
          <input type="date" id="mTanggal" />
        </div>
      </div>

      <div class="box">
        <h3>Barang yang masuk</h3>
        <div id="mRows"></div>
        <button type="button" class="add-line" id="addRow">Tambah barang</button>
      </div>

      <div class="field total-field">
        <label for="mTotal">Total tagihan (Rp)</label>
        <input type="text" id="mTotal" inputmode="numeric" placeholder="0" autocomplete="off" />
      </div>

      <div class="field">
        <span class="legend" id="bayarLegend">Status pembayaran</span>
        <div class="seg" role="group" aria-labelledby="bayarLegend">
          <button type="button" data-bayar="lunas" aria-pressed="true">Sudah dibayar</button>
          <button type="button" data-bayar="tempo" aria-pressed="false">Belum dibayar</button>
        </div>
      </div>

      <div class="field" id="jatuhField" hidden>
        <label for="mJatuh">Tanggal jatuh tempo</label>
        <input type="date" id="mJatuh" />
        <div class="hint">
          Tagihan ini akan muncul di pengingat dan di dashboard.
        </div>
      </div>

      <div class="field">
        <label for="mCatatan">Catatan (boleh kosong)</label>
        <textarea id="mCatatan" placeholder="Misalnya nomor nota supplier"></textarea>
      </div>

      <button type="submit" class="btn-primary" id="saveMasuk">Simpan stok masuk</button>
    </form>

    <aside class="card ios-glass" aria-labelledby="billTitle">
      <h2 id="billTitle">Tagihan supplier</h2>
      <p class="lead">
        Yang belum dibayar, diurutkan dari jatuh tempo terdekat.
      </p>
      <div class="bill-total" id="billTotal"></div>
      <div class="bills" id="bills"></div>
    </aside>
  </div>
</section>

<!-- OPNAME -->
<section id="panel-opname" role="tabpanel" aria-labelledby="tab-opname" hidden>
  <div class="card ios-glass">
    <h2>Koreksi stok setelah menghitung</h2>
    <p class="lead">
      Isi hasil hitungan fisik hanya untuk barang yang sudah kamu hitung.
      Barang yang dikosongkan tidak diubah.
    </p>

    <div class="toolbar">
      <div class="search">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        <label for="oCari" class="sr-only">Cari barang</label>
        <input type="search" id="oCari" placeholder="Cari barang" autocomplete="off" />
      </div>
      <div class="summary" id="oSummary" role="status" aria-live="polite"></div>
    </div>

    <div class="o-head" aria-hidden="true">
      <span>Barang</span><span>Stok di sistem</span><span>Hasil hitung</span><span>Selisih</span>
    </div>
    <div class="o-list" id="oRows"></div>

    <div class="opname-foot">
      <div class="form-error" id="errOpname" role="alert"></div>
      <div class="field">
        <label for="oAlasan">Alasan penyesuaian</label>
        <select id="oAlasan">
          <option value="">Pilih alasan</option>
          <option>Hasil hitung fisik rutin</option>
          <option>Barang rusak atau cacat</option>
          <option>Barang hilang</option>
          <option>Salah catat sebelumnya</option>
          <option>Lainnya</option>
        </select>
        <div class="hint">
          Wajib diisi kalau ada selisih, supaya perubahan stok bisa
          ditelusuri.
        </div>
      </div>
      <button type="button" class="btn-primary" id="saveOpname">Simpan penyesuaian</button>
    </div>
  </div>
</section>

<!-- IMPOR -->
<section id="panel-impor" role="tabpanel" aria-labelledby="tab-impor" hidden>
  <div class="card ios-glass">
    <h2>Impor data awal dari CSV</h2>
    <p class="lead">
      Dipakai sekali di awal untuk memasukkan banyak barang sekaligus.
      Barang yang sudah ada di sistem dilewati, stoknya tidak diubah.
    </p>

    <p class="format-box">
      Kolom yang dibaca: <code>nama</code> <code>varian</code>
      <code>kategori</code> <code>harga</code> <code>stok</code>
      <code>batas_menipis</code>. Kolom <code>varian</code> dan
      <code>batas_menipis</code> boleh kosong. Pemisah koma atau titik
      koma sama-sama bisa.
    </p>

    <div class="drop">
      <label for="csvFile" class="btn-outline" style="cursor: pointer">Pilih file CSV</label>
      <input type="file" id="csvFile" accept=".csv,text/csv" />
      <p id="fileName">Belum ada file dipilih.</p>
      <button type="button" class="btn-outline" id="tplBtn">Unduh contoh file</button>
    </div>

    <div class="form-error" id="errImpor" role="alert"></div>

    <div id="previewWrap" hidden>
      <div class="summary" id="previewSummary" style="margin-bottom: 0.75rem" role="status"></div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Baris</th>
              <th>Barang</th>
              <th>Kategori</th>
              <th>Harga</th>
              <th>Stok</th>
              <th>Hasil pemeriksaan</th>
            </tr>
          </thead>
          <tbody id="previewBody"></tbody>
        </table>
      </div>
      <button type="button" class="btn-primary" id="importBtn">Impor</button>
    </div>
  </div>
</section>

<div class="toast ios-glass" id="toast" role="status" aria-live="polite"></div>

<script>
  window.dbSkus = @json($skus);
  window.dbBills = @json($bills);
  window.dbSuppliers = @json($suppliers);
  window.dbKategori = @json($kategori);
  window.stokRoutes = {
    masuk: "{{ route('admin.stok.masuk') }}",
    opname: "{{ route('admin.stok.opname') }}",
    impor: "{{ route('admin.stok.impor') }}",
    lunas: "{{ route('admin.stok.lunas', ':id') }}"
  };
</script>
<script src="{{ asset('assets/js/admin-stok.js') }}"></script>
@endsection