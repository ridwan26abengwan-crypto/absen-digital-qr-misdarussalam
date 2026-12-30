@extends('layouts.guest')

@section('title', 'Verifikasi OTP Admin')

@section('content')
<div class="flex min-h-screen items-center justify-center bg-[#F5F8F7] p-6 islamic-pattern-subtle">
    <div data-enter class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-8 shadow-xl">
        <div class="text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#17365D] text-[#D6AD55] shadow-md">
                <i data-lucide="shield-alert" class="h-7 w-7"></i>
            </div>
            <h1 class="mt-4 text-xl font-extrabold text-[#17365D]">Verifikasi OTP Administrator</h1>
            <p class="mt-1 text-xs text-slate-500">Masukkan 6 digit kode OTP untuk melanjutkan akses panel admin {{ $school->card_header_title }}.</p>
        </div>

        @if(session('success'))
            <div class="mt-4 rounded-xl border border-emerald-200 bg-[#EAF5EF] px-4 py-3 text-xs font-semibold text-[#087F5B]">
                {{ session('success') }}
            </div>
        @endif

        @if($devOtpPreview)
            <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                <p class="font-bold">Mode Lokal (MAIL_MAILER=log):</p>
                <p class="mt-0.5">Kode OTP Anda: <span class="font-mono text-base font-extrabold tracking-widest">{{ $devOtpPreview }}</span></p>
            </div>
        @endif

        @if($errors->any())
            <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('otp.verify') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="otp" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#17365D]">Kode OTP (6 Digit)</label>
                <input
                    id="otp"
                    type="text"
                    name="otp"
                    maxlength="6"
                    inputmode="numeric"
                    required
                    autofocus
                    placeholder="000000"
                    class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] py-3 text-center font-mono text-2xl font-extrabold tracking-[0.4em] text-[#17365D] outline-none focus:border-[#087F5B] focus:bg-white"
                >
            </div>

            <button type="submit" class="w-full rounded-xl bg-[#087F5B] py-3 text-sm font-bold text-white shadow-md hover:bg-[#066347]">
                Verifikasi &amp; Lanjutkan
            </button>
        </form>

        <div class="mt-5 flex items-center justify-between text-xs">
            <form method="POST" action="{{ route('otp.resend') }}">
                @csrf
                <button type="submit" class="font-bold text-[#087F5B] hover:underline">Kirim Ulang Kode OTP</button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="font-semibold text-slate-500 hover:text-rose-600">Keluar</button>
            </form>
        </div>
    </div>
</div>
@endsection
