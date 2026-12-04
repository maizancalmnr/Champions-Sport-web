@php
  $authUser = auth()->user();
  $navInisial = strtoupper(mb_substr($authUser->name ?? 'A', 0, 1));
  $navRole = match ($authUser->role ?? '') {
      'admin' => 'Pemilik',
      'keluarga' => 'Keluarga',
      default => 'Akun',
  };

  $isStaff = in_array($authUser->role ?? '', ['admin', 'keluarga'], true);

  // Daftar menu: [label, pola route, url]
  // Pembeli hanya melihat profilnya, bukan menu operasional toko.
  $menu = $isStaff ? [
      ['Kasir', 'admin/kasir', '/admin/kasir'],
      ['Dashboard', 'admin/dashboard', '/admin/dashboard'],
      ['Pesanan senar', 'admin/pesanan-senar', '/admin/pesanan-senar'],
      ['Produk', 'admin/produk', '/admin/produk'],
      ['Stok masuk', 'admin/stok', '/admin/stok'],
      ['Laporan', 'admin/laporan-penjualan', '/admin/laporan-penjualan'],
      ['Piutang', 'admin/piutang', '/admin/piutang'],
  ] : [];

  // Nama halaman yang sedang dibuka (ditulis di tombol sidebar)
  $halamanAktif = request()->is('admin/profil*') ? 'Profil' : 'Menu';
  foreach ($menu as $m) {
      if (request()->is($m[1] . '*')) {
          $halamanAktif = $m[0];
          break;
      }
  }
@endphp
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') - Champions Sports Gowa</title>
    <meta name="robots" content="noindex, nofollow" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/admin-sidebar.css') }}" />
    <!-- Yield untuk CSS tambahan per halaman -->
    @yield('css')
  </head>
  <body>
    <!-- Tombol pembuka sidebar -->
    <button
      type="button"
      class="sb-toggle ios-glass"
      id="sbToggle"
      aria-expanded="false"
      aria-controls="sbPanel"
      aria-label="Buka menu admin"
    >
      <span>{{ $halamanAktif }}</span>
      <span class="sb-toggle-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24">
          <line x1="4" y1="7" x2="20" y2="7"></line>
          <line x1="4" y1="12" x2="20" y2="12"></line>
          <line x1="4" y1="17" x2="20" y2="17"></line>
        </svg>
      </span>
    </button>

    <div class="sb-backdrop" id="sbBackdrop"></div>

    <!-- Sidebar kaca -->
    <aside
      class="sb-panel ios-glass"
      id="sbPanel"
      role="dialog"
      aria-modal="true"
      aria-label="Menu admin"
    >
      <div class="sb-head">
        <a href="{{ url('/admin/dashboard') }}" class="sb-logo"
          >Champ<span class="sb-logo-dot"></span>ons<small>{{ $isStaff ? 'Admin' : 'Akun' }}</small></a
        >
        <button type="button" class="sb-close" id="sbClose">Tutup</button>
      </div>

      <nav class="sb-nav" aria-label="Menu admin">
        @foreach ($menu as $m)
          <a
            href="{{ url($m[2]) }}"
            class="sb-link"
            @if(request()->is($m[1] . '*')) aria-current="page" @endif
            >{{ $m[0] }}</a
          >
        @endforeach
      </nav>

      <div class="sb-foot">
        <a
          href="{{ url('/admin/profil') }}"
          class="sb-user"
          aria-label="Profil akun"
          @if(request()->is('admin/profil*')) aria-current="page" @endif
          ><span class="sb-avatar">{{ $navInisial }}</span
          ><span>{{ $navRole }}</span></a
        >
      </div>
    </aside>

    <main>
      <!-- Tempat konten halaman akan dimuat -->
      @yield('content')
    </main>

    <script>
      (function () {
        var btn = document.getElementById("sbToggle");
        var panel = document.getElementById("sbPanel");
        var back = document.getElementById("sbBackdrop");
        var closeBtn = document.getElementById("sbClose");

        function buka() {
          panel.classList.add("open");
          back.classList.add("show");
          document.body.classList.add("sb-lock");
          btn.setAttribute("aria-expanded", "true");
          setTimeout(function () {
            closeBtn.focus();
          }, 50);
        }

        function tutup() {
          if (!panel.classList.contains("open")) return;
          panel.classList.remove("open");
          back.classList.remove("show");
          document.body.classList.remove("sb-lock");
          btn.setAttribute("aria-expanded", "false");
          btn.focus();
        }

        btn.addEventListener("click", function () {
          panel.classList.contains("open") ? tutup() : buka();
        });
        closeBtn.addEventListener("click", tutup);
        back.addEventListener("click", tutup);
        document.addEventListener("keydown", function (e) {
          if (e.key === "Escape") tutup();
        });
      })();
    </script>

    <!-- Yield untuk JS tambahan per halaman -->
    @yield('js')
  </body>
</html>