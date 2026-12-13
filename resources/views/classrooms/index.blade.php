@extends('layouts.app')

@section('title', 'Kelas / Rombel')
@section('page_title', 'Manajemen Kelas / Rombel')
@section('page_subtitle', 'Pengelolaan rombongan belajar kelas 1 sampai 6 beserta wali kelas dan peserta didik')

@section('content')
@php $isAdmin = auth()->user()?->isAdmin(); @endphp

<div
    class="space-y-5"
    x-data="{
        createModal: false,
        editModal: false,
        editData: { id: null, grade_level: 1, name: '', homeroom_teacher_id: '', capacity: 32 },
        openEdit(cls) {
            this.editData = { ...cls };
            this.editModal = true;
        }
    }"
>
    <div class="mi-card p-4 sm:p-5">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <form method="GET" action="{{ route('classrooms.index') }}" class="flex items-center gap-2">
                <select name="school_year_id" onchange="this.form.submit()" class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs font-semibold text-[#17365D]">
                    @foreach($schoolYears as $sy)
                        <option value="{{ $sy->id }}" @selected((string)$selectedYearId === (string)$sy->id)>
                            TP {{ $sy->name }} ({{ $sy->semester }}) {{ $sy->is_active ? '• Aktif' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>

            @if($isAdmin)
                <button @click="createModal = true" class="inline-flex items-center gap-2 rounded-xl bg-[#087F5B] px-4 py-2.5 text-xs font-bold text-white shadow-md hover:bg-[#066347]">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Tambah Kelas / Rombel</span>
                </button>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($classrooms as $cls)
            <div class="mi-card mi-card-hover flex flex-col justify-between p-5">
                <div>
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="inline-block rounded-full bg-[#EAF5EF] px-2.5 py-0.5 text-[10px] font-bold text-[#087F5B]">Tingkat Kelas {{ $cls->grade_level }}</span>
                            <h3 class="mt-2 text-lg font-extrabold text-[#17365D]">{{ $cls->name }}</h3>
                        </div>
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#17365D] text-base font-extrabold text-[#D6AD55]">
                            {{ $cls->grade_level }}
                        </div>
                    </div>

                    <div class="mt-4 space-y-2 border-t border-slate-100 pt-3 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Wali Kelas</span>
                            <span class="font-bold text-[#17365D]">{{ $cls->homeroomTeacher?->full_name ?? 'Belum ditugaskan' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Jumlah Siswa</span>
                            <span class="font-bold text-[#087F5B]">{{ $cls->student_count }} / {{ $cls->capacity }} siswa</span>
                        </div>
                    </div>
                </div>

                <div class="mt-5 flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
                    <a href="{{ route('classrooms.show', $cls) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#EAF5EF] px-3.5 py-2 text-xs font-bold text-[#087F5B] hover:bg-[#d8eee2]">
                        <i data-lucide="users" class="h-3.5 w-3.5"></i>
                        <span>Daftar Siswa</span>
                    </a>

                    @if($isAdmin)
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                x-on:click="openEdit({
                                    id: {{ $cls->id }},
                                    grade_level: {{ $cls->grade_level }},
                                    name: @js($cls->name),
                                    homeroom_teacher_id: @js((string)($cls->homeroom_teacher_id ?? '')),
                                    capacity: {{ $cls->capacity }}
                                })"
                                class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-sky-50 hover:text-sky-700"
                                title="Edit Kelas"
                            >
                                <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                            </button>

                            <form id="delete-class-{{ $cls->id }}" method="POST" action="{{ route('classrooms.destroy', $cls) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="button"
                                    @click="openConfirm('delete-class-{{ $cls->id }}', 'Hapus Kelas?', 'Kelas {{ addslashes($cls->name) }} hanya dapat dihapus jika tidak memiliki siswa atau absensi terkait.')"
                                    class="rounded-lg border border-slate-200 p-2 text-rose-600 hover:bg-rose-50"
                                    title="Hapus Kelas"
                                >
                                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="mi-card col-span-full p-10 text-center text-xs text-slate-500">
                Belum ada rombel pada tahun pelajaran ini.
            </div>
        @endforelse
    </div>

    @if($isAdmin)
        <!-- Create Class Modal -->
        <div x-show="createModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4 backdrop-blur-xs" x-cloak>
            <div @click.outside="createModal = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
                <h3 class="mb-4 text-base font-extrabold text-[#17365D]">Tambah Kelas / Rombel</h3>
                <form method="POST" action="{{ route('classrooms.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="school_year_id" value="{{ $selectedYearId }}">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Tingkat Kelas (1 - 6) *</label>
                        <select name="grade_level" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            @for($g = 1; $g <= 6; $g++)
                                <option value="{{ $g }}">Kelas {{ $g }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Rombel *</label>
                        <input type="text" name="name" required placeholder="Contoh: Kelas I A" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Wali Kelas</label>
                        <select name="homeroom_teacher_id" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            <option value="">-- Pilih Wali Kelas --</option>
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}">{{ $t->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Kapasitas Maksimal</label>
                        <input type="number" name="capacity" value="32" min="5" max="60" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                        <button type="submit" class="rounded-xl bg-[#087F5B] px-5 py-2 text-xs font-bold text-white">Simpan Kelas</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Class Modal -->
        <div x-show="editModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4 backdrop-blur-xs" x-cloak>
            <div @click.outside="editModal = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
                <h3 class="mb-4 text-base font-extrabold text-[#17365D]">Edit Kelas / Rombel</h3>
                <form method="POST" :action="`{{ url('/kelas') }}/${editData.id}`" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Tingkat Kelas (1 - 6) *</label>
                        <select name="grade_level" x-model="editData.grade_level" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            @for($g = 1; $g <= 6; $g++)
                                <option value="{{ $g }}">Kelas {{ $g }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Rombel *</label>
                        <input type="text" name="name" x-model="editData.name" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Wali Kelas</label>
                        <select name="homeroom_teacher_id" x-model="editData.homeroom_teacher_id" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                            <option value="">-- Pilih Wali Kelas --</option>
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}">{{ $t->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Kapasitas</label>
                        <input type="number" name="capacity" x-model="editData.capacity" min="5" max="60" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                        <button type="submit" class="rounded-xl bg-[#087F5B] px-5 py-2 text-xs font-bold text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
