@extends('layouts.app')

@section('title', $user->isGuru() ? 'Pengajuan Surat Izin' : 'Persetujuan Surat Izin')
@section('page_title', $user->isGuru() ? 'Pengajuan Surat Izin' : ($user->isKepalaMadrasah() ? 'Persetujuan Kepala Madrasah - Surat Izin' : 'Persetujuan Admin & Pembuatan Surat Izin'))
@section('page_subtitle', $user->isGuru()
    ? 'Alur: Pengajuan Guru → Persetujuan Admin → Persetujuan Kepala Madrasah → Unduh PDF'
    : ($user->isKepalaMadrasah()
        ? 'Persetujuan tahap akhir Kepala Madrasah untuk pengajuan surat izin yang telah disetujui Admin'
        : 'Tahap 1 persetujuan pengajuan surat izin guru untuk diteruskan ke Kepala Madrasah'))

@section('content')
@php
    $isAdmin = $user->isAdmin();
    $isKepala = $user->isKepalaMadrasah();
@endphp

<div
    class="space-y-6"
    x-data="{
        selectedStudentId: '',
        selectedNis: '',
        parentName: '',
        parentPhone: '',
        letterType: 'izin_tidak_masuk',
        rejectModal: false,
        rejectTargetId: null,
        rejectStudentName: '',
        studentsMap: @js($students->keyBy('id')->map(fn($s) => [
            'parent_name' => $s->parent_name ?? '',
            'parent_phone' => $s->parent_phone ?? '',
            'nis' => $s->nis,
            'classroom' => $s->activeClassAssignment?->classroom?->name ?? '-'
        ])),
        onStudentChange() {
            const st = this.studentsMap[this.selectedStudentId];
            if (st) {
                this.selectedNis = st.nis || '';
                this.parentName = st.parent_name || '';
                this.parentPhone = st.parent_phone || '';
            } else {
                this.selectedNis = '';
                this.parentName = '';
                this.parentPhone = '';
            }
        },
        openReject(id, name) {
            this.rejectTargetId = id;
            this.rejectStudentName = name;
            this.rejectModal = true;
        }
    }"
