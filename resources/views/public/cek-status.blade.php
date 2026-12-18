<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JAGA HAJI — Cek Status Kesiapan Jamaah Haji Kota Pasuruan</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Poppins"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        serif: ['"Amiri"', 'Georgia', 'serif'],
                    }
                }
            }
        }
    </script>
    <style>
        .btn-gold {
            background: linear-gradient(135deg, #c9a961 0%, #b8941e 100%);
            box-shadow: 0 4px 14px rgba(201, 169, 97, 0.35);
        }
        .btn-gold:hover {
            background: linear-gradient(135deg, #b8941e 0%, #9e7c16 100%);
        }
    </style>
</head>
<body class="font-sans bg-[#faf7ee] min-h-screen text-[#1a1410]">
    <header class="bg-[#1a1410] text-white shadow border-b-4 border-[#c9a961]">
        <div class="max-w-3xl mx-auto px-4 py-5 flex items-center justify-between gap-3">
            <div>
                <p class="text-xs uppercase tracking-wider text-[#c9a961] font-semibold">Kantor Kementerian Haji dan Umrah Kota Pasuruan</p>
                <h1 class="font-serif text-2xl font-bold mt-0.5">JAGA HAJI — Cek Status Kesiapan Jamaah</h1>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('landing') }}" class="text-xs bg-white/10 hover:bg-white/20 border border-[#c9a961]/40 text-[#fff8e7] px-3 py-1.5 rounded-lg transition">Beranda</a>
                <a href="/admin/login" class="btn-gold text-xs text-white font-semibold px-3 py-1.5 rounded-lg transition">Login Petugas</a>
            </div>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-8 space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-[#c9a961]/30 p-6">
            <h2 class="font-serif text-xl font-bold text-[#1a1410] mb-1">Verifikasi Data Jamaah</h2>
            <p class="text-sm text-stone-600 mb-4">Masukkan <strong>Nomor Porsi (10 digit)</strong> dan <strong>Tanggal Lahir</strong> Anda untuk memantau progres Istithaah, Pelunasan BPIH, Paspor/BioVisa, dan Kloter.</p>

            @if ($errors->any())
                <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('public.cek-status.check') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Nomor Porsi</label>
                    <input type="text" name="no_porsi" value="{{ old('no_porsi', $pilgrim->no_porsi ?? '') }}" placeholder="Contoh: 1300XXXXXX" required
                           class="w-full rounded-xl border border-[#c9a961]/50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#c9a961]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700 mb-1">Tanggal Lahir</label>
                    <input type="date" name="birth_date" value="{{ old('birth_date', isset($pilgrim) && $pilgrim->birth_date ? $pilgrim->birth_date->format('Y-m-d') : '') }}" required
                           class="w-full rounded-xl border border-[#c9a961]/50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#c9a961]">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn-gold w-full text-white font-semibold py-2 px-4 rounded-xl text-sm transition">
                        Cek Status Saya
                    </button>
                </div>
            </form>
        </div>

        @if (isset($pilgrim) && isset($enrollment))
            @php
                $isCadangan = $enrollment->isCadangan();
                $istithaah = $enrollment->healthRecord?->istithaah_status ?? 'BELUM_PERIKSA';
                $lunas = ($enrollment->payment?->payment_status ?? 'BELUM_LUNAS') === 'LUNAS';
                $verif = $enrollment->document?->verification_status ?? 'BELUM_PASPOR';
                $biovisa = ($enrollment->document?->biovisa_status ?? 'BELUM') === 'SUDAH';

                $quotaLabel = match ($enrollment->quota_category) {
                    'CADANGAN' => 'Jamaah Cadangan',
                    'LANSIA' => 'Prioritas Lansia',
                    'LUNAS_TUNDA' => 'Lunas Tunda',
                    'PENGGABUNGAN_MAHRAM' => 'Penggabungan Keluarga / Mahram',
                    'PENDAMPING_LANSIA' => 'Pendamping Lansia',
                    default => 'Jamaah Reguler (Urut Porsi)',
                };

                $departureLabel = match ($enrollment->departure_status) {
                    'BERANGKAT' => $isCadangan ? 'Bersedia Berangkat' : 'Siap Berangkat',
                    'BELUM_KONFIRMASI' => 'Belum Konfirmasi',
                    'TUNDA' => 'Menunda Keberangkatan',
                    'BATAL' => 'Batal Berangkat',
                    'WAFAT' => 'Wafat',
                    'MUTASI_KELUAR' => 'Pindah Keberangkatan (Mutasi)',
                    default => str_replace('_', ' ', (string) $enrollment->departure_status),
                };

                $departureBadgeLabel = $enrollment->departure_status === 'BERANGKAT' && $isCadangan
                    ? 'Bersedia Berangkat (Cadangan)'
                    : $departureLabel;

                $istithaahLabel = match ($istithaah) {
                    'MEMENUHI' => 'Sehat / Layak Terbang',
                    'MEMENUHI_DENGAN_PENDAMPINGAN' => 'Layak dengan Pendampingan',
                    'TIDAK_MEMENUHI' => 'Belum Memenuhi Syarat',
                    default => 'Belum Periksa',
                };

                $pasporVisaLabel = match (true) {
                    $verif === 'TERIMA' && $biovisa => 'Lengkap & Diterima',
                    $verif === 'TERIMA' => 'Paspor Diterima (Menunggu Biometrik)',
                    $verif === 'MENUNGGU' => 'Sedang Diperiksa Petugas',
                    $verif === 'DIPERBAIKI' => 'Perlu Perbaikan Data',
                    $verif === 'TOLAK' => 'Perlu Diperbaiki (Ditolak)',
                    default => 'Belum Kumpul Paspor',
                };
            @endphp

            <div class="bg-white rounded-2xl shadow-sm border border-[#c9a961]/30 p-6 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-[#c9a961]/20 pb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-[#fff8e7] text-[#9e7c16] border border-[#c9a961]/40">No. Porsi: {{ $pilgrim->no_porsi }}</span>
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full {{ $isCadangan ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-stone-100 text-stone-700 border border-stone-200' }}">{{ $quotaLabel }}</span>
                        </div>
                        <h3 class="font-serif text-2xl font-bold text-[#1a1410] mt-1.5">{{ $pilgrim->full_name }}</h3>
                        <p class="text-sm text-stone-500">
                            Musim: {{ $enrollment->hajjSeason?->name ?? '-' }} • KBIHU: {{ $enrollment->kbihu?->name ?? 'Mandiri / Non KBIHU' }}
                        </p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $enrollment->departure_status === 'BERANGKAT' ? ($isCadangan ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-[#0f6938]/15 text-[#0f6938]') : 'bg-[#c9a961]/20 text-[#9e7c16]' }}">
                        Status: {{ $departureBadgeLabel }}
                    </span>
                </div>

                {{-- 5-Stage Progress (Bahasa Sederhana & Mudah Dipahami) --}}
                <div class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-center">
                    <div class="p-3 rounded-xl border {{ $enrollment->departure_status === 'BERANGKAT' ? ($isCadangan ? 'bg-amber-50 border-amber-300' : 'bg-[#0f6938]/10 border-[#0f6938]/30') : 'bg-stone-50 border-stone-200' }}">
                        <div class="text-xs text-stone-500">1. Kesediaan</div>
                        <div class="font-bold text-xs sm:text-sm mt-1 {{ $isCadangan && $enrollment->departure_status === 'BERANGKAT' ? 'text-amber-900' : '' }}">{{ $departureLabel }}</div>
                        @if ($isCadangan && $enrollment->departure_status === 'BERANGKAT')
                            <div class="text-[10px] text-amber-700 mt-0.5">Menunggu sisa kuota</div>
                        @endif
                    </div>
                    <div class="p-3 rounded-xl border {{ in_array($istithaah, ['MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN']) ? 'bg-[#0f6938]/10 border-[#0f6938]/30' : ($istithaah === 'TIDAK_MEMENUHI' ? 'bg-red-50 border-red-200' : 'bg-stone-50 border-stone-200') }}">
                        <div class="text-xs text-stone-500">2. Kesehatan</div>
                        <div class="font-bold text-xs mt-1">{{ $istithaahLabel }}</div>
                    </div>
                    <div class="p-3 rounded-xl border {{ $lunas ? 'bg-[#0f6938]/10 border-[#0f6938]/30' : 'bg-[#fff8e7] border-[#c9a961]/50' }}">
                        <div class="text-xs text-stone-500">3. Biaya Haji</div>
                        <div class="font-bold text-xs sm:text-sm mt-1">{{ $lunas ? 'Sudah Lunas' : 'Belum Lunas' }}</div>
                    </div>
                    <div class="p-3 rounded-xl border {{ $verif === 'TERIMA' && $biovisa ? 'bg-[#0f6938]/10 border-[#0f6938]/30' : (in_array($verif, ['TOLAK', 'DIPERBAIKI']) ? 'bg-red-50 border-red-200' : 'bg-stone-50 border-stone-200') }}">
                        <div class="text-xs text-stone-500">4. Paspor &amp; Visa</div>
                        <div class="font-bold text-xs mt-1">{{ $pasporVisaLabel }}</div>
                    </div>
                    <div class="p-3 rounded-xl border {{ $enrollment->kloter ? 'bg-[#0f6938]/10 border-[#0f6938]/30' : 'bg-stone-50 border-stone-200' }}">
                        <div class="text-xs text-stone-500">5. Kloter</div>
                        <div class="font-bold text-xs sm:text-sm mt-1">{{ $enrollment->kloter ?? 'Menunggu' }}</div>
                    </div>
                </div>

                @php
                    $damPaid = $enrollment->payment?->dam_status === 'SUDAH';
                    $damType = $enrollment->payment?->dam_type;
                    $damPaidAtText = $enrollment->payment?->dam_paid_at
                        ? \App\Models\HajjSeason::formatDateLong($enrollment->payment->dam_paid_at)
                        : null;
                    $damConfirmCode = $enrollment->payment?->dam_confirm_code;
                @endphp

                <div class="p-3.5 rounded-xl border flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm {{ $damPaid ? 'bg-[#0f6938]/10 border-[#0f6938]/30 text-[#14532d]' : 'bg-stone-50 border-stone-200 text-stone-700' }}">
                    <div class="space-y-0.5">
                        <div class="font-bold">
                            Pembayaran DAM:
                            @if ($damPaid)
                                <span class="text-[#0f6938]">Sudah Bayar</span>
                            @else
                                <span class="text-stone-600">Belum Tercatat</span>
                            @endif
                        </div>
                        @if ($damPaid)
                            <div class="text-xs text-[#14532d]/90">
                                {{ $damType ?: 'Tercatat di SISKOHAT' }}{{ $damPaidAtText ? " • Tgl. Setor: {$damPaidAtText}" : '' }}{{ $damConfirmCode ? " • Kode: {$damConfirmCode}" : '' }}
                            </div>
                        @else
                            <div class="text-xs text-stone-500">
                                Data setoran DAM akan muncul otomatis setelah sinkronisasi data SISKOHAT oleh petugas.
                            </div>
                        @endif
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $damPaid ? 'bg-[#0f6938] text-white' : 'bg-stone-200 text-stone-600' }}">
                        {{ $damPaid ? 'DAM LUNAS' : 'BELUM DAM' }}
                    </span>
                </div>

                @php
                    $isApprovedMerger = (isset($merger) && $merger?->status === 'DISETUJUI')
                        || (in_array($enrollment->quota_category, ['PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'], true) && $enrollment->departure_status === 'BERANGKAT');
                    $hasPassportCollected = $enrollment->document && ($enrollment->document->passport_status === 'SUDAH' || $enrollment->document->passport_collected_at !== null);
                    $stage2Range = $enrollment->hajjSeason?->stage2PeriodLabel() ?? 'Pelunasan Tahap II';
                    $passportDeadlineText = $enrollment->hajjSeason?->passport_deadline
                        ? \App\Models\HajjSeason::formatDateLong($enrollment->hajjSeason->passport_deadline)
                        : null;
                @endphp

                @if ($isApprovedMerger)
                    <div class="p-4 rounded-xl bg-[#0f6938]/10 border border-[#0f6938]/35 text-xs sm:text-sm text-[#14532d] space-y-2">
                        <p class="font-bold text-[#0f6938]">
                            Alhamdulillah, Usulan Penggabungan / Pendampingan Anda DISETUJUI
                        </p>
                        <p>
                            @if (isset($merger) && $merger?->primary_name)
                                Terhubung dengan <strong>{{ $merger->primary_name }}</strong> (No. Porsi {{ $merger->primary_no_porsi }}).
                            @endif
                            Anda berhak mengikuti <strong>Pelunasan Tahap II ({{ $stage2Range }})</strong>.
                        </p>
                        @if (! $hasPassportCollected)
                            <div class="p-3 rounded-lg bg-amber-50 border border-amber-300 text-amber-900">
                                <strong>PENTING — SEGERA KUMPULKAN PASPOR:</strong> Paspor Anda belum tercatat terkumpul di Kantor Kementerian Haji dan Umrah Kota Pasuruan. Mohon segera menyerahkan paspor asli{{ $passportDeadlineText ? " paling lambat {$passportDeadlineText}" : '' }} agar proses verifikasi &amp; BioVisa berjalan lancar.
                            </div>
                        @else
                            <p class="text-xs text-[#0f6938] font-medium">
                                Paspor Anda sudah tercatat terkumpul. Silakan memastikan kelayakan Istithaah kesehatan dan menuntaskan pelunasan Bipih sesuai jadwal Tahap II.
                            </p>
                        @endif
                    </div>
                @elseif (isset($merger) && $merger?->status === 'DIUSULKAN')
                    <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-xs sm:text-sm text-blue-900">
                        <p class="font-bold mb-1">Status Usulan Penggabungan / Pendampingan: Sedang Diproses</p>
                        <p>Usulan penggabungan Anda dengan <strong>{{ $merger->primary_name }}</strong> sedang dalam tahap verifikasi. Pantau secara berkala atau hubungi petugas Kemenhaj Kota Pasuruan.</p>
                    </div>
                @endif

                @if ($isCadangan)
                    <div class="p-4 rounded-xl bg-amber-50 border border-[#c9a961]/50 text-xs sm:text-sm text-[#574217] space-y-1.5">
                        <p class="font-bold text-[#7f6113]">Penjelasan Status Jamaah Cadangan</p>
                        <ul class="list-disc list-inside space-y-1 leading-relaxed">
                            <li>Status <strong>"Bersedia Berangkat"</strong> artinya Bapak/Ibu menyatakan siap berangkat tahun ini <strong>apabila masih tersedia sisa kuota</strong> setelah masa pelunasan selesai (diurutkan berdasarkan nomor porsi).</li>
                            <li>Jika kuota sudah penuh dan tahun ini belum dapat berangkat, <strong>porsi Bapak/Ibu tetap aman</strong> untuk keberangkatan tahun berikutnya (dengan pemeriksaan kesehatan ulang dan penyesuaian biaya tahun berikutnya).</li>
                            <li>Sesuai aturan resmi, Jamaah Cadangan <strong>tidak dapat mengajukan</strong> penggabungan keluarga/mahram, pendampingan lansia, pindah/mutasi, maupun manasik reguler, serta <strong>siap ditempatkan di kloter mana pun</strong> sesuai kursi yang tersedia.</li>
                        </ul>
                    </div>
                @endif

                @if ($enrollment->openMitigationCases->isNotEmpty())
                    <div class="p-4 rounded-xl bg-[#fff8e7] border border-[#c9a961]/50">
                        <h4 class="font-semibold text-sm text-[#7f6113] mb-2">Catatan Tindak Lanjut yang Perlu Diperhatikan:</h4>
                        <ul class="list-disc list-inside text-sm text-[#574217] space-y-1">
                            @foreach ($enrollment->openMitigationCases as $case)
                                <li><strong>{{ $case->title }}</strong> — {{ $case->description }}</li>
                            @endforeach
                        </ul>
                    </div>
                @elseif ($enrollment->is_ready_to_fly)
                    <div class="p-4 rounded-xl bg-[#0f6938]/10 border border-[#0f6938]/30 text-sm text-[#0f6938] font-medium">
                        @if ($isCadangan)
                            Alhamdulillah, seluruh persyaratan persiapan Anda (Kesehatan, Pelunasan Biaya Haji, serta Paspor &amp; Visa) sudah lengkap. Sebagai <strong>Jamaah Cadangan</strong>, kepastian keberangkatan tahun ini menunggu ketersediaan sisa kuota sesuai urutan nomor porsi.
                        @else
                            Alhamdulillah, seluruh tahapan persyaratan keberangkatan Anda (Kesehatan, Pelunasan Biaya Haji, serta Paspor &amp; Visa) sudah lengkap.
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </main>
</body>
</html>
