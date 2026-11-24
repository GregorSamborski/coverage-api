@extends('layouts.admin')

@section('title', 'Login')

@section('content')
<div class="auth-page">
    <main class="card auth-card">
        <h1>Coverage API</h1>
        <p class="subtitle">Administrator login</p>

        <form method="POST" action="{{ route('admin.login') }}">
            @csrf

            <div class="form-group">
                <label for="email">Email</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    autocomplete="username"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
            </div>

            @error('email')
                <p class="error">{{ $message }}</p>
            @enderror

            <button type="submit" class="button-full">
                Sign in
            </button>
        </form>
    </main>
</div>
@endsection
