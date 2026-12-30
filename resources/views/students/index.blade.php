@extends('layouts.app')

@section('title', 'Data Peserta Didik')
@section('page_title', 'Data Peserta Didik')
@section('page_subtitle', 'Kelola biodata siswa, kelas aktif, impor/ekspor Excel, dan identitas QR Code')

@section('content')
@php $isAdmin = auth()->user()?->isAdmin(); @endphp

<div
    class="space-y-5"
    x-data="{
        createModal: false,
        importModal: false,
        editModal: false,
        editData: {
            id: null, nis: '', nisn: '', full_name: '', gender: 'L',
            birth_place: '', birth_date: '', address: '', parent_name: '',
            parent_phone: '', classroom_id: '', is_active: true
        },
        openEdit(student) {
            this.editData = { ...student };
            this.editModal = true;
        }
    }"
>
    <!-- Action & Filter Bar -->
    <div class="mi-card p-4 sm:p-5">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <form method="GET" action="{{ route('students.index') }}" class="flex flex-1 flex-wrap items-center gap-2.5">
                <div class="relative min-w-[210px] flex-1">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama, NIS, NISN, atau wali..."
                        class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] py-2.5 pl-10 pr-4 text-xs font-medium outline-none focus:border-[#087F5B] focus:bg-white"
                    >
                </div>

                <select name="classroom_id" class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs font-medium outline-none focus:border-[#087F5B]">
                    <option value="">Semua Kelas</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected((string)$classroomId === (string)$cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>

                <select name="status" class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs font-medium outline-none focus:border-[#087F5B]">
                    <option value="">Semua Status</option>
                    <option value="1" @selected($statusFilter === '1')>Aktif</option>
                    <option value="0" @selected($statusFilter === '0')>Nonaktif</option>
                </select>

                <button type="submit" class="rounded-xl bg-[#17365D] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#102642]">
                    Filter
                </button>
                @if($search || $classroomId || ($statusFilter !== null && $statusFilter !== ''))
                    <a href="{{ route('students.index') }}" class="rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
                @endif
            </form>

            @if($isAdmin)
                <div class="flex flex-wrap items-center gap-2">
                    <button @click="importModal = true" class="inline-flex items-center gap-1.5 rounded-xl border border-[#087F5B]/30 bg-[#EAF5EF] px-3.5 py-2.5 text-xs font-bold text-[#087F5B] hover:bg-[#d8eee2]">
                        <i data-lucide="file-up" class="h-4 w-4"></i>
                        <span>Import Excel</span>
                    </button>
                    <a href="{{ route('students.export', request()->only('classroom_id')) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-bold text-[#17365D] hover:bg-slate-50">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4 text-[#087F5B]"></i>
                        <span>Export Excel</span>
                    </a>
                    <button @click="createModal = true" class="inline-flex items-center gap-1.5 rounded-xl bg-[#087F5B] px-4 py-2.5 text-xs font-bold text-white shadow-md hover:bg-[#066347]">
                        <i data-lucide="plus" class="h-4 w-4"></i>
                        <span>Tambah Siswa</span>
                    </button>
                    @if($students->total() > 0)
                        <form id="delete-all-students-form" method="POST" action="{{ route('students.destroyAll') }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button
                                type="button"
                                @click="openConfirm('delete-all-students-form', 'Hapus Semua Data Siswa?', 'PERINGATAN: Seluruh {{ $students->total() }} data peserta didik aktif beserta QR Code aktifnya akan dihapus. Lanjutkan?')"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-bold text-rose-700 hover:bg-rose-100"
                            >
                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                <span>Hapus Semua</span>
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- Students Table -->
    <div class="mi-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-[#F5F8F7] text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5">Peserta Didik</th>
                        <th class="px-4 py-3.5">NIS / NISN</th>
                        <th class="px-4 py-3.5">Kelas</th>
                        <th class="px-4 py-3.5">Orang Tua / Wali</th>
                        <th class="px-4 py-3.5">QR &amp; Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students as $student)
                        <tr class="hover:bg-[#F5F8F7]/60">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if($student->photo_url)
                                        <img src="{{ $student->photo_url }}" alt="{{ $student->full_name }}" class="h-10 w-10 rounded-xl object-cover border border-slate-200">
                                    @elseif($student->gender === 'P')
                                        <x-illustrations.student-girl class="h-10 w-10 shrink-0" />
                                    @else
                                        <x-illustrations.student-boy class="h-10 w-10 shrink-0" />
                                    @endif
                                    <div>
                                        <a href="{{ route('students.show', $student) }}" class="font-bold text-[#17365D] hover:text-[#087F5B] hover:underline">{{ $student->full_name }}</a>
                                        <p class="text-[11px] text-slate-500">{{ $student->gender === 'L' ? 'Laki-laki' : 'Perempuan' }} &bull; {{ $student->birth_place ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-slate-700">
                                <div class="font-bold">{{ $student->nis }}</div>
                                <div class="text-[11px] text-slate-400">NISN: {{ $student->nisn ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-lg bg-[#EAF5EF] px-2.5 py-1 text-[11px] font-bold text-[#087F5B]">
                                    {{ $student->activeClassAssignment?->classroom?->name ?? 'Belum Ditetapkan' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                <div class="font-semibold">{{ $student->parent_name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $student->parent_phone ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-col items-start gap-1">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $student->is_active ? 'bg-emerald-100 text-[#087F5B]' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $student->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                    @if($student->activeQrCode)
                                        <span class="text-[10px] font-semibold text-slate-500 flex items-center gap-1">
                                            <i data-lucide="qr-code" class="h-3 w-3 text-[#087F5B]"></i> QR Aktif
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('students.show', $student) }}" class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-[#EAF5EF] hover:text-[#087F5B]" title="Detail Siswa">
                                        <i data-lucide="eye" class="h-4 w-4"></i>
                                    </a>
                                    @if($isAdmin)
                                        <a href="{{ route('qrcodes.printCards', ['scope' => 'single', 'student_id' => $student->id]) }}" target="_blank" class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-[#F7EED7] hover:text-[#17365D]" title="Cetak Kartu QR">
                                            <i data-lucide="id-card" class="h-4 w-4"></i>
                                        </a>
                                        <button
                                            type="button"
                                            x-on:click="openEdit({
                                                id: {{ $student->id }},
                                                nis: @js($student->nis),
                                                nisn: @js($student->nisn ?? ''),
                                                full_name: @js($student->full_name),
                                                gender: @js($student->gender),
                                                birth_place: @js($student->birth_place ?? ''),
                                                birth_date: @js($student->birth_date?->format('Y-m-d') ?? ''),
                                                address: @js($student->address ?? ''),
                                                parent_name: @js($student->parent_name ?? ''),
                                                parent_phone: @js($student->parent_phone ?? ''),
                                                classroom_id: @js((string)($student->activeClassAssignment?->classroom_id ?? '')),
                                                is_active: {{ $student->is_active ? 'true' : 'false' }}
                                            })"
                                            class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-sky-50 hover:text-sky-700"
                                            title="Edit Siswa"
                                        >
                                            <i data-lucide="pencil" class="h-4 w-4"></i>
                                        </button>
                                        <form id="delete-student-{{ $student->id }}" method="POST" action="{{ route('students.destroy', $student) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="button"
                                                @click="openConfirm('delete-student-{{ $student->id }}', 'Hapus Peserta Didik?', 'Data {{ addslashes($student->full_name) }} akan dihapus dari daftar aktif.')"
                                                class="rounded-lg border border-slate-200 p-1.5 text-rose-600 hover:bg-rose-50"
                                                title="Hapus Siswa"
                                            >
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center">
                                <div class="mx-auto flex max-w-xs flex-col items-center">
                                    <x-illustrations.student-boy class="h-16 w-16 opacity-75" />
                                    <p class="mt-3 text-sm font-bold text-[#17365D]">Belum ada data peserta didik</p>
                                    <p class="mt-1 text-xs text-slate-500">Tambahkan siswa secara manual atau impor melalui file Excel.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($students->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">
                {{ $students->links() }}
            </div>
        @endif
    </div>

    @if($isAdmin)
        <!-- Create Student Modal -->
        <div x-show="createModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4 backdrop-blur-xs" x-cloak>
            <div @click.outside="createModal = false" class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl">
                <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-extrabold text-[#17365D]">Tambah Peserta Didik Baru</h3>
                    <button @click="createModal = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button>
                </div>

                <form method="POST" action="{{ route('students.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">NIS *</label>
                        <input type="text" name="nis" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs outline-none focus:border-[#087F5B] focus:bg-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">NISN</label>
                        <input type="text" name="nisn" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs outline-none focus:border-[#087F5B] focus:bg-white">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Lengkap *</label>
                        <input type="text" name="full_name" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs outline-none focus:border-[#087F5B] focus:bg-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Jenis Kelamin *</label>
                        <select name="gender" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Kelas / Rombel *</label>
                        <select name="classroom_id" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Tempat Lahir</label>
                        <input type="text" name="birth_place" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Tanggal Lahir</label>
                        <input type="date" name="birth_date" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Orang Tua / Wali</label>
                        <input type="text" name="parent_name" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">No. Telepon Orang Tua</label>
                        <input type="text" name="parent_phone" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Alamat</label>
                        <textarea name="address" rows="2" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Foto Peserta Didik (Opsional)</label>
                        <input type="file" name="photo" accept="image/*" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                    </div>
                    <div class="flex items-center gap-2 pt-5">
                        <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded text-[#087F5B]">
                        <label class="text-xs font-semibold text-[#17365D]">Status Peserta Didik Aktif</label>
                    </div>

                    <div class="sm:col-span-2 mt-2 flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button type="button" @click="createModal = false" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600">Batal</button>
                        <button type="submit" class="rounded-xl bg-[#087F5B] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#066347]">Simpan &amp; Buat QR</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Student Modal -->
        <div x-show="editModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4 backdrop-blur-xs" x-cloak>
            <div @click.outside="editModal = false" class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl">
                <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-extrabold text-[#17365D]">Edit Data Peserta Didik</h3>
                    <button @click="editModal = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button>
                </div>

                <form method="POST" :action="`{{ url('/peserta-didik') }}/${editData.id}`" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">NIS *</label>
                        <input type="text" name="nis" x-model="editData.nis" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">NISN</label>
                        <input type="text" name="nisn" x-model="editData.nisn" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Lengkap *</label>
                        <input type="text" name="full_name" x-model="editData.full_name" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Jenis Kelamin *</label>
                        <select name="gender" x-model="editData.gender" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Kelas / Rombel *</label>
                        <select name="classroom_id" x-model="editData.classroom_id" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Tempat Lahir</label>
                        <input type="text" name="birth_place" x-model="editData.birth_place" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Tanggal Lahir</label>
                        <input type="date" name="birth_date" x-model="editData.birth_date" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Orang Tua / Wali</label>
                        <input type="text" name="parent_name" x-model="editData.parent_name" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">No. Telepon Orang Tua</label>
                        <input type="text" name="parent_phone" x-model="editData.parent_phone" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Alamat</label>
                        <textarea name="address" x-model="editData.address" rows="2" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Ganti Foto (Opsional)</label>
                        <input type="file" name="photo" accept="image/*" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                    </div>
                    <div class="flex items-center gap-2 pt-5">
                        <input type="checkbox" name="is_active" value="1" x-model="editData.is_active" class="h-4 w-4 rounded text-[#087F5B]">
                        <label class="text-xs font-semibold text-[#17365D]">Status Peserta Didik Aktif</label>
                    </div>

                    <div class="sm:col-span-2 mt-2 flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button type="button" @click="editModal = false" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600">Batal</button>
                        <button type="submit" class="rounded-xl bg-[#087F5B] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#066347]">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Import Excel Modal -->
        <div x-show="importModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4 backdrop-blur-xs" x-cloak>
            <div @click.outside="importModal = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
                <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-extrabold text-[#17365D]">Import Data Siswa (Excel / CSV)</h3>
                    <button @click="importModal = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100"><i data-lucide="x" class="h-5 w-5"></i></button>
                </div>

                <p class="text-xs text-slate-600">Gunakan template atau hasil Export Excel. Kolom dikenali dari judulnya (NIS dan Nama Lengkap wajib). Siswa dengan NIS/NISN yang sama akan diperbarui; siswa baru otomatis mendapat QR Code.</p>
                <a href="{{ route('students.template') }}" class="mt-3 inline-flex items-center gap-1.5 text-xs font-bold text-[#087F5B] hover:underline">
                    <i data-lucide="download" class="h-4 w-4"></i> Unduh Template Excel (.xlsx)
                </a>

                <form method="POST" action="{{ route('students.import') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf
                    <input type="file" name="file" required accept=".xlsx,.xls,.csv" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] p-3 text-xs">
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="importModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                        <button type="submit" class="rounded-xl bg-[#087F5B] px-4 py-2 text-xs font-bold text-white hover:bg-[#066347]">Mulai Import</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
