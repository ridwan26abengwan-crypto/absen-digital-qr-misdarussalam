@extends('layouts.app')

@section('title', 'Keamanan & Audit Log')
@section('page_title', 'Keamanan Sistem & Log Audit')
@section('page_subtitle', 'Konfigurasi OTP Administrator, kebijakan reset kata sandi, backup database, dan jejak aktivitas')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Security Policy Form -->
        <div class="mi-card p-6">
            <h3 class="mb-4 text-sm font-extrabold text-[#17365D]">Kebijakan Keamanan &amp; OTP</h3>
            <form method="POST" action="{{ route('settings.security.update') }}" class="space-y-4">
                @csrf
                <label class="flex items-start gap-3 rounded-2xl border border-slate-100 bg-[#F5F8F7] p-4 text-xs">
                    <input type="checkbox" name="require_admin_otp" value="1" @checked($settings->require_admin_otp) class="mt-0.5 h-4 w-4 rounded text-[#087F5B]">
                    <div>
                        <p class="font-bold text-[#17365D]">Wajibkan Verifikasi OTP untuk Login Admin</p>
                        <p class="mt-0.5 text-slate-500">Saat diaktifkan, akun Admin diminta memasukkan kode OTP 6 digit setelah memasukkan password.</p>
                    </div>
                </label>

                <label class="flex items-start gap-3 rounded-2xl border border-slate-100 bg-[#F5F8F7] p-4 text-xs">
                    <input type="checkbox" name="allow_forgot_password" value="1" @checked($settings->allow_forgot_password) class="mt-0.5 h-4 w-4 rounded text-[#087F5B]">
                    <div>
                        <p class="font-bold text-[#17365D]">Izinkan Fitur Lupa Kata Sandi Mandiri</p>
                        <p class="mt-0.5 text-slate-500">Jika dinonaktifkan, reset kata sandi hanya dapat dilakukan langsung oleh Admin melalui Manajemen Akun.</p>
                    </div>
                </label>

                <div class="text-right">
                    <button type="submit" class="rounded-xl bg-[#087F5B] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#066347]">Simpan Kebijakan Keamanan</button>
                </div>
            </form>
        </div>

        <!-- Database Backup & Security Checklist -->
        <div class="mi-card p-6 flex flex-col justify-between">
            <div>
                <h3 class="mb-3 text-sm font-extrabold text-[#17365D]">Status Proteksi Aplikasi</h3>
                <ul class="space-y-2 text-xs text-slate-600">
                    <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-[#087F5B]"></i> Hashing Password Bcrypt (tanpa plaintext)</li>
                    <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-[#087F5B]"></i> CSRF Token, XSS Escaping &amp; Prepared SQL (Eloquent)</li>
                    <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-[#087F5B]"></i> Rate Limiting Login (maks. 5 percobaan/menit)</li>
                    <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-[#087F5B]"></i> Token QR Acak Opaque (tanpa data pribadi siswa)</li>
                    <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-[#087F5B]"></i> Unique Constraint DB + Transaksi Anti-Absensi Ganda</li>
                </ul>
            </div>

            <div class="mt-5 border-t border-slate-100 pt-4">
                <a href="{{ route('settings.backup') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#17365D] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#102642]">
                    <i data-lucide="database-backup" class="h-4 w-4 text-[#D6AD55]"></i>
                    <span>Unduh Backup Database (.sql)</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Audit Logs -->
    <div class="mi-card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-[#F5F8F7] px-5 py-3.5">
            <h3 class="text-sm font-extrabold text-[#17365D]">Catatan Audit Sistem (Audit Log)</h3>
            <form method="GET" action="{{ route('settings.security') }}" class="flex items-center gap-2">
                <input type="text" name="action" value="{{ request('action') }}" placeholder="Filter aksi (mis. auth, qr, attendance)..." class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs">
                <button type="submit" class="rounded-xl bg-[#17365D] px-3 py-1.5 text-xs font-bold text-white">Filter</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-100 text-[11px] font-bold uppercase text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Pengguna</th>
                        <th class="px-4 py-3">Aksi</th>
                        <th class="px-4 py-3">Deskripsi</th>
                        <th class="px-4 py-3">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($auditLogs as $log)
                        <tr class="hover:bg-[#F5F8F7]/60">
                            <td class="px-4 py-2.5 whitespace-nowrap text-slate-500">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="px-4 py-2.5 font-semibold text-[#17365D]">{{ $log->user?->name ?? 'Tamu / Sistem' }}</td>
                            <td class="px-4 py-2.5 font-mono text-[11px] text-[#087F5B]">{{ $log->action }}</td>
                            <td class="px-4 py-2.5 text-slate-700">{{ $log->description }}</td>
                            <td class="px-4 py-2.5 font-mono text-[11px] text-slate-400">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada catatan audit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($auditLogs->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $auditLogs->links() }}</div>
        @endif
    </div>
</div>
@endsection
