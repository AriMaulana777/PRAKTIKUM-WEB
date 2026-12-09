<x-guest-layout>
    @if(session('status'))<div class="alert alert-success py-2">{{ session('status') }}</div>@endif
    <h1 class="h5 mb-3">Masuk</h1>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="form-control @error('email') is-invalid @enderror">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="form-control @error('password') is-invalid @enderror">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="form-check mb-3">
            <input id="remember_me" type="checkbox" name="remember" class="form-check-input">
            <label for="remember_me" class="form-check-label">Ingat saya</label>
        </div>
        <div class="d-flex justify-content-between align-items-center">
            @if(Route::has('password.request'))<a class="small" href="{{ route('password.request') }}">Lupa password?</a>@endif
            <button class="btn btn-dark">Log in</button>
        </div>
    </form>
</x-guest-layout>
