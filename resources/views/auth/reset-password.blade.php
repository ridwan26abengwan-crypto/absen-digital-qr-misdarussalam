@extends('layouts.guest')

@section('title', 'Reset Kata Sandi')

@section('content')
<div class="flex min-h-screen items-center justify-center bg-[#F5F8F7] p-6 islamic-pattern-subtle">
    <div data-enter class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-8 shadow-xl">
        <h1 class="text-xl font-extrabold text-[#17365D]">Buat Kata Sandi Baru</h1>
        <p class="mt-1 text-xs text-slate-500">Masukkan kata sandi baru minimal 8 karakter untuk akun {{ $school->card_header_title }}.</p>

        @if($errors->any())
            <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Email</label>
                <input type="email" name="email" value="{{ old('email', $email) }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Kata Sandi Baru</label>
                <input type="password" name="password" required minlength="8" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Konfirmasi Kata Sandi</label>
                <input type="password" name="password_confirmation" required minlength="8" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-4 py-2.5 text-sm">
            </div>
            <button type="submit" class="w-full rounded-xl bg-[#087F5B] py-3 text-sm font-bold text-white hover:bg-[#066347]">
                Simpan Kata Sandi Baru
            </button>
        </form>
    </div>
</div>
@endsection
