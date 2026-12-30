@extends('layouts.guest')

@section('title', 'Masuk Sistem')

@section('content')
<div class="flex min-h-screen flex-col lg:flex-row">
    <!-- Left Column: High-Contrast Navy & Emerald Islamic Branding -->
    <div
        class="relative flex flex-col justify-between overflow-hidden p-8 text-white lg:w-[52%] lg:p-12 islamic-pattern"
        style="background: linear-gradient(135deg, #0E2440 0%, #114357 52%, #065F46 100%);"
    >
        <!-- Header Brand -->
        <div data-enter data-enter-x="-28" class="relative z-10 flex items-center gap-4">
            @if(!empty($school->logo_path))
                <img src="{{ asset('storage/' . $school->logo_path) }}" alt="Logo Madrasah" class="h-14 w-14 rounded-2xl bg-white object-contain p-1.5 shadow-lg ring-2 ring-[#D6AD55]">
            @else
                <x-illustrations.madrasah-emblem class="h-14 w-14 shrink-0 drop-shadow-lg" />
            @endif
            <div>
                <span class="inline-block rounded-full bg-white px-3 py-0.5 text-[11px] font-extrabold tracking-wider text-[#0E2440] shadow-xs">
                    {{ $school->foundation_name }}
                </span>
                <h1 class="mt-1.5 text-xl font-extrabold tracking-wide text-white sm:text-2xl">{{ $school->card_header_title }}</h1>
                <p class="text-xs font-semibold text-[#FDE68A]">{{ $school->madrasah_level }}</p>
            </div>
        </div>

        <!-- Central Illustration -->
        <div class="relative z-10 my-6 flex flex-col items-center text-center">
            <div data-enter class="w-full max-w-md overflow-hidden rounded-3xl border-2 border-[#D6AD55]/60 bg-white/10 p-1.5 shadow-2xl">
                <img
                    src="{{ asset('images/madrasah-login-hero.jpg') }}"
                    alt="Guru Madrasah membimbing siswa dan siswi MIS Darussalam dengan Absensi QR Code"
                    class="h-auto w-full rounded-[20px] object-cover"
                >
            </div>

            <div data-enter class="mt-5 flex flex-wrap items-center justify-center gap-3">
                <div class="flex items-center gap-2 rounded-full border border-white/25 bg-[#091A30]/80 px-3.5 py-1.5 shadow-sm">
                    <x-illustrations.student-boy class="h-7 w-7" />
                    <span class="text-xs font-bold text-white">Siswa Berpeci</span>
                </div>
                <div class="flex items-center gap-2 rounded-full border border-white/25 bg-[#091A30]/80 px-3.5 py-1.5 shadow-sm">
                    <x-illustrations.student-girl class="h-7 w-7" />
                    <span class="text-xs font-bold text-white">Siswi Berjilbab</span>
                </div>
            </div>
        </div>

        <!-- Bottom Tagline Box (High Contrast) -->
        <div data-enter class="relative z-10 rounded-2xl border border-[#D6AD55]/40 bg-[#091A30]/75 p-4 backdrop-blur-xs">
            <p class="text-base font-extrabold text-white sm:text-lg">
                "{{ $school->tagline }}"
            </p>
            <p class="mt-1 text-xs font-medium text-slate-200">{{ $school->address }}</p>
        </div>
    </div>

    <!-- Right Column: Clean High-Contrast Login Form -->
    <div class="flex flex-1 items-center justify-center bg-[#E8F0EC] p-6 sm:p-10 lg:w-[48%]">
        <div data-enter data-enter-x="28" class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-8 shadow-2xl shadow-[#0E2440]/10">
            <div class="mb-7">
                <div class="inline-flex items-center gap-2 rounded-full border border-[#087F5B]/25 bg-[#EAF5EF] px-3 py-1 text-xs font-extrabold text-[#065F46]">
                    <i data-lucide="qr-code" class="h-3.5 w-3.5 text-[#087F5B]"></i>
                    <span>Portal Absensi QR Code</span>
                </div>
                <h2 class="mt-3 text-2xl font-extrabold text-[#0E2440]">Selamat Datang</h2>
                <p class="mt-1 text-sm font-medium text-slate-700">Silakan masuk ke sistem absensi digital.</p>
            </div>

            @if(session('success'))
                <div class="mb-4 rounded-xl border border-emerald-300 bg-[#EAF5EF] px-4 py-3 text-xs font-bold text-[#065F46]">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-800">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-5" x-data="{ showPassword: false, submitting: false }" @submit="submitting = true">
                @csrf

                <div>
                    <label for="login" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-[#0E2440]">Email atau Username</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-600">
                            <i data-lucide="mail" class="h-4.5 w-4.5"></i>
                        </span>
                        <input
                            id="login"
                            type="text"
                            name="login"
                            value="{{ old('login') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="contoh: admin@misdarussalam.sch.id"
                            class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-[#0E2440] placeholder:font-normal placeholder:text-slate-500 outline-none transition focus:border-[#087F5B] focus:ring-3 focus:ring-[#087F5B]/20"
                        >
                    </div>
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-xs font-extrabold uppercase tracking-wider text-[#0E2440]">Kata Sandi</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-600">
                            <i data-lucide="lock" class="h-4.5 w-4.5"></i>
                        </span>
                        <input
                            id="password"
                            :type="showPassword ? 'text' : 'password'"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-11 pr-12 text-sm font-semibold text-[#0E2440] placeholder:font-normal placeholder:text-slate-500 outline-none transition focus:border-[#087F5B] focus:ring-3 focus:ring-[#087F5B]/20"
                        >
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-600 hover:text-[#0E2440]"
                            aria-label="Tampilkan Password"
                        >
                            <i x-show="!showPassword" data-lucide="eye" class="h-4.5 w-4.5"></i>
                            <i x-show="showPassword" data-lucide="eye-off" class="h-4.5 w-4.5" x-cloak></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 font-semibold text-slate-700">
                        <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-400 text-[#087F5B] focus:ring-[#087F5B]">
                        <span>Ingat sesi saya</span>
                    </label>

                    @if($settings->allow_forgot_password)
                        <a href="{{ route('password.request') }}" class="font-extrabold text-[#065F46] hover:underline">Lupa Password?</a>
                    @else
                        <span class="font-semibold text-slate-600" title="Kebijakan admin menonaktifkan reset mandiri">Hubungi Admin jika lupa</span>
                    @endif
                </div>

                <button
                    type="submit"
                    :disabled="submitting"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#087F5B] px-5 py-3.5 text-sm font-extrabold tracking-wider text-white shadow-lg shadow-[#087F5B]/25 transition hover:bg-[#066347] disabled:opacity-60"
                >
                    <i data-lucide="log-in" class="h-4.5 w-4.5"></i>
                    <span x-text="submitting ? 'MEMPROSES...' : 'MASUK'"></span>
                </button>
            </form>

            <div class="mt-6 rounded-2xl border border-[#087F5B]/25 bg-[#EAF5EF] p-3.5 text-[11px] text-[#0E2440]">
                <p class="flex items-center gap-1.5 font-extrabold text-[#065F46]">
                    <i data-lucide="shield-check" class="h-4 w-4 text-[#087F5B]"></i>
                    Keamanan Terlindungi
                </p>
                <p class="mt-1 font-medium text-slate-700">Dilengkapi pembatasan percobaan login, enkripsi kata sandi, dan proteksi sesi aktif.</p>
            </div>
        </div>
    </div>
</div>
@endsection
