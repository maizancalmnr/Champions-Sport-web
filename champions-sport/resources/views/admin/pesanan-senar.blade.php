@extends('layouts.admin')

@section('title', 'Pesanan Senar')

@section('css')
  <link rel="stylesheet" href="{{ asset('assets/css/admin-pesanan-senar.css') }}" />
@endsection

@section('content')
      <div class="page-head">
        <div>
          <h1>Pesanan senar</h1>
          <p>Catat raket yang dititip, atur tarikan, terima pembayaran, dan perbarui statusnya.</p>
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

            <div class="search-row">
        <label for="filterStatus" class="sr-only">Filter status</label>
        <select
          id="filterStatus"
          class="filter-select"
          aria-label="Filter status"
        >
          <option value="semua">Semua</option>
          <option value="antre">Antre</option>
          <option value="dikerjakan">Dikerjakan</option>
          <option value="selesai">Selesai</option>
          <option value="diambil">Sudah diambil</option>
          <option value="belum_lunas">Belum lunas</option>
        </select>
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

          <div class="field">
            <label>Sumber senar</label>
            <div class="metode" id="senarMode" role="group" aria-label="Sumber senar">
              <button type="button" class="metode-btn" data-mode="sendiri" aria-pressed="true">
                Bawa senar sendiri
              </button>
              <button type="button" class="metode-btn" data-mode="toko" aria-pressed="false">
                Beli senar di toko
              </button>
            </div>
            <div class="hint" id="senarModeHint"></div>
          </div>

          <div class="field" id="senarSendiriField">
            <label for="fSenar">Jenis senar (isi sendiri)</label>
            <input
              type="text"
              id="fSenar"
              placeholder="Contoh: Yonex BG 65"
              autocomplete="off"
            />
          </div>

          <div class="field" id="senarTokoField" hidden>
            <label for="fSenarToko">Pilih senar dari toko</label>
            <select id="fSenarToko" class="senar-select"></select>
            <div class="hint" id="senarTokoHint"></div>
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

          <div class="grid2">
            <div class="field">
              <label for="fEstimasi">Estimasi selesai</label>
              <input type="datetime-local" id="fEstimasi" required />
              <div class="hint" id="estimasiHint"></div>
            </div>
            <div class="field">
              <label for="fBiaya">Biaya jasa (Rp)</label>
              <input
                type="text"
                id="fBiaya"
                inputmode="numeric"
                placeholder="30000"
                autocomplete="off"
                required
              />
              <div class="hint" id="biayaHint"></div>
            </div>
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
          <div class="bayar-raket" id="bRaket"></div>
        </div>

        <div class="bayar-breakdown" id="bBreakdown">
          <div><span>Biaya jasa</span><span id="bJasa">Rp 0</span></div>
          <div id="bSenarRow" hidden><span>Senar</span><span id="bSenarHarga">Rp 0</span></div>
          <div class="total"><span>Total</span><span id="bTotal">Rp 0</span></div>
        </div>
        <div class="hint" id="bInfo"></div>

        <div
          class="metode"
          id="metodeBayar"
          role="group"
          aria-label="Metode bayar"
        >
          <button
            type="button"
            class="metode-btn"
            data-metode="tunai"
            aria-pressed="true"
          >
            Tunai
          </button>
          <button
            type="button"
            class="metode-btn"
            data-metode="qris"
            aria-pressed="false"
          >
            QRIS
          </button>
        </div>

        <div class="dlg-actions">
          <button type="button" class="btn-outline" id="batalBayar">
            Batal
          </button>
          <button type="button" class="btn-primary" id="bayarBtn">
            Terima tunai
          </button>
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
        <div class="hint" id="qInfo">
          Menunggu pembayaran. Menutup jendela ini tidak membatalkan QR; buka
          lagi lewat tombol Lihat QR.
        </div>

        <div class="dlg-actions">
          <button type="button" class="btn-outline" id="qBatal">
            Batalkan QRIS
          </button>
        </div>
      </div>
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
    window.dbHargaDefault = @json($hargaDefault);
    window.dbSenarList = @json($senarList);
  </script>
  <script src="{{ asset('assets/js/admin-pesanan-senar.js') }}"></script>
@endsection