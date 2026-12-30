@extends('layouts.guest')

@section('title', 'Lupa Kata Sandi')

@section('content')
<div class="flex min-h-screen items-center justify-center bg-[#F5F8F7] p-6 islamic-pattern-subtle">
    <div data-enter class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-8 shadow-xl">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#087F5B] hover:underline">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke Login
        </a>

        <h1 class="mt-4 text-xl font-extrabold text-[#17365D]">Lupa Kata Sandi</h1>
        <p class="mt-1 text-xs text-slate-500">Pengaturan ulang kata sandi mengikuti kebijakan keamanan Admin {{ $school->card_header_title }}.</p>

        @if(session('success'))
            <div class="mt-4 rounded-xl border border-emerald-200 bg-[#EAF5EF] px-4 py-3 text-xs font-semibold text-[#087F5B]">
                {{ session('success') }}
            </div>
        @endif

        @if(session('dev_reset_link'))
            <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 break-all">
                <p class="font-bold">Link Reset (MAIL_MAILER=log):</p>
                <a href="{{ session('dev_reset_link') }}" class="underline font-semibold">{{ session('dev_reset_link') }}</a>
            </div>
        @endif

        @if($errors->any())
            <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        @if($settings->allow_forgot_password)
            <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-[#17365D]">Email Terdaftar</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="nama@misdarussalam.sch.id" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-4 py-3 text-sm outline-none focus:border-[#087F5B] focus:bg-white">
                </div>
                <button type="submit" class="w-full rounded-xl bg-[#087F5B] py-3 text-sm font-bold text-white hover:bg-[#066347]">
                    Proses Reset Kata Sandi
                </button>
            </form>
        @else
            <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
                Fitur lupa kata sandi mandiri saat ini dinonaktifkan oleh Administrator. Silakan hubungi Operator Madrasah untuk reset akun.
            </div>
        @endif
    </div>
</div>
@endsection
