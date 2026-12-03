<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · CartonFlow</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-page">
<main class="login-card">
    <a class="brand login-brand" href="{{ route('login') }}"><span class="brand-mark">CF</span><span><strong>CartonFlow</strong><small>WAREHOUSE TRACKING</small></span></a>
    <p class="eyebrow">CARTON PROCESS TRACKING SYSTEM</p>
    <h1>Selamat datang</h1>
    <p class="muted">Masuk untuk melanjutkan pemantauan proses karton.</p>
    @if($errors->any())<div class="alert danger" role="alert">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('login.store') }}" class="form-stack">
        @csrf
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@perusahaan.com" required autofocus autocomplete="username">
        </label>
        <label>Kata sandi
            <input type="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password">
        </label>
        <label class="check-row"><input type="checkbox" name="remember"> Ingat saya</label>
        <button class="button primary full-width" type="submit">Masuk ke dashboard <span>→</span></button>
    </form>
    <p class="login-foot">Akses prototipe terbatas untuk pengguna terdaftar.</p>
</main>
</body>
</html>
