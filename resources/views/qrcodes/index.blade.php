@extends('layouts.app')

@section('title', 'Generate QR Code')
@section('page_title', 'Generate & Kelola QR Code')
@section('page_subtitle', 'Penerbitan token QR acak aman tanpa data sensitif, unduh PNG, dan cetak kartu absensi')

@section('content')
<div class="space-y-6" x-data="{ previewOpen: false, previewStudent: { name: '', nis: '', classroom: '', svg: '', id: null } }">
    <!-- Control Cards: Single & Bulk Generation -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <!-- Single QR Generate / Regenerate -->
        <div class="mi-card p-5">
            <div class="mb-3 flex items-center gap-2.5">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#17365D] text-[#D6AD55]">
                    <i data-lucide="qr-code" class="h-5 w-5"></i>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-[#17365D]">Generate / Regenerasi QR Satuan</h3>
                    <p class="text-[11px] text-slate-500">QR lama otomatis dinonaktifkan jika kartu dibuat ulang</p>
                </div>
            </div>

            <form method="POST" action="{{ route('qrcodes.generateSingle') }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
                @csrf
                <input type="hidden" name="regenerate" value="1">
                <select name="student_id" required class="flex-1 rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs font-medium">
                    <option value="">-- Pilih Peserta Didik --</option>
                    @foreach($allStudentsForSelect as $st)
                        <option value="{{ $st->id }}">{{ $st->nis }} - {{ $st->full_name }} ({{ $st->activeClassAssignment?->classroom?->name ?? '-' }})</option>
                    @endforeach
                </select>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#087F5B] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#066347]">
                    <i data-lucide="refresh-cw" class="h-4 w-4"></i>
                    <span>Generate Baru</span>
                </button>
            </form>
        </div>

        <!-- Bulk QR Generation -->
        <div class="mi-card p-5">
            <div class="mb-3 flex items-center gap-2.5">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#087F5B] text-white">
                    <i data-lucide="layers" class="h-5 w-5"></i>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-[#17365D]">Generate QR Code Massal</h3>
                    <p class="text-[11px] text-slate-500">Terbitkan QR untuk siswa yang belum memiliki QR atau perbarui per kelas</p>
                </div>
            </div>

            <form method="POST" action="{{ route('qrcodes.generateBulk') }}" class="mt-4 flex flex-wrap items-center gap-2.5">
                @csrf
                <select name="classroom_id" class="flex-1 min-w-[140px] rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs">
                    <option value="">Semua Kelas</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                    @endforeach
                </select>
                <select name="mode" class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs">
                    <option value="missing">Hanya yang Belum Ada QR</option>
                    <option value="regenerate_all">Regenerasi Semua (Nonaktifkan Lama)</option>
                </select>
                <button type="submit" class="rounded-xl bg-[#17365D] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#102642]">
                    Proses Massal
                </button>
            </form>
        </div>
    </div>

    <!-- Filter & Print Massal Toolbar -->
    <div class="mi-card p-4">
        <div class="flex flex-col justify-between gap-3 md:flex-row md:items-center">
            <form method="GET" action="{{ route('qrcodes.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari siswa / NIS..." class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2 text-xs">
                <select name="classroom_id" class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                    <option value="">Semua Kelas</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected((string)$classroomId === (string)$cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-[#17365D] px-4 py-2 text-xs font-bold text-white">Filter</button>
            </form>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('qrcodes.printCards', ['scope' => $classroomId ? 'class' : 'all', 'classroom_id' => $classroomId]) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl bg-[#D6AD55] px-4 py-2 text-xs font-extrabold text-[#17365D] hover:bg-[#e1b963]">
                    <i data-lucide="printer" class="h-4 w-4"></i>
                    <span>Cetak Kartu Massal</span>
                </a>
                <a href="{{ route('qrcodes.printCards', ['scope' => $classroomId ? 'class' : 'all', 'classroom_id' => $classroomId, 'format' => 'pdf']) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-[#17365D] hover:bg-slate-50">
                    <i data-lucide="file-down" class="h-4 w-4 text-rose-600"></i>
                    <span>Unduh PDF Kartu</span>
                </a>
            </div>
        </div>
    </div>

    <!-- QR Cards Grid -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @forelse($students as $student)
            <div class="mi-card mi-card-hover flex flex-col justify-between p-4">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-extrabold text-[#17365D]">{{ $student->full_name }}</p>
                            <p class="text-[11px] text-slate-500">NIS {{ $student->nis }} &bull; {{ $student->activeClassAssignment?->classroom?->name ?? '-' }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold {{ $student->activeQrCode ? 'bg-[#EAF5EF] text-[#087F5B]' : 'bg-amber-100 text-amber-800' }}">
                            {{ $student->activeQrCode ? 'Aktif' : 'Kosong' }}
                        </span>
                    </div>

                    <div class="my-4 flex items-center justify-center rounded-2xl border border-slate-100 bg-[#F5F8F7] p-4">
                        @if($student->qr_svg)
                            <div class="rounded-xl bg-white p-2 shadow-xs [&_svg]:h-32 [&_svg]:w-32">
                                {!! $student->qr_svg !!}
                            </div>
                        @else
                            <div class="py-8 text-center text-xs text-slate-400">QR belum dibuat</div>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-1.5 text-[11px]">
                    @if($student->qr_svg)
                        <button
                            type="button"
                            x-on:click="previewStudent = { id: {{ $student->id }}, name: @js($student->full_name), nis: @js($student->nis), classroom: @js($student->activeClassAssignment?->classroom?->name ?? '-'), svg: @js($student->qr_svg) }; previewOpen = true"
                            class="inline-flex items-center justify-center gap-1 rounded-lg border border-slate-200 py-1.5 font-bold text-[#17365D] hover:bg-slate-50"
                        >
                            <i data-lucide="eye" class="h-3.5 w-3.5"></i> Preview
                        </button>
                        <a href="{{ route('qrcodes.downloadPng', $student) }}" class="inline-flex items-center justify-center gap-1 rounded-lg border border-slate-200 py-1.5 font-bold text-[#087F5B] hover:bg-[#EAF5EF]">
                            <i data-lucide="download" class="h-3.5 w-3.5"></i> PNG
                        </a>
                        <a href="{{ route('qrcodes.printCards', ['scope' => 'single', 'student_id' => $student->id]) }}" target="_blank" class="inline-flex items-center justify-center gap-1 rounded-lg bg-[#17365D] py-1.5 font-bold text-white hover:bg-[#102642]">
                            <i data-lucide="id-card" class="h-3.5 w-3.5"></i> Cetak
                        </a>
                    @endif
                    <form method="POST" action="{{ route('qrcodes.generateSingle') }}" class="{{ $student->qr_svg ? '' : 'col-span-2' }}">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                        <input type="hidden" name="regenerate" value="1">
                        <button type="submit" class="flex w-full items-center justify-center gap-1 rounded-lg bg-[#087F5B] py-1.5 font-bold text-white hover:bg-[#066347]">
                            <i data-lucide="refresh-cw" class="h-3.5 w-3.5"></i> {{ $student->qr_svg ? 'Regenerasi' : 'Buat QR' }}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="mi-card col-span-full p-10 text-center text-xs text-slate-400">Tidak ada peserta didik aktif sesuai filter.</div>
        @endforelse
    </div>

    @if($students->hasPages())
        <div>{{ $students->links() }}</div>
    @endif

    <!-- Preview Modal -->
    <div x-show="previewOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/65 p-4 backdrop-blur-xs" x-cloak>
        <div @click.outside="previewOpen = false" class="w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl">
            <h3 class="text-base font-extrabold text-[#17365D]" x-text="previewStudent.name"></h3>
            <p class="mt-0.5 text-xs text-slate-500">NIS <span x-text="previewStudent.nis"></span> &bull; <span x-text="previewStudent.classroom"></span></p>
            <div class="my-5 flex justify-center">
                <div class="rounded-2xl border-2 border-[#087F5B]/30 bg-white p-4 shadow-sm [&_svg]:h-52 [&_svg]:w-52" x-html="previewStudent.svg"></div>
            </div>
            <p class="text-[11px] text-slate-400">Token acak terenkripsi sistem (tidak memuat data pribadi siswa).</p>
            <div class="mt-4 flex justify-center gap-2">
                <button @click="previewOpen = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600">Tutup</button>
                <a :href="`{{ url('/qr-code') }}/${previewStudent.id}/download-png`" class="rounded-xl bg-[#087F5B] px-4 py-2 text-xs font-bold text-white">Download PNG</a>
            </div>
        </div>
    </div>
</div>
@endsection
