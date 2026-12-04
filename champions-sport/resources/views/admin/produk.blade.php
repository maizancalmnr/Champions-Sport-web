@extends('layouts.admin')

@section('title', 'Produk - Champions Sports Gowa')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/admin-produk.css') }}" />

<!-- BERUBAH: dulu <main> (bersarang di dalam <main> layout), sekarang <div> -->
<div>
  <div class="page-head">
    <div>
      <h1>Produk</h1>
      <p>
        Kelola barang, paket, dan jasa. Stok diubah lewat Stok masuk atau
        Stok opname.
      </p>
    </div>
    <button class="btn-primary" id="addBtn">Tambah produk</button>
  </div>

    <div class="search-row">
    <select
      id="filterKategori"
      class="filter-select"
      aria-label="Filter kategori"
    ></select>
    <select
      id="filterStok"
      class="filter-select"
      aria-label="Filter stok"
    >
      <option value="semua">Semua stok</option>
      <option value="menipis" id="fMenipis">Stok menipis</option>
      <option value="habis" id="fHabis">Habis</option>
    </select>
    <div class="search">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="11" cy="11" r="8"></circle>
        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
      </svg>
      <label for="cari" class="sr-only">Cari produk</label>
      <input type="search" id="cari" placeholder="Cari produk" autocomplete="off" />
    </div>
  </div>

  <div class="count" id="jumlah" role="status" aria-live="polite"></div>

  <div class="list">
    <div class="list-head" aria-hidden="true">
      <span>Produk</span><span>Kategori</span><span>Harga label</span><span>Stok</span><span></span>
    </div>
    <div id="rows" class="list"></div>
  </div>
</div>

<dialog id="dlg" aria-labelledby="dlgTitle">
  <form id="form" novalidate>
    <div class="dlg-head">
      <h2 id="dlgTitle">Tambah produk</h2>
      <button type="button" class="close-btn" id="closeBtn">Tutup</button>
    </div>

    <div class="dlg-body">
      <div class="form-error" id="err" role="alert"></div>

      <div class="field">
        <span class="legend" id="jenisLegend">Jenis produk</span>
        <div class="seg" id="jenisSeg" role="group" aria-labelledby="jenisLegend">
          <button type="button" data-jenis="barang" aria-pressed="true">Barang</button>
          <button type="button" data-jenis="paket" aria-pressed="false">Paket</button>
          <button type="button" data-jenis="jasa" aria-pressed="false">Jasa</button>
        </div>
        <div class="hint" id="jenisHint"></div>
      </div>

      <div class="field">
        <label for="fNama">Nama produk</label>
        <input type="text" id="fNama" placeholder="Contoh: Aero Pro 88" autocomplete="off" />
      </div>

      <div class="grid2" id="rowKatHarga">
        <div class="field" id="fieldKat">
          <label for="fKat">Kategori</label>
          <select id="fKat"></select>
        </div>
        <div class="field">
          <label for="fHarga">Harga label (Rp)</label>
          <input type="text" id="fHarga" inputmode="numeric" placeholder="0" autocomplete="off" />
        </div>
      </div>

      <!-- Barang -->
      <div id="secBarang">
        <label class="check">
          <input type="checkbox" id="fPunyaVarian" />
          <div>
            Punya variasi ukuran atau warna<span>Stok dicatat per variasi, misalnya G4 dan G5.</span>
          </div>
        </label>

        <div class="box" id="boxStokTunggal">
          <div class="field" style="margin-bottom: 0">
            <label for="fStok" id="fStokLabel">Stok awal</label>
            <input type="text" id="fStok" inputmode="numeric" placeholder="0" autocomplete="off" />
            <div class="hint" id="stokHint"></div>
          </div>
        </div>

        <div class="box" id="boxVarian" hidden>
          <h3>Variasi</h3>
          <div id="varianRows"></div>
          <button type="button" class="add-line" id="addVarian">Tambah variasi</button>
          <div class="hint">
            Variasi yang sudah ada tidak bisa dihapus dari sini. Stoknya
            diubah lewat Stok masuk atau Stok opname.
          </div>
        </div>

        <div class="field">
          <label for="fMin">Batas stok menipis</label>
          <input type="text" id="fMin" inputmode="numeric" placeholder="3" autocomplete="off" />
          <div class="hint">
            Stok sama dengan atau di bawah angka ini akan muncul sebagai
            peringatan.
          </div>
        </div>
      </div>

      <!-- Paket -->
      <div id="secPaket" hidden>
        <div class="box">
          <h3>Isi paket</h3>
          <div id="kompRows"></div>
          <button type="button" class="add-line" id="addKomp">Tambah barang ke paket</button>
          <div class="calc" id="paketCalc"></div>
        </div>
      </div>

      <div class="field">
        <label for="fDesc">Deskripsi singkat</label>
        <textarea id="fDesc" placeholder="Satu atau dua kalimat untuk katalog"></textarea>
      </div>

      <div class="field" id="fotoField">
        <label for="fFoto">Foto produk</label>
        <input type="file" id="fFoto" accept="image/*" />
        <div class="hint">
          Gambar akan dikecilkan otomatis di server supaya katalog tetap cepat.
        </div>
      </div>

      <label class="check">
        <input type="checkbox" id="fTampil" checked />
        <div>
          Tampilkan di katalog<span>Matikan kalau barang tidak dijual lagi tapi riwayatnya mau disimpan.</span>
        </div>
      </label>

      <div class="dlg-actions">
        <button type="button" class="btn-outline" id="deleteBtn" style="display: none; margin-right: auto">Hapus produk</button>
        <button type="button" class="btn-outline" id="cancelBtn">Batal</button>
        <button type="submit" class="btn-primary" id="saveBtn">Simpan produk</button>
      </div>
    </div>
  </form>
</dialog>

<div class="toast ios-glass" id="toast" role="status" aria-live="polite"></div>

<script>
  window.dbProducts = @json($products);
  window.dbKategori = @json($kategori);
  window.produkRoutes = {
    store: "{{ route('admin.produk.store') }}",
    update: "{{ route('admin.produk.update', ':id') }}",
    destroy: "{{ route('admin.produk.destroy', ':id') }}"
  };
</script>
<script src="{{ asset('assets/js/admin-produk.js') }}"></script>
@endsection