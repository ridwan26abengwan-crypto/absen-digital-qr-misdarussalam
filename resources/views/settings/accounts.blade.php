@extends('layouts.app')

@section('title', 'Manajemen Akun')
@section('page_title', 'Manajemen Akun & Hak Akses')
@section('page_subtitle', 'Kelola akun Admin / Operator, Kepala Madrasah, dan Guru beserta konfigurasi OTP')

@section('content')
<div class="space-y-6" x-data="{ addModal: false, editModal: false, editUser: { id: null, name: '', username: '', email: '', role_id: 1, is_active: true, otp_enabled: false } }">
    <div class="flex justify-end">
        <button @click="addModal = true" class="inline-flex items-center gap-2 rounded-xl bg-[#087F5B] px-4 py-2.5 text-xs font-bold text-white shadow-md hover:bg-[#066347]">
            <i data-lucide="user-plus" class="h-4 w-4"></i>
            <span>Tambah Akun Pengguna</span>
        </button>
    </div>

    <div class="mi-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-[#F5F8F7] text-[11px] font-bold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Username &amp; Email</th>
                        <th class="px-4 py-3">Peran (Role)</th>
                        <th class="px-4 py-3">OTP Admin</th>
                        <th class="px-4 py-3">Status &amp; Login Terakhir</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr class="hover:bg-[#F5F8F7]/60">
                            <td class="px-4 py-3 font-bold text-[#17365D]">{{ $u->name }}</td>
                            <td class="px-4 py-3">
                                <p class="font-mono font-semibold">@ {{ $u->username }}</p>
                                <p class="text-[11px] text-slate-500">{{ $u->email }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-[#EAF5EF] px-2.5 py-0.5 text-[10px] font-bold text-[#087F5B]">{{ $u->role?->display_name }}</span>
                            </td>
                            <td class="px-4 py-3">{{ $u->otp_enabled ? 'Aktif' : 'Nonaktif' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $u->is_active ? 'bg-emerald-100 text-[#087F5B]' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                                <p class="mt-0.5 text-[10px] text-slate-400">{{ $u->last_login_at?->diffForHumans() ?? 'Belum pernah login' }}</p>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    type="button"
                                    x-on:click="editUser = {
                                        id: {{ $u->id }},
                                        name: @js($u->name),
                                        username: @js($u->username),
                                        email: @js($u->email),
                                        role_id: {{ $u->role_id }},
                                        is_active: {{ $u->is_active ? 'true' : 'false' }},
                                        otp_enabled: {{ $u->otp_enabled ? 'true' : 'false' }}
                                    }; editModal = true"
                                    class="rounded-lg border border-slate-200 px-3 py-1.5 text-[11px] font-bold text-[#17365D] hover:bg-slate-50"
                                >
                                    Edit
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Account Modal -->
    <div x-show="addModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4" x-cloak>
        <div @click.outside="addModal = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
            <h3 class="mb-4 text-base font-extrabold text-[#17365D]">Tambah Akun Pengguna</h3>
            <form method="POST" action="{{ route('settings.accounts.store') }}" class="space-y-3.5">
                @csrf
                <div><label class="mb-1 block text-xs font-bold">Nama Lengkap</label><input type="text" name="name" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs"></div>
                <div><label class="mb-1 block text-xs font-bold">Username</label><input type="text" name="username" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs"></div>
                <div><label class="mb-1 block text-xs font-bold">Email</label><input type="email" name="email" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs"></div>
                <div>
                    <label class="mb-1 block text-xs font-bold">Peran (Role)</label>
                    <select name="role_id" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="mb-1 block text-xs font-bold">Kata Sandi (min. 8)</label><input type="password" name="password" required minlength="8" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs"></div>
                <div><label class="mb-1 block text-xs font-bold">Konfirmasi Kata Sandi</label><input type="password" name="password_confirmation" required minlength="8" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs"></div>
                <label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="otp_enabled" value="1" class="rounded text-[#087F5B]"> Aktifkan OTP Login (khusus Admin)</label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#087F5B] px-4 py-2 text-xs font-bold text-white">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Account Modal -->
    <div x-show="editModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4" x-cloak>
        <div @click.outside="editModal = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
            <h3 class="mb-4 text-base font-extrabold text-[#17365D]">Edit Akun</h3>
            <form method="POST" :action="`{{ url('/pengaturan/akun') }}/${editUser.id}`" class="space-y-3.5">
                @csrf
                @method('PUT')
                <div><label class="mb-1 block text-xs font-bold">Nama Lengkap</label><input type="text" name="name" x-model="editUser.name" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs"></div>
                <div><label class="mb-1 block text-xs font-bold">Username</label><input type="text" name="username" x-model="editUser.username" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs"></div>
                <div><label class="mb-1 block text-xs font-bold">Email</label><input type="email" name="email" x-model="editUser.email" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs"></div>
                <div>
                    <label class="mb-1 block text-xs font-bold">Peran (Role)</label>
                    <select name="role_id" x-model="editUser.role_id" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="mb-1 block text-xs font-bold">Password Baru (kosongkan jika tetap)</label><input type="password" name="password" minlength="8" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs"></div>
                <div class="flex flex-wrap gap-4 pt-1 text-xs font-semibold">
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" x-model="editUser.is_active" class="rounded text-[#087F5B]"> Akun Aktif</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="otp_enabled" value="1" x-model="editUser.otp_enabled" class="rounded text-[#087F5B]"> OTP Login</label>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#087F5B] px-4 py-2 text-xs font-bold text-white">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
