@extends('layouts.app')

@section('title', 'Riwayat Absensi')
@section('page_title', 'Riwayat Absensi Peserta Didik')
@section('page_subtitle', 'Log lengkap kehadiran QR Code & Manual beserta filter periode, detail, cetak, dan ekspor Excel')

@section('content')
@php $isAdmin = auth()->user()?->isAdmin(); @endphp

<div
    class="space-y-5"
    x-data="{
        detailOpen: false,
        editOpen: false,
        selected: { id: null, student_name: '', nis: '', classroom: '', date: '', time: '', status: 'Hadir', method: '', notes: '', recorder: '' },
        openDetail(item) { this.selected = item; this.detailOpen = true; },
        openEdit(item) { this.selected = item; this.editOpen = true; }
    }"
>
    <!-- Filters -->
    <div class="mi-card p-4 sm:p-5 no-print">
        <form method="GET" action="{{ route('attendance.history') }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-7">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama / NIS..." class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
            <input type="date" name="date" value="{{ request('date') }}" class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
            <select name="month" class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                <option value="">Semua Bulan</option>
                @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" @selected((string)request('month') === (string)$m)>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                @endfor
            </select>
            <select name="year" class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                <option value="">Semua Tahun</option>
                @for($y = now()->year; $y >= now()->year - 3; $y--)
                    <option value="{{ $y }}" @selected((string)request('year') === (string)$y)>{{ $y }}</option>
                @endfor
            </select>
            <select name="classroom_id" class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                <option value="">Semua Kelas</option>
                @foreach($classrooms as $cls)
                    <option value="{{ $cls->id }}" @selected((string)request('classroom_id') === (string)$cls->id)>{{ $cls->name }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                <option value="">Semua Status</option>
                @foreach(\App\Models\AttendanceRecord::STATUSES as $stOpt)
                    <option value="{{ $stOpt }}" @selected(request('status') === $stOpt)>{{ $stOpt }}</option>
                @endforeach
            </select>
            <select name="method" class="rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                <option value="">Semua Metode</option>
                <option value="QR" @selected(request('method') === 'QR')>QR</option>
                <option value="Manual" @selected(request('method') === 'Manual')>Manual</option>
            </select>

            <div class="sm:col-span-2 lg:col-span-7 flex flex-wrap items-center justify-between gap-2 pt-1">
                <div class="flex gap-2">
                    <button type="submit" class="rounded-xl bg-[#17365D] px-4 py-2 text-xs font-bold text-white">Terapkan Filter</button>
                    <a href="{{ route('attendance.history') }}" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600">Reset</a>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-[#17365D] hover:bg-slate-50">
                        <i data-lucide="printer" class="h-4 w-4"></i> Cetak
                    </button>
                    <a href="{{ route('attendance.history.export', request()->query()) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#087F5B] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#066347]">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4"></i> Export Excel
                    </a>
                    @if($isAdmin && $records->total() > 0)
                        <button
                            type="button"
                            @click="openConfirm('delete-all-history-form', 'Hapus Seluruh Riwayat Absensi?', 'PERINGATAN: Seluruh {{ $records->total() }} catatan riwayat absensi akan dihapus permanen. Lanjutkan?')"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100"
                        >
                            <i data-lucide="trash-2" class="h-4 w-4"></i> Hapus Semua
                        </button>
                    @endif
                </div>
            </div>
        </form>

        @if($isAdmin && $records->total() > 0)
            <form id="delete-all-history-form" method="POST" action="{{ route('attendance.history.destroyAll') }}" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        @endif
    </div>

    <!-- History Table -->
    <div class="mi-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-[#F5F8F7] text-[11px] font-bold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Nama Siswa</th>
                        <th class="px-4 py-3">NIS</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Jam Masuk</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Metode</th>
                        <th class="px-4 py-3">Keterangan</th>
                        <th class="px-4 py-3">Petugas</th>
                        <th class="px-4 py-3 text-right no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($records as $idx => $rec)
                        @php
                            $badge = match($rec->status) {
                                'Hadir' => 'bg-[#EAF5EF] text-[#087F5B]',
                                'Terlambat' => 'bg-amber-100 text-amber-800',
                                'Sakit' => 'bg-sky-100 text-sky-800',
                                'Izin' => 'bg-indigo-100 text-indigo-800',
                                default => 'bg-rose-100 text-rose-700',
                            };
                            $payload = [
                                'id' => $rec->id,
                                'student_name' => $rec->student?->full_name ?? '-',
                                'nis' => $rec->student?->nis ?? '-',
                                'classroom' => $rec->classroom?->name ?? '-',
                                'date' => $rec->attendance_date?->translatedFormat('d F Y') ?? '-',
                                'time' => $rec->check_in_time ? substr($rec->check_in_time, 0, 5) : '',
                                'status' => $rec->status,
                                'method' => $rec->method,
                                'notes' => $rec->notes ?? '-',
                                'recorder' => $rec->recorder?->name ?? 'Sistem QR',
                            ];
                        @endphp
                        <tr class="hover:bg-[#F5F8F7]/60">
                            <td class="px-4 py-3">{{ $records->firstItem() + $idx }}</td>
                            <td class="px-4 py-3 font-bold text-[#17365D]">{{ $rec->student?->full_name ?? '-' }}</td>
                            <td class="px-4 py-3 font-mono">{{ $rec->student?->nis ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $rec->classroom?->name ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $rec->attendance_date?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 font-mono">{{ $rec->check_in_time ? substr($rec->check_in_time, 0, 5) . ' WIB' : '-' }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $badge }}">{{ $rec->status }}</span></td>
                            <td class="px-4 py-3 font-semibold">{{ $rec->method }}</td>
                            <td class="px-4 py-3 max-w-[180px] truncate text-slate-500">{{ $rec->notes ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $rec->recorder?->name ?? 'Sistem QR' }}</td>
                            <td class="px-4 py-3 text-right no-print">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" x-on:click='openDetail(@json($payload))' class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-50" title="Detail">
                                        <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    </button>
                                    @if($canEdit)
                                        <button type="button" x-on:click='openEdit(@json($payload))' class="rounded-lg border border-slate-200 p-1.5 text-sky-600 hover:bg-sky-50" title="Edit">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        </button>
                                    @endif
                                    @if($isAdmin)
                                        <form id="del-att-{{ $rec->id }}" method="POST" action="{{ route('attendance.history.destroy', $rec) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" @click="openConfirm('del-att-{{ $rec->id }}', 'Hapus Riwayat?', 'Catatan absensi ini akan dihapus permanen.')" class="rounded-lg border border-slate-200 p-1.5 text-rose-600 hover:bg-rose-50" title="Hapus">
                                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-10 text-center text-slate-400">Tidak ada data absensi sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())
            <div class="border-t border-slate-100 px-4 py-3 no-print">{{ $records->links() }}</div>
        @endif
    </div>

    <!-- Detail Modal -->
    <div x-show="detailOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4" x-cloak>
        <div @click.outside="detailOpen = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
            <h3 class="text-base font-extrabold text-[#17365D]">Detail Catatan Absensi</h3>
            <dl class="mt-4 space-y-2.5 text-xs">
                <div class="flex justify-between"><dt class="text-slate-500">Nama Siswa</dt><dd class="font-bold" x-text="selected.student_name"></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">NIS / Kelas</dt><dd class="font-semibold" x-text="selected.nis + ' • ' + selected.classroom"></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Tanggal</dt><dd x-text="selected.date"></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Jam Masuk</dt><dd x-text="selected.time ? selected.time + ' WIB' : '-'"></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Status</dt><dd class="font-bold text-[#087F5B]" x-text="selected.status"></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Metode</dt><dd x-text="selected.method"></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Petugas</dt><dd x-text="selected.recorder"></dd></div>
                <div><dt class="text-slate-500">Keterangan</dt><dd class="mt-1 rounded-xl bg-[#F5F8F7] p-2.5" x-text="selected.notes"></dd></div>
            </dl>
            <div class="mt-5 text-right">
                <button @click="detailOpen = false" class="rounded-xl bg-[#17365D] px-4 py-2 text-xs font-bold text-white">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    @if($canEdit)
        <div x-show="editOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-[#102642]/60 p-4" x-cloak>
            <div @click.outside="editOpen = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
                <h3 class="text-base font-extrabold text-[#17365D]">Ubah Status Absensi</h3>
                <p class="mt-0.5 text-xs text-slate-500" x-text="selected.student_name + ' (' + selected.date + ')'"></p>
                <form method="POST" :action="`{{ url('/absensi/riwayat') }}/${selected.id}`" class="mt-4 space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Status</label>
                        <select name="status" x-model="selected.status" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                            @foreach(\App\Models\AttendanceRecord::STATUSES as $stOpt)
                                <option value="{{ $stOpt }}">{{ $stOpt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Jam Masuk</label>
                        <input type="time" name="check_in_time" x-model="selected.time" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[#17365D]">Keterangan</label>
                        <input type="text" name="notes" x-model="selected.notes" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2 text-xs">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editOpen = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                        <button type="submit" class="rounded-xl bg-[#087F5B] px-4 py-2 text-xs font-bold text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
