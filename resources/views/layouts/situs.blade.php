<!DOCTYPE html>
<html lang="id" class="overflow-y-scroll">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('judul', 'BerbagiYuk')</title>
  @include('partials.head-asset')
  @if (auth()->check() && auth()->user()->foto_profil && auth()->user()->hasVerifiedEmail() && session('pin_ok'))
    <link rel="preload" as="image" href="{{ \App\Support\Gambar::url(auth()->user()->foto_profil) }}" fetchpriority="high">
  @endif
  @yield('preload')
</head>
<body class="site-publik flex min-h-screen flex-col bg-gray-50 text-gray-800 font-sans">

@include('partials.navbar-publik')

<main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6">
  @yield('isi')
</main>

@include('partials.footer')
@include('partials.toast')
@include('partials.sukses')
@include('partials.interaksi')
@include('partials.notifikasi-toast')
</body>
</html>
