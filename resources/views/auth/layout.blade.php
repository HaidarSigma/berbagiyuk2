<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('judul') - BerbagiYuk</title>
  @include('partials.head-asset')
  @yield('head')
</head>
<body class="by-auth-body min-h-screen flex items-center justify-center p-4 font-sans text-gray-800">
  <div class="by-auth-card p-8 w-full max-w-sm space-y-4">
    <a href="/" class="flex items-center gap-2.5 pb-2 border-b border-gray-100">
      <img src="{{ asset('img/logo-berbagiyuk.png') }}" alt="" class="h-9 w-9 object-contain">
      <span>
        <span class="block text-base font-extrabold text-green-800 leading-none">BerbagiYuk</span>
        <span class="block text-[11px] text-gray-500 mt-0.5">Berbagi Sedikit, Berarti Banyak.</span>
      </span>
    </a>
    @yield('isi')
  </div>
  @include('partials.interaksi')
  @include('partials.tombol-tema', ['melayang' => true])
</body>
</html>
