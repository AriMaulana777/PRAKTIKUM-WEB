<x-guest-layout>
    <h1 class="h5 mb-2">Lupa password</h1>
    <p class="text-secondary small">Masukkan email Anda dan kami kirim tautan untuk mengatur ulang password.</p>
    @if(session('status'))<div class="alert alert-success py-2">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="form-control @error('email') is-invalid @enderror">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="d-flex justify-content-between align-items-center">
            <a class="small" href="{{ route('login') }}">Kembali</a>
            <button class="btn btn-dark">Kirim tautan</button>
        </div>
    </form>
</x-guest-layout>
