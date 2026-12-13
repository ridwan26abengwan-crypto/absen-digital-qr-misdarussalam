@extends('layouts.app')

@section('title', 'Detail Kelas ' . $classroom->name)
@section('page_title', $classroom->name)
@section('page_subtitle', 'Wali Kelas: ' . ($classroom->homeroomTeacher?->full_name ?? 'Belum ditugaskan') . ' • TP ' . ($classroom->schoolYear?->label ?? '-'))

@section('content')
@php $isAdmin = auth()->user()?->isAdmin(); @endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('classrooms.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#087F5B] hover:underline">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke Daftar Kelas
        </a>

        @if($isAdmin && $unassignedStudents->isNotEmpty())
            <form method="POST" action="{{ route('classrooms.assignStudent', $classroom) }}" class="flex items-center gap-2">
                @csrf
                <select name="student_id" required class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                    <option value="">-- Tempatkan Siswa Belum Berkelas --</option>
                    @foreach($unassignedStudents as $us)
                        <option value="{{ $us->id }}">{{ $us->nis }} - {{ $us->full_name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-[#087F5B] px-4 py-2 text-xs font-bold text-white">Tempatkan</button>
            </form>
        @endif
    </div>

    <div class="mi-card overflow-hidden">
        <div class="border-b border-slate-100 bg-[#F5F8F7] px-5 py-3.5 flex items-center justify-between">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#17365D]">
                Daftar Peserta Didik ({{ $classroom->activeAssignments->count() }} siswa)
            </h3>
            @if($isAdmin)
                <a href="{{ route('qrcodes.printCards', ['scope' => 'class', 'classroom_id' => $classroom->id]) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg bg-[#17365D] px-3 py-1.5 text-[11px] font-bold text-white">
                    <i data-lucide="id-card" class="h-3.5 w-3.5"></i> Cetak Kartu Kelas Ini
                </a>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-100 text-[11px] font-bold uppercase text-slate-400">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">NIS</th>
                        <th class="px-4 py-3">Nama Lengkap</th>
                        <th class="px-4 py-3">L/P</th>
                        <th class="px-4 py-3">QR Status</th>
                        @if($isAdmin)
                            <th class="px-4 py-3 text-right">Pindah Kelas</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($classroom->activeAssignments as $idx => $assignment)
                        @php $st = $assignment->student; @endphp
                        @if($st)
                            <tr class="hover:bg-[#F5F8F7]/60">
                                <td class="px-4 py-3">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3 font-mono font-bold">{{ $st->nis }}</td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('students.show', $st) }}" class="font-bold text-[#17365D] hover:text-[#087F5B] hover:underline">{{ $st->full_name }}</a>
                                </td>
                                <td class="px-4 py-3">{{ $st->gender }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $st->activeQrCode ? 'bg-[#EAF5EF] text-[#087F5B]' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $st->activeQrCode ? 'QR Aktif' : 'Belum Ada QR' }}
                                    </span>
                                </td>
                                @if($isAdmin)
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="{{ route('classrooms.moveStudent', $classroom) }}" class="inline-flex items-center gap-1.5">
                                            @csrf
                                            <input type="hidden" name="student_id" value="{{ $st->id }}">
                                            <select name="target_classroom_id" required class="rounded-lg border border-slate-200 bg-[#F5F8F7] px-2.5 py-1 text-[11px]">
                                                <option value="">Pindah ke...</option>
                                                @foreach($allClassrooms->where('id', '!=', $classroom->id) as $target)
                                                    <option value="{{ $target->id }}">{{ $target->name }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="rounded-lg bg-[#17365D] px-2.5 py-1 text-[11px] font-bold text-white">Pindah</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">Belum ada peserta didik di kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
