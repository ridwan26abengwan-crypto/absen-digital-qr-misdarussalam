@extends('layouts.app')

@section('title', 'Scan QR Code')
@section('page_title', 'Scanner Absensi QR Code')
@section('page_subtitle', 'Pindai kartu absensi peserta didik menggunakan kamera HP, webcam laptop, atau input NIS manual')

@section('content')
<div
    class="grid grid-cols-1 gap-6 lg:grid-cols-12"
    x-data="qrScannerApp()"
    x-init="init()"
>
    <!-- Left Column: Camera Scanner & Manual Fallback -->
    <div class="space-y-5 lg:col-span-7">
        <div class="mi-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-[#17365D] px-5 py-4 text-white">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#087F5B]">
                        <i data-lucide="camera" class="h-5 w-5"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-extrabold">Pemindai Kamera QR</h2>
                        <p class="text-[11px] text-emerald-200">
                            @if($schedule)
                                Jadwal: {{ substr($schedule->start_time, 0, 5) }} - {{ substr($schedule->late_deadline, 0, 5) }} WIB (Tepat waktu &le; {{ substr($schedule->on_time_deadline, 0, 5) }})
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="voiceEnabled = !voiceEnabled"
                        class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-bold transition"
                        :class="voiceEnabled ? 'border-emerald-300/40 bg-white/15 text-white' : 'border-white/20 bg-white/5 text-slate-300'"
                        title="Aktif/nonaktifkan suara penyebutan nama"
                    >
                        <i :data-lucide="voiceEnabled ? 'volume-2' : 'volume-x'" class="h-4 w-4"></i>
                        <span x-text="voiceEnabled ? 'Suara Aktif' : 'Suara Senyap'"></span>
                    </button>
                    <button
                        type="button"
                        x-show="!scanning"
                        @click="startScanner()"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#087F5B] px-4 py-2 text-xs font-bold text-white shadow-md hover:bg-[#066347]"
                    >
                        <i data-lucide="play" class="h-4 w-4"></i>
                        <span>Aktifkan Kamera</span>
                    </button>
                    <button
                        type="button"
                        x-show="scanning"
                        @click="stopScanner()"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700"
                        x-cloak
                    >
                        <i data-lucide="square" class="h-4 w-4"></i>
                        <span>Matikan Kamera</span>
                    </button>
                </div>
            </div>

            <div class="p-5 space-y-4">
                <!-- Controls: Class Filter & Camera Selection -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Filter Kelas (Opsional)</label>
                        <select x-model="classroomId" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs font-semibold text-[#17365D]">
                            <option value="">Semua Kelas</option>
                            @foreach($classrooms as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Pilih Kamera (Depan / Belakang)</label>
                        <select x-model="selectedCameraId" @change="switchCamera()" class="w-full rounded-xl border border-slate-200 bg-[#F5F8F7] px-3 py-2.5 text-xs font-semibold text-[#17365D]">
                            <option value="">Otomatis (Kamera Belakang jika tersedia)</option>
                            <template x-for="cam in cameras" :key="cam.id">
                                <option :value="cam.id" x-text="cam.label || ('Kamera ' + cam.id)"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <!-- Camera Viewport -->
                <div class="relative overflow-hidden rounded-2xl border-2 border-dashed border-[#087F5B]/40 bg-[#102642] min-h-[280px] flex items-center justify-center">
                    <div id="qr-reader" class="w-full"></div>

                    <!-- Placeholder when camera off -->
                    <div x-show="!scanning" class="absolute inset-0 flex flex-col items-center justify-center p-6 text-center text-white">
                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/10 text-[#D6AD55]">
                            <i data-lucide="scan-line" class="h-8 w-8"></i>
                        </div>
                        <p class="mt-3 text-sm font-bold">Kamera Siap Diaktifkan</p>
                        <p class="mt-1 max-w-xs text-xs text-slate-300">Tekan tombol "Aktifkan Kamera" lalu arahkan Kartu Absensi Digital ke kamera.</p>

                        <template x-if="!isSecureContext">
                            <div class="mt-3 max-w-md rounded-xl border border-amber-300/40 bg-amber-500/15 px-3.5 py-2.5 text-[11px] text-amber-100">
                                <p class="font-bold">Akses kamera live memerlukan HTTPS atau localhost.</p>
                                <p class="mt-1">Buka lewat <a :href="'https://' + window.location.host + window.location.pathname" class="underline font-bold text-white">mode HTTPS</a> atau gunakan tombol <strong>Foto Kamera / Gambar QR</strong> di bawah.</p>
                            </div>
                        </template>

                        <p x-show="cameraError" x-text="cameraError" class="mt-3 rounded-xl bg-rose-500/20 px-3 py-2 text-xs text-rose-200" x-cloak></p>
                    </div>

                    <!-- Animated Scan Overlay -->
                    <div x-show="scanning" class="pointer-events-none absolute inset-x-10 top-6 bottom-6 border-2 border-[#D6AD55]/60 rounded-2xl" x-cloak>
                        <div class="scan-laser h-0.5 w-full bg-gradient-to-r from-transparent via-[#D6AD55] to-transparent"></div>
                    </div>
                </div>

                <!-- Photo / File QR Fallback (works on HTTP & HTTPS) -->
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#087F5B]/25 bg-[#EAF5EF] px-4 py-3">
                    <div class="text-xs">
                        <p class="font-extrabold text-[#17365D]">Scan Lewat Foto Kamera HP / Gambar QR</p>
                        <p class="text-[11px] text-slate-600">Alternatif instan jika kamera live diblokir di koneksi HTTP.</p>
                    </div>
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-[#087F5B] px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-[#066347]">
                        <i data-lucide="camera" class="h-4 w-4"></i>
                        <span>Ambil Foto / Pilih QR</span>
                        <input type="file" accept="image/*" capture="environment" class="hidden" @change="scanImageFile($event)">
                    </label>
                </div>
                <div id="qr-file-reader" class="hidden"></div>

                <!-- Manual Input Fallback -->
                <div class="rounded-2xl border border-slate-200 bg-[#F5F8F7] p-4">
                    <p class="mb-2 text-xs font-extrabold text-[#17365D]">Pencarian Manual / Input NIS atau Token</p>
                    <form @submit.prevent="submitManual()" class="flex flex-col gap-2 sm:flex-row">
                        <input
                            type="text"
                            x-model="manualInput"
                            list="student-nis-list"
                            placeholder="Ketik NIS siswa atau tempel Token QR..."
                            class="flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-medium outline-none focus:border-[#087F5B]"
                        >
                        <datalist id="student-nis-list">
                            @foreach($studentsForQuickSearch as $st)
                                <option value="{{ $st->nis }}">{{ $st->full_name }} ({{ $st->activeClassAssignment?->classroom?->name ?? '-' }})</option>
                            @endforeach
                        </datalist>
                        <button type="submit" :disabled="processing" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#17365D] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#102642] disabled:opacity-60">
                            <i data-lucide="check-circle" class="h-4 w-4"></i>
                            <span x-text="processing ? 'Memproses...' : 'Catat Hadir'"></span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Scan Result & Today's Live Log -->
    <div class="space-y-5 lg:col-span-5">
        <!-- Result Display Card -->
        <div class="mi-card p-5">
            <h3 class="mb-3 text-xs font-extrabold uppercase tracking-wider text-slate-400">Hasil Pemindaian Terakhir</h3>

            <template x-if="!lastResult">
                <div class="rounded-2xl border border-dashed border-slate-200 bg-[#F5F8F7] p-8 text-center">
                    <x-illustrations.student-boy class="mx-auto h-16 w-16 opacity-80" />
                    <p class="mt-3 text-sm font-bold text-[#17365D]">Menunggu Pemindaian</p>
                    <p class="mt-1 text-xs text-slate-500">Hasil validasi QR, foto siswa, waktu, dan status kehadiran akan tampil di sini.</p>
                </div>
            </template>

            <template x-if="lastResult">
                <div
                    class="rounded-2xl border-2 p-5 transition-all"
                    :class="lastResult.ok
                        ? 'border-[#087F5B] bg-[#EAF5EF]'
                        : (lastResult.code === 'SISWA_SUDAH_ABSEN' ? 'border-amber-400 bg-amber-50' : 'border-rose-400 bg-rose-50')"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-extrabold"
                            :class="lastResult.ok
                                ? 'bg-[#087F5B] text-white'
                                : (lastResult.code === 'SISWA_SUDAH_ABSEN' ? 'bg-amber-500 text-white' : 'bg-rose-600 text-white')"
                            x-text="lastResult.title"
                        ></span>
                        <span class="text-[11px] font-mono text-slate-500" x-text="lastResult.attendance ? lastResult.attendance.time : ''"></span>
                    </div>

                    <p class="mt-2.5 text-xs font-semibold text-[#17365D]" x-text="lastResult.message"></p>

                    <template x-if="lastResult.student">
                        <div class="mt-4 flex items-center gap-3.5 rounded-2xl bg-white p-3.5 shadow-xs">
                            <template x-if="lastResult.student.photo_url">
                                <img :src="lastResult.student.photo_url" class="h-14 w-14 rounded-xl object-cover border border-slate-200">
                            </template>
                            <template x-if="!lastResult.student.photo_url">
                                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-[#17365D] text-lg font-extrabold text-[#D6AD55]" x-text="lastResult.student.full_name.charAt(0)"></div>
                            </template>
                            <div class="min-w-0 flex-1 text-xs">
                                <p class="truncate text-sm font-extrabold text-[#17365D]" x-text="lastResult.student.full_name"></p>
                                <p class="text-slate-500">NIS: <span class="font-mono font-bold" x-text="lastResult.student.nis"></span></p>
                                <p class="text-[#087F5B] font-bold">
                                    <span x-text="lastResult.student.classroom"></span> &bull;
                                    <span x-text="lastResult.attendance.date"></span> &bull;
                                    <span x-text="lastResult.attendance.status"></span>
                                </p>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <!-- Recent Scans Today -->
        <div class="mi-card p-5">
            <h3 class="mb-3 text-xs font-extrabold uppercase tracking-wider text-slate-400">Riwayat Scan Hari Ini</h3>
            <div class="space-y-2.5 max-h-80 overflow-y-auto">
                <template x-for="item in liveFeed" :key="item.key">
                    <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                        <div>
                            <p class="font-bold text-[#17365D]" x-text="item.name"></p>
                            <p class="text-[11px] text-slate-500" x-text="item.classroom + ' • ' + item.time"></p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                              :class="item.status === 'Hadir' ? 'bg-[#EAF5EF] text-[#087F5B]' : 'bg-amber-100 text-amber-800'"
                              x-text="item.status"></span>
                    </div>
                </template>

                @foreach($recentScans as $rec)
                    <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-[#F5F8F7] px-3.5 py-2.5 text-xs">
                        <div>
                            <p class="font-bold text-[#17365D]">{{ $rec->student?->full_name }}</p>
                            <p class="text-[11px] text-slate-500">{{ $rec->classroom?->name }} &bull; {{ $rec->check_in_time ? substr($rec->check_in_time, 0, 5) . ' WIB' : '-' }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $rec->status === 'Hadir' ? 'bg-[#EAF5EF] text-[#087F5B]' : 'bg-amber-100 text-amber-800' }}">
                            {{ $rec->status }}
                        </span>
                    </div>
                @endforeach

                @if($recentScans->isEmpty())
                    <p x-show="liveFeed.length === 0" class="py-4 text-center text-xs text-slate-400">Belum ada scan hari ini.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function qrScannerApp() {
    return {
        scanner: null,
        scanning: false,
        processing: false,
        cameras: [],
        selectedCameraId: '',
        classroomId: '',
        manualInput: '',
        cameraError: '',
        lastResult: null,
        lastScannedToken: '',
        lastScannedAt: 0,
        liveFeed: [],
        voiceEnabled: true,
        isSecureContext: window.isSecureContext || ['localhost', '127.0.0.1'].includes(window.location.hostname),

        async init() {
            // Some browsers load their voice list lazily; asking early makes it ready for the first scan.
            window.speechSynthesis?.getVoices();

            if (window.Html5Qrcode) {
                try {
                    this.cameras = await window.Html5Qrcode.getCameras();
                    const backCam = this.cameras.find(c => /back|rear|environment/i.test(c.label));
                    if (backCam) this.selectedCameraId = backCam.id;
                    else if (this.cameras.length > 0) this.selectedCameraId = this.cameras[0].id;
                } catch (e) {
                    // Permission not granted yet; user can click Aktifkan Kamera
                }
            }
        },

        async startScanner() {
            this.cameraError = '';
            if (!window.Html5Qrcode) {
                this.cameraError = 'Library kamera belum termuat.';
                return;
            }
            try {
                if (!this.cameras.length) {
                    this.cameras = await window.Html5Qrcode.getCameras();
                    if (this.cameras.length && !this.selectedCameraId) {
                        const backCam = this.cameras.find(c => /back|rear|environment/i.test(c.label));
                        this.selectedCameraId = backCam ? backCam.id : this.cameras[0].id;
                    }
                }
                this.scanner = new window.Html5Qrcode('qr-reader');
                const cameraConfig = this.selectedCameraId
                    ? this.selectedCameraId
                    : { facingMode: 'environment' };

                await this.scanner.start(
                    cameraConfig,
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    (decodedText) => this.onScanSuccess(decodedText),
                    () => {}
                );
                this.scanning = true;
            } catch (err) {
                this.cameraError = 'Tidak dapat mengakses kamera. Pastikan izin kamera aktif dan gunakan HTTPS/localhost.';
                this.scanning = false;
            }
        },

        async stopScanner() {
            if (this.scanner && this.scanning) {
                try {
                    await this.scanner.stop();
                    await this.scanner.clear();
                } catch (e) {}
            }
            this.scanning = false;
        },

        async switchCamera() {
            if (this.scanning) {
                await this.stopScanner();
                await this.startScanner();
            }
        },

        async onScanSuccess(token) {
            const now = Date.now();
            if (this.processing) return;
            if (token === this.lastScannedToken && now - this.lastScannedAt < 2500) return;

            this.lastScannedToken = token;
            this.lastScannedAt = now;
            await this.sendScan({ token, classroom_id: this.classroomId || null });
        },

        async submitManual() {
            const val = this.manualInput.trim();
            if (!val) return;
            const payload = val.startsWith('MDS-')
                ? { token: val, classroom_id: this.classroomId || null }
                : { nis: val, classroom_id: this.classroomId || null };

            await this.sendScan(payload);
            this.manualInput = '';
        },

        async scanImageFile(event) {
            const file = event.target?.files?.[0];
            if (!file || !window.Html5Qrcode) return;

            this.cameraError = '';
            this.processing = true;
            try {
                const fileScanner = new window.Html5Qrcode('qr-file-reader');
                const decodedToken = await fileScanner.scanFile(file, false);
                await fileScanner.clear();
                await this.sendScan({ token: decodedToken, classroom_id: this.classroomId || null });
            } catch (err) {
                this.lastResult = {
                    ok: false,
                    code: 'QR_TIDAK_TERBACA',
                    title: 'QR TIDAK TERBACA',
                    message: 'Pastikan foto QR Code jelas dan tidak buram lalu coba lagi.',
                    student: null,
                    attendance: null
                };
                this.playTone(false);
            } finally {
                this.processing = false;
                event.target.value = '';
            }
        },

        async sendScan(payload) {
            this.processing = true;
            try {
                const res = await fetch('{{ route('scan.process') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                this.lastResult = data;
                this.playTone(data.ok);
                this.speakAnnouncement(data);

                if (data.ok && data.student && data.attendance) {
                    this.liveFeed.unshift({
                        key: Date.now() + Math.random(),
                        name: data.student.full_name,
                        classroom: data.student.classroom,
                        time: data.attendance.time,
                        status: data.attendance.status
                    });
                }
            } catch (err) {
                this.lastResult = {
                    ok: false,
                    code: 'ERROR',
                    title: 'KONEKSI GAGAL',
                    message: 'Gagal menghubungi server absensi. Periksa koneksi jaringan.',
                    student: null,
                    attendance: null
                };
            } finally {
                this.processing = false;
            }
        },

        playTone(isSuccess) {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.frequency.value = isSuccess ? 880 : 320;
                osc.type = isSuccess ? 'sine' : 'triangle';
                gain.gain.setValueAtTime(0.12, ctx.currentTime);
                osc.start();
                osc.stop(ctx.currentTime + (isSuccess ? 0.16 : 0.25));
            } catch (e) {}
        },

        // Speech engines may spell out ALL-CAPS words letter by letter, so names are read in title case.
        spokenName(name) {
            return String(name)
                .toLowerCase()
                .replace(/(^|\s)(m|muh|moh|mhd)(\.\s*|\s+)/g, '$1muhammad ')
                .replace(/(^|[\s.-])\p{L}/gu, (match) => match.toUpperCase())
                .trim();
        },

        // "Kelas III" or "Kelas 3A" is read as "Kelas tiga" / "Kelas tiga A".
        spokenClass(classroom) {
            const words = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam'];
            const romans = { I: 1, II: 2, III: 3, IV: 4, V: 5, VI: 6 };

            return String(classroom ?? '').replace(
                /\b(VI|IV|V|III|II|I|[1-6])(?:[\s-]?([A-H]))?\b/i,
                (match, grade, group) => words[romans[grade.toUpperCase()] ?? Number(grade)] + (group ? ` ${group.toUpperCase()}` : '')
            );
        },

        // Android reports Indonesian as "in_ID", other platforms as "id-ID".
        indonesianVoice() {
            const voices = window.speechSynthesis.getVoices().filter(v => /^(id|in)([-_]|$)/i.test(v.lang));

            return voices.find(v => /google|natural|online/i.test(v.name)) ?? voices[0];
        },

        speakAnnouncement(data) {
            if (!this.voiceEnabled || typeof window.speechSynthesis === 'undefined') return;

            try {
                window.speechSynthesis.cancel();
                let text = '';

                if (data.ok && data.student && data.attendance) {
                    const statusText = data.attendance.status === 'Terlambat'
                        ? 'tercatat hadir terlambat'
                        : 'tercatat hadir';
                    text = `Terima kasih, ${this.spokenName(data.student.full_name)}. ${this.spokenClass(data.student.classroom)}, ${statusText}.`;
                } else if (data.code === 'SISWA_SUDAH_ABSEN' && data.student) {
                    text = `Maaf, ${this.spokenName(data.student.full_name)}, sudah absen hari ini.`;
                } else if (data.title) {
                    text = data.title.toLowerCase();
                }

                if (!text) return;

                const utter = new SpeechSynthesisUtterance(text);
                utter.lang = 'id-ID';
                utter.rate = 0.9;
                utter.pitch = 1.0;

                const voice = this.indonesianVoice();
                if (voice) utter.voice = voice;

                setTimeout(() => {
                    window.speechSynthesis.speak(utter);
                }, 180);
            } catch (e) {}
        }
    };
}
</script>
@endpush
