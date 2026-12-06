<x-guest-layout>
    <p class="text-secondary small">Ini area aman. Konfirmasi password Anda sebelum melanjutkan.</p>
    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" class="form-control @error('password') is-invalid @enderror">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button class="btn btn-dark">Konfirmasi</button>
    </form>
</x-guest-layout>