>
    <!-- Step Progress Info Bar -->
    <div class="mi-card flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 text-xs">
        <div class="flex flex-wrap items-center gap-2 font-bold text-[#17365D]">
            <span class="rounded-full bg-[#EAF5EF] px-3 py-1 text-[#087F5B]">1. Pengajuan Guru</span>
            <i data-lucide="arrow-right" class="h-3.5 w-3.5 text-slate-400"></i>
            <span class="rounded-full bg-amber-100 px-3 py-1 text-amber-800">2. Persetujuan Admin ({{ $pendingAdminCount }})</span>
            <i data-lucide="arrow-right" class="h-3.5 w-3.5 text-slate-400"></i>
            <span class="rounded-full bg-sky-100 px-3 py-1 text-sky-800">3. Persetujuan Kepala Madrasah ({{ $pendingHeadmasterCount }})</span>
            <i data-lucide="arrow-right" class="h-3.5 w-3.5 text-slate-400"></i>
            <span class="rounded-full bg-[#17365D] px-3 py-1 text-[#FDE68A]">4. PDF Terkirim ke Guru</span>
        </div>
    </div>

    @if($user->isGuru())
        <!-- PANEL GURU: Hanya Mengajukan (Nama, NIS, Nama Orang Tua, Alasan) & Daftar Status + Unduh PDF -->
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <div class="mi-card p-6 xl:col-span-5">
                <div class="mb-5 flex items-center gap-3 border-b border-slate-100 pb-4">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#17365D] text-[#D6AD55]">
                        <i data-lucide="send" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold text-[#17365D]">Ajukan Surat Izin</h2>
                        <p class="text-xs text-slate-500">Isi nama siswa, NIS, nama orang tua, dan alasan izin.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('leaveLetters.request') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Peserta Didik *</label>
                        <select name="student_id" x-model="selectedStudentId" @change="onStudentChange()" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs font-semibold text-[#17365D]">
                            <option value="">-- Pilih Siswa Kelas Anda --</option>
                            @foreach($students as $st)
                                <option value="{{ $st->id }}">{{ $st->full_name }} ({{ $st->activeClassAssignment?->classroom?->name ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#17365D]">NIS</label>
                            <input type="text" x-model="selectedNis" readonly placeholder="Otomatis terisi" class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 font-mono text-xs font-bold text-[#17365D]">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[#17365D]">Tanggal Izin</label>
                            <input type="date" name="start_date" value="{{ $now->toDateString() }}" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Orang Tua / Wali *</label>
                        <input type="text" name="parent_name" x-model="parentName" required placeholder="Masukkan nama orang tua / wali" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Alasan Izin *</label>
                        <textarea name="reason" rows="3" required placeholder="Tuliskan alasan izin peserta didik..." class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs"></textarea>
                    </div>

                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#087F5B] px-5 py-3 text-xs font-extrabold text-white shadow-md hover:bg-[#066347]">
                        <i data-lucide="send" class="h-4 w-4"></i>
                        <span>Ajukan ke Admin</span>
                    </button>
                </form>
            </div>

            <!-- Riwayat Pengajuan Guru + Unduh PDF Setelah Disetujui Kepala Madrasah -->
            <div class="mi-card overflow-hidden xl:col-span-7">
                <div class="border-b border-slate-100 bg-[#F5F8F7] px-5 py-3.5">
                    <h3 class="text-sm font-extrabold text-[#17365D]">Status Pengajuan Surat Izin Anda</h3>
                    <p class="text-[11px] text-slate-500">File PDF surat resmi muncul setelah disetujui Admin dan Kepala Madrasah.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-100 text-[11px] font-bold uppercase text-slate-400">
                            <tr>
                                <th class="px-4 py-3">Siswa &amp; NIS</th>
                                <th class="px-4 py-3">Orang Tua &amp; Alasan</th>
                                <th class="px-4 py-3">Tahap Persetujuan</th>
                                <th class="px-4 py-3 text-right">File Surat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($leaveRequests as $req)
                                <tr class="hover:bg-[#F5F8F7]/60">
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-[#17365D]">{{ $req->student?->full_name }}</p>
                                        <p class="font-mono text-[11px] text-slate-500">NIS: {{ $req->student?->nis }} &bull; {{ $req->start_date?->format('d/m/Y') }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-700">{{ $req->parent_name }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $req->reason }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($req->status === 'approved')
                                            <span class="inline-flex rounded-full bg-[#EAF5EF] px-2.5 py-0.5 text-[10px] font-extrabold text-[#087F5B]">Disetujui Kepala Madrasah</span>
                                            <p class="mt-0.5 font-mono text-[10px] text-slate-500">{{ $req->letter_number }}</p>
                                        @elseif($req->status === 'pending_headmaster')
                                            <span class="inline-flex rounded-full bg-sky-100 px-2.5 py-0.5 text-[10px] font-extrabold text-sky-800">Menunggu Kepala Madrasah</span>
                                        @elseif($req->status === 'rejected')
                                            <span class="inline-flex rounded-full bg-rose-100 px-2.5 py-0.5 text-[10px] font-extrabold text-rose-700">Ditolak</span>
                                            <p class="mt-0.5 text-[10px] text-rose-600">{{ $req->headmaster_notes ?: $req->admin_notes }}</p>
                                        @else
                                            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-extrabold text-amber-800">Menunggu Persetujuan Admin</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if($req->status === 'approved')
                                            <a href="{{ route('leaveLetters.pdf', $req) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl bg-[#087F5B] px-3 py-1.5 text-[11px] font-bold text-white shadow-xs hover:bg-[#066347]">
                                                <i data-lucide="file-down" class="h-3.5 w-3.5"></i>
                                                <span>Unduh PDF</span>
                                            </a>
                                        @else
                                            <span class="text-[11px] text-slate-400">Menunggu selesai</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-10 text-center text-slate-400">Belum ada pengajuan surat izin.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($leaveRequests->hasPages())
                    <div class="border-t border-slate-100 px-4 py-3">{{ $leaveRequests->links() }}</div>
                @endif
            </div>
        </div>
    @else
        <!-- PANEL ADMIN & KEPALA MADRASAH: Tabel Persetujuan Bertahap -->
        <div class="mi-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-[#17365D] px-5 py-4 text-white">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#087F5B]">
                        <i data-lucide="clipboard-check" class="h-5 w-5"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-extrabold">
                            {{ $isKepala ? 'Persetujuan Tahap Akhir (Kepala Madrasah)' : 'Persetujuan Tahap 1 (Admin) - Pengajuan Surat Izin Guru' }}
                        </h2>
                        <p class="text-[11px] text-emerald-200">
                            {{ $isKepala
                                ? 'Setujui pengajuan yang telah diverifikasi Admin agar file PDF resmi terkirim ke panel guru.'
                                : 'Verifikasi pengajuan guru lalu teruskan ke Kepala Madrasah untuk persetujuan akhir.' }}
                        </p>
                    </div>
                </div>
                <span class="rounded-full bg-[#D6AD55] px-3 py-1 text-xs font-extrabold text-[#17365D]">
                    {{ $isKepala ? $pendingHeadmasterCount . ' Menunggu Kepala Madrasah' : $pendingAdminCount . ' Menunggu Admin' }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 bg-[#F5F8F7] text-[11px] font-bold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Siswa &amp; NIS</th>
                            <th class="px-4 py-3">Pengaju (Guru)</th>
                            <th class="px-4 py-3">Orang Tua &amp; Alasan</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Status Proses</th>
                            <th class="px-4 py-3 text-right">Aksi Persetujuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($leaveRequests as $req)
                            <tr class="hover:bg-[#F5F8F7]/60">
                                <td class="px-4 py-3">
                                    <p class="font-bold text-[#17365D]">{{ $req->student?->full_name }}</p>
                                    <p class="font-mono text-[11px] text-slate-500">NIS: {{ $req->student?->nis }} &bull; {{ $req->student?->activeClassAssignment?->classroom?->name ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-700">{{ $req->requester?->name ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-[#17365D]">{{ $req->parent_name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $req->reason }}</p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $req->start_date?->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">
                                    @if($req->status === 'approved')
                                        <span class="rounded-full bg-[#EAF5EF] px-2.5 py-0.5 text-[10px] font-extrabold text-[#087F5B]">Disetujui Selesai</span>
                                        <p class="mt-0.5 font-mono text-[10px] text-slate-500">{{ $req->letter_number }}</p>
                                    @elseif($req->status === 'pending_headmaster')
                                        <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-[10px] font-extrabold text-sky-800">Menunggu Kepala Madrasah</span>
                                        <p class="mt-0.5 font-mono text-[10px] text-slate-500">{{ $req->letter_number }}</p>
                                    @elseif($req->status === 'rejected')
                                        <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[10px] font-extrabold text-rose-700">Ditolak</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-extrabold text-amber-800">Menunggu Admin</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        @if($isAdmin && $req->status === 'pending_admin')
                                            <form method="POST" action="{{ route('leaveLetters.approveAdmin', $req) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-xl bg-[#087F5B] px-3 py-1.5 text-[11px] font-bold text-white hover:bg-[#066347]">
                                                    <i data-lucide="arrow-right-circle" class="h-3.5 w-3.5"></i> Setujui &amp; Teruskan ke Kepsek
                                                </button>
                                            </form>
                                            <button type="button" @click="openReject({{ $req->id }}, @js($req->student?->full_name ?? ''))" class="inline-flex items-center gap-1 rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-[11px] font-bold text-rose-700 hover:bg-rose-100">
                                                <i data-lucide="x" class="h-3.5 w-3.5"></i> Tolak
                                            </button>
                                        @elseif($isKepala && $req->status === 'pending_headmaster')
                                            <form method="POST" action="{{ route('leaveLetters.approveHeadmaster', $req) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="sync_attendance" value="1">
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-xl bg-[#087F5B] px-3 py-1.5 text-[11px] font-bold text-white hover:bg-[#066347]">
                                                    <i data-lucide="check-circle" class="h-3.5 w-3.5"></i> Setujui &amp; Kirim PDF ke Guru
                                                </button>
                                            </form>
                                            <button type="button" @click="openReject({{ $req->id }}, @js($req->student?->full_name ?? ''))" class="inline-flex items-center gap-1 rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-[11px] font-bold text-rose-700 hover:bg-rose-100">
                                                <i data-lucide="x" class="h-3.5 w-3.5"></i> Tolak
                                            </button>
                                        @elseif($req->status === 'approved')
                                            <a href="{{ route('leaveLetters.pdf', $req) }}" target="_blank" class="inline-flex items-center gap-1 rounded-xl bg-[#17365D] px-3 py-1.5 text-[11px] font-bold text-white hover:bg-[#102642]">
                                                <i data-lucide="file-down" class="h-3.5 w-3.5"></i> Unduh PDF
                                            </a>
                                        @elseif($req->status === 'rejected')
                                            <span class="text-[11px] text-slate-400">{{ $req->headmaster_notes ?: $req->admin_notes }}</span>
                                        @else
                                            <span class="text-[11px] text-slate-400">Menunggu Kepala Madrasah</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">Belum ada pengajuan surat izin.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($leaveRequests->hasPages())
                <div class="border-t border-slate-100 px-4 py-3">{{ $leaveRequests->links() }}</div>
            @endif
        </div>

        @if($isAdmin)
            <!-- Form Pembuatan Surat Langsung oleh Admin -->
            <div class="mi-card p-6">
                <div class="mb-5 flex items-center gap-3 border-b border-slate-100 pb-4">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#17365D] text-[#D6AD55]">
                        <i data-lucide="file-signature" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold text-[#17365D]">Buat &amp; Cetak Surat Izin Langsung (Admin)</h2>
                        <p class="text-xs text-slate-500">Terbitkan surat izin resmi secara langsung dalam format cetak A4 atau PDF.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('leaveLetters.generate') }}" target="_blank" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Pilih Peserta Didik *</label>
                        <select name="student_id" x-model="selectedStudentId" @change="onStudentChange()" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs font-semibold text-[#17365D]">
                            <option value="">-- Pilih Peserta Didik --</option>
                            @foreach($students as $st)
                                <option value="{{ $st->id }}">{{ $st->nis }} - {{ $st->full_name }} ({{ $st->activeClassAssignment?->classroom?->name ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Jenis Surat Izin *</label>
                        <select name="letter_type" x-model="letterType" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs font-semibold">
                            <option value="izin_tidak_masuk">Surat Izin Tidak Masuk Madrasah</option>
                            <option value="izin_sakit">Surat Keterangan Izin Sakit</option>
                            <option value="izin_pulang_awal">Surat Izin Pulang Awal / Meninggalkan Pelajaran</option>
                            <option value="dispensasi">Surat Dispensasi Kegiatan</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nomor Surat *</label>
                        <input type="text" name="letter_number" value="{{ $defaultNumber }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 font-mono text-xs font-semibold">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Tanggal Mulai *</label>
                        <input type="date" name="start_date" value="{{ $now->toDateString() }}" required class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>

                    <div x-show="letterType !== 'izin_pulang_awal'">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Tanggal Selesai (Opsional)</label>
                        <input type="date" name="end_date" value="{{ $now->toDateString() }}" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>

                    <div x-show="letterType === 'izin_pulang_awal'" x-cloak>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Jam Izin Keluar</label>
                        <input type="time" name="leave_time" value="{{ $now->format('H:i') }}" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Nama Orang Tua / Wali</label>
                        <input type="text" name="parent_name" x-model="parentName" placeholder="Otomatis terisi dari data siswa" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">No. Telepon Orang Tua / Wali</label>
                        <input type="text" name="parent_phone" x-model="parentPhone" placeholder="08xxxxxxxxxx" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Alasan / Keterangan Izin *</label>
                        <textarea name="reason" rows="3" required placeholder="Tuliskan alasan izin..." class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs"></textarea>
                    </div>

                    <div class="sm:col-span-2 rounded-2xl border border-[#087F5B]/20 bg-[#EAF5EF] p-3.5 text-xs">
                        <label class="flex items-center gap-2.5 font-bold text-[#065F46]">
                            <input type="checkbox" name="sync_attendance" value="1" checked class="h-4 w-4 rounded text-[#087F5B]">
                            <span>Sekaligus catat status Izin/Sakit ke daftar absensi pada tanggal tersebut</span>
                        </label>
                    </div>

                    <div class="sm:col-span-2 flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4">
                        <button type="submit" name="format" value="html" class="inline-flex items-center gap-2 rounded-xl border border-[#17365D] bg-white px-5 py-2.5 text-xs font-bold text-[#17365D] hover:bg-slate-50">
                            <i data-lucide="printer" class="h-4 w-4"></i>
                            <span>Preview &amp; Cetak A4</span>
                        </button>
                        <button type="submit" name="format" value="pdf" class="inline-flex items-center gap-2 rounded-xl bg-[#087F5B] px-5 py-2.5 text-xs font-bold text-white shadow-md hover:bg-[#066347]">
                            <i data-lucide="file-down" class="h-4 w-4"></i>
                            <span>Unduh PDF Resmi</span>
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <!-- Modal Tolak Pengajuan -->
        <div x-show="rejectModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4" x-cloak>
            <div @click.outside="rejectModal = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
                <h3 class="text-base font-extrabold text-[#17365D]">Tolak Pengajuan Surat Izin</h3>
                <p class="mt-1 text-xs text-slate-500">Pengajuan untuk <strong x-text="rejectStudentName"></strong></p>
                <form method="POST" :action="`{{ url('/surat-izin') }}/${rejectTargetId}/tolak`" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Alasan Penolakan</label>
                        <input type="text" name="notes" required placeholder="Contoh: Data kurang lengkap, harap perbaiki." class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="rejectModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                        <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700">Tolak Pengajuan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
