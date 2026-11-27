@php
  $authUser = auth()->user();
  $navInisial = strtoupper(mb_substr($authUser->name ?? 'A', 0, 1));
  $navRole = match ($authUser->role ?? '') {
      'admin' => 'Pemilik',
      'keluarga' => 'Keluarga',
      default => 'Akun',
  };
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
    <!-- Yield untuk CSS tambahan per halaman -->
    @yield('css')
  </head>
  <body>
    <header>
      <div class="nav-container ios-glass">
        <a href="{{ url('/admin/dashboard') }}" class="logo"
          >Champ<span class="logo-dot"></span>ons<small>Admin</small></a
        >
        <nav class="nav-links" aria-label="Menu admin">
          <a href="{{ url('/admin/kasir') }}" @if(request()->is('admin/kasir*')) aria-current="page" @endif>Kasir</a>
          <a href="{{ url('/admin/dashboard') }}" @if(request()->is('admin/dashboard*')) aria-current="page" @endif>Dashboard</a>
          <a href="{{ url('/admin/pesanan-senar') }}" @if(request()->is('admin/pesanan-senar*')) aria-current="page" @endif>Pesanan senar</a>
          <a href="{{ url('/admin/produk') }}" @if(request()->is('admin/produk*')) aria-current="page" @endif>Produk</a>
          <a href="{{ url('/admin/stok') }}" @if(request()->is('admin/stok*')) aria-current="page" @endif>Stok masuk</a>
          <a href="{{ url('/admin/laporan-penjualan') }}" @if(request()->is('admin/laporan-penjualan*')) aria-current="page" @endif>Laporan</a>
          <a href="{{ url('/admin/piutang') }}" @if(request()->is('admin/piutang*')) aria-current="page" @endif>Piutang</a>
        </nav>
        <a href="{{ url('/admin/profil') }}" class="user-chip" aria-label="Profil akun" @if(request()->is('admin/profil*')) aria-current="page" @endif
          ><span class="avatar">{{ $navInisial }}</span><span>{{ $navRole }}</span></a
        >
      </div>
    </header>

    <main>
      <!-- Tempat konten halaman akan dimuat -->
      @yield('content')
    </main>

    <!-- Yield untuk JS tambahan per halaman -->
    @yield('js')
  </body>
</html>