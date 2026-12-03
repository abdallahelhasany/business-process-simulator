@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="login-wrap">
    <div class="card">
        <h1 style="font-size:22px;margin-bottom:4px">Sign in</h1>
        <p class="muted" style="margin-bottom:20px">Model a process, find where work piles up.</p>
        <form method="post" action="{{ route('login.attempt') }}">
            @csrf
            <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>@error('email')<div class="error">{{ $message }}</div>@enderror</div>
            <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required>@error('password')<div class="error">{{ $message }}</div>@enderror</div>
            <button class="btn" type="submit">Sign in</button>
        </form>
        <p class="demo-note">
            <strong>Demo accounts</strong><br>
            demo@example.com (analyst)<br>
            Password: <span class="pw">password</span>
        </p>
    </div>
</div>
@endsection
