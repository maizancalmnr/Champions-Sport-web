@extends('layouts.admin')

@section('title', 'Profil')

@section('css')
<link rel="stylesheet" href="{{ asset('assets/css/admin-profil.css') }}" />
@endsection

@section('content')
<div class="page-head">
  <h1>Profil</h1>
  <p>Kelola akun dan keamanan.</p>
</div>

<div class="grid">
  <!-- Kartu profil kiri -->
  <aside class="side-card ios-glass">
    <div class="avatar-big">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</div>
    <div>
      <h2 id="profilNama">{{ $user->name }}</h2>
      <div class="email" id="profilEmail">{{ $user->email }}</div>
      <div class="role">{{ $roleLabel }}</div>
    </div>
    <div class="side-actions">
      <a href="{{ route('beranda') }}" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24">
          <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
          <polyline points="15 3 21 3 21 9"></polyline>
          <line x1="10" y1="14" x2="21" y2="3"></line>
        </svg>
        Lihat toko publik
      </a>
      <button type="button" class="danger" id="logoutBtn">
        <svg viewBox="0 0 24 24">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
          <polyline points="16 17 21 12 16 7"></polyline>
          <line x1="21" y1="12" x2="9" y2="12"></line>
        </svg>
        Keluar
      </button>
    </div>
  </aside>

  <!-- Form kanan -->
  <div class="content">
    <!-- Data pribadi -->
    <section class="card ios-glass" aria-labelledby="dataTitle">
      <div class="card-head">
        <div>
          <h2 id="dataTitle">Data pribadi</h2>
          <p>Nama dan kontak yang tampil di sistem internal.</p>
        </div>
      </div>

      <div class="form-error" id="errData" role="alert"></div>
      <div class="form-success" id="okData" role="status"></div>

      <form id="formData" novalidate>
        <div class="field">
          <label for="fNama">Nama lengkap</label>
          <input
            type="text"
            id="fNama"
            name="nama"
            value="{{ $user->name }}"
            autocomplete="name"
            required
          />
        </div>

        <div class="grid2">
          <div class="field">
            <label for="fEmail">Email</label>
            <input
              type="email"
              id="fEmail"
              name="email"
              value="{{ $user->email }}"
              autocomplete="email"
              required
            />
          </div>
          <div class="field">
            <label for="fHp">Nomor WhatsApp</label>
            <input
              type="tel"
              id="fHp"
              name="hp"
              value="{{ $user->phone }}"
              placeholder="081234567890"
              autocomplete="tel"
              required
            />
          </div>
        </div>

        <div class="field">
          <label for="fEmail2">Email toko (publik)</label>
          <input
            type="email"
            id="fEmail2"
            name="email_toko"
            value="{{ $user->store_email }}"
            autocomplete="email"
          />
          <div class="hint">
            Alamat ini yang muncul di footer toko publik.
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn-primary">
            Simpan perubahan
          </button>
        </div>
      </form>
    </section>

    <!-- Ubah kata sandi -->
    <section class="card ios-glass" aria-labelledby="pwTitle">
      <div class="card-head">
        <div>
          <h2 id="pwTitle">Kata sandi</h2>
          <p>Ubah kata sandi secara berkala untuk menjaga keamanan akun.</p>
        </div>
      </div>

      <div class="form-error" id="errPw" role="alert"></div>
      <div class="form-success" id="okPw" role="status"></div>

      <form id="formPw" novalidate>
        <div class="field">
          <label for="fPwLama">Kata sandi saat ini</label>
          <input
            type="password"
            id="fPwLama"
            autocomplete="current-password"
            required
          />
        </div>

        <div class="grid2">
          <div class="field">
            <label for="fPwBaru">Kata sandi baru</label>
            <input
              type="password"
              id="fPwBaru"
              autocomplete="new-password"
              required
            />
            <div class="hint">Minimal 8 karakter.</div>
          </div>
          <div class="field">
            <label for="fPwUlang">Ulangi kata sandi baru</label>
            <input
              type="password"
              id="fPwUlang"
              autocomplete="new-password"
              required
            />
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn-primary">
            Ubah kata sandi
          </button>
        </div>
      </form>
    </section>

    <!-- Info toko (statis) -->
    <section class="store-info ios-glass" aria-labelledby="storeTitle">
      <div class="card-head">
        <div>
          <h2 id="storeTitle">Info toko</h2>
          <p>
            Data ini tampil di halaman Toko Kami. Hubungi tim developer
            untuk mengubahnya.
          </p>
        </div>
      </div>
      <div class="store-row">
        <div class="lbl">Nama</div>
        <div>Champions Sports Gowa</div>
      </div>
      <div class="store-row">
        <div class="lbl">Alamat</div>
        <div>
          Jl. H. Agus Salim No.16, Bonto Bontoa, Somba Opu, Kabupaten
          Gowa, Sulawesi Selatan 92111
        </div>
      </div>
      <div class="store-row">
        <div class="lbl">Jam buka</div>
        <div>
          Senin – Sabtu: 10.00 – 20.00 WITA<br />Minggu: 11.00 – 18.00
          WITA
        </div>
      </div>
      <div class="store-row">
        <div class="lbl">Telepon</div>
        <div>0852-3456-3169</div>
      </div>
    </section>
  </div>
</div>

<div
  class="toast ios-glass"
  id="toast"
  role="status"
  aria-live="polite"
></div>

<!-- Form logout tersembunyi (POST + CSRF) -->
<form id="logoutForm" method="POST" action="{{ route('logout') }}" style="display:none">
  @csrf
</form>
@endsection

@section('js')
<script>
  window.dbProfil = {
    dataUrl: @json(route('admin.profil.data')),
    passwordUrl: @json(route('admin.profil.password')),
  };
</script>
<script src="{{ asset('assets/js/admin-profil.js') }}"></script>
@endsection