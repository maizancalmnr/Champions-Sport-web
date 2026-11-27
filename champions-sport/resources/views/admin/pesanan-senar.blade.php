@extends('layouts.admin')

@section('title', 'Pesanan Senar')

@section('css')
  <link rel="stylesheet" href="{{ asset('assets/css/admin-pesanan-senar.css') }}" />
@endsection

@section('content')
      <div class="page-head">
        <div>
          <h1>Pesanan senar</h1>
          <p>Catat raket yang dititip, atur tarikan, dan perbarui statusnya.</p>
        </div>
        <div class="actions">
          <button class="btn-primary" id="addBtn">Catat pesanan baru</button>
        </div>
      </div>

      <div class="stats" aria-live="polite">
        <div class="stat ios-glass">
          <div class="label">Antre</div>
          <div class="value warn" id="sAntre">0</div>
          <div class="note">Menunggu dikerjakan</div>
        </div>
        <div class="stat ios-glass">
          <div class="label">Dikerjakan</div>
          <div class="value info" id="sKerja">0</div>
          <div class="note">Sedang dipasang</div>
        </div>
        <div class="stat ios-glass">
          <div class="label">Selesai hari ini</div>
          <div class="value ok" id="sSelesai">0</div>
          <div class="note">Siap diambil</div>
        </div>
        <div class="stat ios-glass">
          <div class="label">Belum selesai</div>
          <div class="value" id="sAktif">0</div>
          <div class="note">Antre + dikerjakan</div>
        </div>
      </div>

      <div
        class="filters"
        id="filterStatus"
        role="group"
        aria-label="Filter status"
      >
        <button class="filter-btn" aria-pressed="true" data-status="semua">
          Semua
        </button>
        <button class="filter-btn" aria-pressed="false" data-status="antre">
          Antre
        </button>
        <button
          class="filter-btn"
          aria-pressed="false"
          data-status="dikerjakan"
        >
          Dikerjakan
        </button>
        <button class="filter-btn" aria-pressed="false" data-status="selesai">
          Selesai
        </button>
        <button class="filter-btn" aria-pressed="false" data-status="diambil">
          Sudah diambil
        </button>
      </div>

      <div class="search">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        <label for="cari" class="sr-only">Cari pesanan</label>
        <input
          type="search"
          id="cari"
          placeholder="Cari nama, nomor HP, atau raket"
          autocomplete="off"
        />
      </div>

      <div class="orders" id="orders"></div>

    <!-- Dialog: form catat / ubah pesanan -->
    <dialog id="dlg" aria-labelledby="dlgTitle">
      <form id="form" novalidate>
        <div class="dlg-head">
          <h2 id="dlgTitle">Catat pesanan baru</h2>
          <button type="button" class="close-btn" id="closeBtn">Tutup</button>
        </div>

        <div class="dlg-body">
          <div class="form-error" id="err" role="alert"></div>

          <div class="grid2">
            <div class="field">
              <label for="fNama">Nama pelanggan</label>
              <input
                type="text"
                id="fNama"
                placeholder="Contoh: Budi"
                autocomplete="off"
                required
              />
            </div>
            <div class="field">
              <label for="fHp">Nomor WhatsApp</label>
              <input
                type="tel"
                id="fHp"
                placeholder="08xxxxxxxxxx"
                autocomplete="off"
                required
              />
            </div>
          </div>

          <div class="riwayat-box" id="riwayatBox" hidden>
            <h4>Riwayat pelanggan</h4>
            <ul id="riwayatList"></ul>
          </div>

          <div class="field">
            <label for="fRaket">Nama raket</label>
            <input
              type="text"
              id="fRaket"
              placeholder="Contoh: Aero Pro 88 - G4"
              autocomplete="off"
              required
            />
          </div>

          <div class="grid2">
            <div class="field">
              <label for="fSenar">Jenis senar</label>
              <input
                type="text"
                id="fSenar"
                placeholder="Contoh: Yonex BG 65"
                autocomplete="off"
                required
              />
            </div>
            <div class="field">
              <label for="fTarikan">Tarikan (lbs)</label>
              <input
                type="text"
                id="fTarikan"
                inputmode="numeric"
                placeholder="26"
                autocomplete="off"
                required
              />
            </div>
          </div>

          <div class="field">
            <label for="fEstimasi">Estimasi selesai</label>
            <input type="datetime-local" id="fEstimasi" required />
            <div class="hint" id="estimasiHint"></div>
          </div>

          <div class="field">
            <label for="fCatatan">Catatan (boleh kosong)</label>
            <textarea
              id="fCatatan"
              placeholder="Misalnya: grip lama diganti juga"
            ></textarea>
          </div>

          <div class="dlg-actions">
            <button type="button" class="btn-outline" id="cancelBtn">
              Batal
            </button>
            <button type="submit" class="btn-primary" id="saveBtn">Simpan pesanan</button>
          </div>
        </div>
      </form>
    </dialog>

    <div
      class="toast ios-glass"
      id="toast"
      role="status"
      aria-live="polite"
    ></div>
@endsection

@section('js')
  <script>
    window.dbOrders = @json($orders);
  </script>
  <script src="{{ asset('assets/js/admin-pesanan-senar.js') }}"></script>
@endsection