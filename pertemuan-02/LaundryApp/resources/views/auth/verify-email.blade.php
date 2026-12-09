<x-guest-layout>
    <p class="text-secondary small">Verifikasi email Anda melalui tautan yang kami kirim. Belum menerima email?</p>
    @if(session('status') == 'verification-link-sent')<div class="alert alert-success py-2">Tautan verifikasi baru telah dikirim.</div>@endif
    <div class="d-flex justify-content-between">
        <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn btn-dark">Kirim ulang</button></form>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-link text-danger">Logout</button></form>
    </div>
</x-guest-layout>
