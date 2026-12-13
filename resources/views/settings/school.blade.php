@extends('layouts.app')

@section('title', 'Identitas Madrasah')
@section('page_title', 'Identitas Madrasah & Tahun Pelajaran')
@section('page_subtitle', 'Atur profil resmi madrasah, kop surat laporan, logo, tahun pelajaran aktif, dan backup database')

@section('content')
<div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
    <!-- School Identity Form -->
    <div class="mi-card p-6 xl:col-span-7">
        <h3 class="mb-4 text-sm font-extrabold text-[#17365D]">Profil &amp; Kop Surat Madrasah</h3>

        <form method="POST" action="{{ route('settings.school.update') }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @csrf
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Yayasan / Naungan *</label>
                <input type="text" name="foundation_name" value="{{ old('foundation_name', $school->foundation_name) }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Madrasah *</label>
                <input type="text" name="school_name" value="{{ old('school_name', $school->school_name) }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Sub-Judul / Jenjang *</label>
                <input type="text" name="madrasah_level" value="{{ old('madrasah_level', $school->madrasah_level) }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">NSM</label>
                <input type="text" name="nsm" value="{{ old('nsm', $school->nsm) }}" placeholder="Diisi sesuai NSM resmi" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">NPSN</label>
                <input type="text" name="npsn" value="{{ old('npsn', $school->npsn) }}" placeholder="Diisi sesuai NPSN resmi" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Kepala Madrasah</label>
                <input type="text" name="headmaster_name" value="{{ old('headmaster_name', $school->headmaster_name) }}" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">NIP Kepala Madrasah</label>
                <input type="text" name="headmaster_nip" value="{{ old('headmaster_nip', $school->headmaster_nip) }}" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Telepon Kontak</label>
                <input type="text" name="phone" value="{{ old('phone', $school->phone) }}" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Email Madrasah</label>
                <input type="email" name="email" value="{{ old('email', $school->email) }}" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Judul Header Kartu *</label>
                <input type="text" name="card_header_title" value="{{ old('card_header_title', $school->card_header_title) }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Label Footer Kartu *</label>
                <input type="text" name="card_footer_text" value="{{ old('card_footer_text', $school->card_footer_text) }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Tagline Madrasah *</label>
                <input type="text" name="tagline" value="{{ old('tagline', $school->tagline) }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Alamat Lengkap Madrasah</label>
                <textarea name="address" rows="2" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">{{ old('address', $school->address) }}</textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs font-bold text-[#17365D]">Unggah Logo Resmi Madrasah (PNG/JPG/SVG)</label>
                <div class="flex items-center gap-4">
                    @if($school->logo_path)
                        <img src="{{ asset('storage/' . $school->logo_path) }}" alt="Logo" class="h-14 w-14 rounded-xl border border-slate-200 bg-white p-1 object-contain">
                    @else
                        <x-illustrations.madrasah-emblem class="h-14 w-14 shrink-0" />
                    @endif
                    <input type="file" name="logo" accept="image/*" class="flex-1 rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                </div>
                <p class="mt-1 text-[11px] text-slate-400">Saat belum diunggah, sistem menampilkan emblem placeholder netral.</p>
            </div>

            <div class="sm:col-span-2 pt-2 text-right">
                <button type="submit" class="rounded-xl bg-[#087F5B] px-5 py-2.5 text-xs font-bold text-white shadow-md hover:bg-[#066347]">
                    Simpan Identitas Madrasah
                </button>
            </div>
        </form>
    </div>

    <!-- School Years & Backup -->
    <div class="space-y-6 xl:col-span-5">
        <div class="mi-card p-6">
            <h3 class="mb-4 text-sm font-extrabold text-[#17365D]">Tahun Pelajaran &amp; Semester</h3>

            <form method="POST" action="{{ route('settings.schoolYears.store') }}" class="grid grid-cols-2 gap-3 rounded-2xl border border-slate-100 bg-[#F5F8F7] p-4">
                @csrf
                <div>
                    <label class="mb-1 block text-[11px] font-bold text-[#17365D]">Tahun Pelajaran</label>
                    <input type="text" name="name" placeholder="2026/2027" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-bold text-[#17365D]">Semester</label>
                    <select name="semester" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-bold text-[#17365D]">Tgl Mulai</label>
                    <input type="date" name="start_date" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-bold text-[#17365D]">Tgl Selesai</label>
                    <input type="date" name="end_date" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                </div>
                <div class="col-span-2 flex items-center justify-between pt-1">
                    <label class="flex items-center gap-2 text-xs font-semibold text-[#17365D]">
                        <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded text-[#087F5B]">
                        Jadikan Aktif
                    </label>
                    <button type="submit" class="rounded-xl bg-[#17365D] px-4 py-2 text-xs font-bold text-white">Simpan TP</button>
                </div>
            </form>

            <div class="mt-4 space-y-2">
                @foreach($schoolYears as $sy)
                    <div class="flex items-center justify-between rounded-xl border border-slate-100 px-3.5 py-2.5 text-xs">
                        <div>
                            <p class="font-bold text-[#17365D]">{{ $sy->name }} - Semester {{ $sy->semester }}</p>
                            <p class="text-[11px] text-slate-400">{{ $sy->start_date?->format('d/m/Y') ?? '-' }} s/d {{ $sy->end_date?->format('d/m/Y') ?? '-' }}</p>
                        </div>
                        @if($sy->is_active)
                            <span class="rounded-full bg-[#EAF5EF] px-3 py-1 text-[10px] font-extrabold text-[#087F5B]">AKTIF</span>
                        @else
                            <form method="POST" action="{{ route('settings.schoolYears.activate', $sy) }}">
                                @csrf
                                <button type="submit" class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-bold text-[#17365D] hover:bg-[#EAF5EF]">Aktifkan</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mi-card p-6">
            <h3 class="text-sm font-extrabold text-[#17365D]">Backup Database</h3>
            <p class="mt-1 text-xs text-slate-500">Unduh salinan lengkap data aplikasi dalam format SQL untuk pengarsipan aman.</p>
            <a href="{{ route('settings.backup') }}" class="mt-4 inline-flex items-center gap-2 rounded-xl bg-[#17365D] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#102642]">
                <i data-lucide="database-backup" class="h-4 w-4 text-[#D6AD55]"></i>
                <span>Unduh Backup SQL</span>
            </a>
        </div>
    </div>
</div>
@endsection
