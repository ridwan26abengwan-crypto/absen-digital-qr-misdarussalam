@extends('layouts.app')

@section('title', 'Data Guru')
@section('page_title', 'Data Guru & Wali Kelas')
@section('page_subtitle', 'Kelola pendidik, akun akses guru, izin absensi manual, dan penugasan wali kelas')

@section('content')
@php $isAdmin = auth()->user()?->isAdmin(); @endphp

<div
    class="space-y-5"
    x-data="{
        createModal: false,
        editModal: false,
        resetModal: false,
        editData: {
            id: null, full_name: '', nip_nuptk: '', gender: 'L', address: '',
            phone: '', email: '', position: 'Guru Kelas', username: '',
            classroom_id: '', can_manual_attendance: true, is_active: true
        },
        resetTarget: { id: null, name: '' },
        openEdit(teacher) {
            this.editData = { ...teacher };
            this.editModal = true;
        },
        openReset(id, name) {
            this.resetTarget = { id, name };
            this.resetModal = true;
        }
    }"
>
    <!-- Filter & Add Bar -->
    <div class="mi-card p-4 sm:p-5">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <form method="GET" action="{{ route('teachers.index') }}" class="flex flex-1 items-center gap-2">
                <div class="relative flex-1 max-w-md">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama guru, NIP/NUPTK, email, jabatan..." class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] py-2.5 pl-10 pr-4 text-xs outline-none focus:border-[#087F5B] focus:bg-white">
                </div>
                <button type="submit" class="rounded-xl bg-[#17365D] px-4 py-2.5 text-xs font-bold text-white">Cari</button>
            </form>

            @if($isAdmin)
                <button @click="createModal = true" class="inline-flex items-center gap-2 rounded-xl bg-[#087F5B] px-4 py-2.5 text-xs font-bold text-white shadow-md hover:bg-[#066347]">
                    <i data-lucide="user-plus" class="h-4 w-4"></i>
                    <span>Tambah Guru &amp; Akun</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Teachers Table -->
    <div class="mi-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-[#F5F8F7] text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5">Guru / Pendidik</th>
                        <th class="px-4 py-3.5">NIP / NUPTK</th>
                        <th class="px-4 py-3.5">Jabatan &amp; Kelas Diampu</th>
                        <th class="px-4 py-3.5">Akun &amp; Hak Akses</th>
                        <th class="px-4 py-3.5">Status</th>
                        @if($isAdmin)
                            <th class="px-4 py-3.5 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($teachers as $teacher)
                        <tr class="hover:bg-[#F5F8F7]/60">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if($teacher->photo_url)
                                        <img src="{{ $teacher->photo_url }}" alt="{{ $teacher->full_name }}" class="h-10 w-10 rounded-xl object-cover">
                                    @else
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#17365D] font-bold text-[#D6AD55]">
                                            {{ strtoupper(substr($teacher->full_name, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-bold text-[#17365D]">{{ $teacher->full_name }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $teacher->email }} &bull; {{ $teacher->phone ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-slate-700">{{ $teacher->nip_nuptk ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-[#17365D]">{{ $teacher->position }}</p>
                                <p class="text-[11px] text-[#087F5B]">
                                    Wali: {{ $teacher->classrooms->pluck('name')->implode(', ') ?: 'Belum ditugaskan' }}
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-mono text-[11px] font-bold text-slate-700">@ {{ $teacher->user?->username ?? '-' }}</p>
                                <span class="mt-0.5 inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $teacher->can_manual_attendance ? 'bg-[#EAF5EF] text-[#087F5B]' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $teacher->can_manual_attendance ? 'Izin Absen Manual' : 'Hanya Monitoring' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $teacher->is_active ? 'bg-emerald-100 text-[#087F5B]' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $teacher->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            @if($isAdmin)
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            x-on:click="openEdit({
                                                id: {{ $teacher->id }},
                                                full_name: @js($teacher->full_name),
                                                nip_nuptk: @js($teacher->nip_nuptk ?? ''),
                                                gender: @js($teacher->gender),
                                                address: @js($teacher->address ?? ''),
                                                phone: @js($teacher->phone ?? ''),
                                                email: @js($teacher->email ?? ''),
                                                position: @js($teacher->position),
                                                username: @js($teacher->user?->username ?? ''),
                                                classroom_id: @js((string)($teacher->classrooms->first()?->id ?? '')),
                                                can_manual_attendance: {{ $teacher->can_manual_attendance ? 'true' : 'false' }},
                                                is_active: {{ $teacher->is_active ? 'true' : 'false' }}
                                            })"
                                            class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-sky-50 hover:text-sky-700"
                                            title="Edit Guru"
                                        >
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                        </button>

                                        <button
                                            type="button"
                                            @click="openReset({{ $teacher->id }}, @js($teacher->full_name))"
                                            class="rounded-lg border border-slate-200 p-1.5 text-amber-600 hover:bg-amber-50"
                                            title="Reset Password"
                                        >
                                            <i data-lucide="key-round" class="h-4 w-4"></i>
                                        </button>

                                        <form method="POST" action="{{ route('teachers.toggleStatus', $teacher) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-[#EAF5EF]" title="Aktif/Nonaktifkan Akun">
                                                <i data-lucide="{{ $teacher->is_active ? 'user-minus' : 'user-check' }}" class="h-4 w-4"></i>
                                            </button>
                                        </form>

                                        <form id="delete-teacher-{{ $teacher->id }}" method="POST" action="{{ route('teachers.destroy', $teacher) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="button"
                                                @click="openConfirm('delete-teacher-{{ $teacher->id }}', 'Hapus Data Guru?', 'Data dan akun login {{ addslashes($teacher->full_name) }} akan dihapus.')"
                                                class="rounded-lg border border-slate-200 p-1.5 text-rose-600 hover:bg-rose-50"
                                                title="Hapus Guru"
                                            >
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">Belum ada data guru terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($teachers->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $teachers->links() }}</div>
        @endif
    </div>

    @if($isAdmin)
        <!-- Create Teacher Modal -->
        <div x-show="createModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4 backdrop-blur-xs" x-cloak>
            <div @click.outside="createModal = false" class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl">
                <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-extrabold text-[#17365D]">Tambah Guru &amp; Akun Login</h3>
                    <button @click="createModal = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button>
                </div>

                <form method="POST" action="{{ route('teachers.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Lengkap &amp; Gelar *</label>
                        <input type="text" name="full_name" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">NIP / NUPTK</label>
                        <input type="text" name="nip_nuptk" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Jenis Kelamin *</label>
                        <select name="gender" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Jabatan *</label>
                        <input type="text" name="position" value="Wali Kelas" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Tetapkan Sebagai Wali Kelas</label>
                        <select name="classroom_id" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            <option value="">-- Tidak Ditugaskan --</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">No. Telepon</label>
                        <input type="text" name="phone" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Email Login *</label>
                        <input type="email" name="email" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Username Login *</label>
                        <input type="text" name="username" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Kata Sandi Awal (min. 8 karakter) *</label>
                        <input type="password" name="password" required minlength="8" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Alamat</label>
                        <textarea name="address" rows="2" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Foto Profil</label>
                        <input type="file" name="photo" accept="image/*" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                    </div>
                    <div class="space-y-2 pt-2">
                        <label class="flex items-center gap-2 text-xs font-semibold text-[#17365D]">
                            <input type="checkbox" name="can_manual_attendance" value="1" checked class="h-4 w-4 rounded text-[#087F5B]">
                            Izinkan Input Absensi Manual
                        </label>
                        <label class="flex items-center gap-2 text-xs font-semibold text-[#17365D]">
                            <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded text-[#087F5B]">
                            Akun Aktif
                        </label>
                    </div>

                    <div class="sm:col-span-2 flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" @click="createModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                        <button type="submit" class="rounded-xl bg-[#087F5B] px-5 py-2 text-xs font-bold text-white hover:bg-[#066347]">Simpan Akun Guru</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Teacher Modal -->
        <div x-show="editModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4 backdrop-blur-xs" x-cloak>
            <div @click.outside="editModal = false" class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl">
                <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-extrabold text-[#17365D]">Edit Data Guru &amp; Hak Akses</h3>
                    <button @click="editModal = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button>
                </div>

                <form method="POST" :action="`{{ url('/guru') }}/${editData.id}`" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Lengkap *</label>
                        <input type="text" name="full_name" x-model="editData.full_name" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">NIP / NUPTK</label>
                        <input type="text" name="nip_nuptk" x-model="editData.nip_nuptk" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Jenis Kelamin *</label>
                        <select name="gender" x-model="editData.gender" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Jabatan *</label>
                        <input type="text" name="position" x-model="editData.position" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Wali Kelas</label>
                        <select name="classroom_id" x-model="editData.classroom_id" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            <option value="">-- Tidak Ditugaskan --</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">No. Telepon</label>
                        <input type="text" name="phone" x-model="editData.phone" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Email *</label>
                        <input type="email" name="email" x-model="editData.email" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Username *</label>
                        <input type="text" name="username" x-model="editData.username" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Ganti Foto</label>
                        <input type="file" name="photo" accept="image/*" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Alamat</label>
                        <textarea name="address" x-model="editData.address" rows="2" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs"></textarea>
                    </div>
                    <div class="sm:col-span-2 flex flex-wrap gap-6">
                        <label class="flex items-center gap-2 text-xs font-semibold text-[#17365D]">
                            <input type="checkbox" name="can_manual_attendance" value="1" x-model="editData.can_manual_attendance" class="h-4 w-4 rounded text-[#087F5B]">
                            Izinkan Input Absensi Manual
                        </label>
                        <label class="flex items-center gap-2 text-xs font-semibold text-[#17365D]">
                            <input type="checkbox" name="is_active" value="1" x-model="editData.is_active" class="h-4 w-4 rounded text-[#087F5B]">
                            Akun Aktif
                        </label>
                    </div>

                    <div class="sm:col-span-2 flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" @click="editModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                        <button type="submit" class="rounded-xl bg-[#087F5B] px-5 py-2 text-xs font-bold text-white hover:bg-[#066347]">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Reset Password Modal -->
        <div x-show="resetModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4 backdrop-blur-xs" x-cloak>
            <div @click.outside="resetModal = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
                <h3 class="text-base font-extrabold text-[#17365D]">Reset Kata Sandi Guru</h3>
                <p class="mt-1 text-xs text-slate-500">Atur kata sandi baru untuk <span class="font-bold text-[#087F5B]" x-text="resetTarget.name"></span>.</p>
                <form method="POST" :action="`{{ url('/guru') }}/${resetTarget.id}/reset-password`" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Kata Sandi Baru (min. 8 karakter)</label>
                        <input type="password" name="new_password" required minlength="8" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="new_password_confirmation" required minlength="8" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="resetModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                        <button type="submit" class="rounded-xl bg-[#17365D] px-4 py-2 text-xs font-bold text-white">Simpan Password</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
