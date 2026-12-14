@extends('layouts.app')
@section('title', 'Login Petugas')
@section('content')
<div class="card" style="max-width:420px;margin:40px auto">
    <h1>Login Petugas</h1>
    <p class="muted">Untuk operator sekolah dan asesor.</p>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="field"><label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label></div>
        <button class="btn primary block">Masuk</button>
    </form>
    @if (app()->environment('local'))
        <div class="alert info small" style="margin:16px 0 0">
            Akun demo (password: <code>password</code>)<br>
            Operator: <code>operator@sekolah.test</code><br>
            Asesor: <code>asesor@sekolah.test</code>
        </div>
    @endif
</div>
@endsection
