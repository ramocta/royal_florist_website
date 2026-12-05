@extends('layouts.auth')
@section('title', 'Lupa Password')

@section('content')
    <h2>Lupa Password</h2>
    <p class="sub">Masukkan email akun Anda, kami akan mengirimkan link untuk mereset password</p>

    @if (session('success'))
        <div class="alert ok">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert error">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="row">
            <span class="ico">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
            </span>
            <div class="fld">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Email" value="{{ old('email') }}" required autofocus>
            </div>
        </div>

        <button type="submit" class="btn">
            Kirim Link Reset
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
    </form>

    <div class="alt">Ingat password Anda? <a href="{{ route('login') }}">Kembali ke login</a></div>
@endsection