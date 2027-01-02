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

        /* Animasi Kartun Progres Haji */
        @keyframes cartoonBob {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
        }
        @keyframes cartoonWave {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(-16deg); }
            50% { transform: rotate(10deg); }
            75% { transform: rotate(-12deg); }
        }
        @keyframes cartoonHeartbeat {
            0%, 100% { transform: scale(1); }
            14% { transform: scale(1.12); }
            28% { transform: scale(1); }
            42% { transform: scale(1.08); }
            70% { transform: scale(1); }
        }
        @keyframes cartoonCoinBounce {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            45% { transform: translateY(-7px) rotate(-6deg); }
            65% { transform: translateY(-3px) rotate(5deg); }
        }
        @keyframes cartoonStamp {
            0%, 100% { transform: translateY(0px) rotate(-3deg) scale(1); }
            40% { transform: translateY(-5px) rotate(4deg) scale(1.06); }
            60% { transform: translateY(1px) rotate(-2deg) scale(0.97); }
        }
        @keyframes cartoonPlane {
            0%, 100% { transform: translate(0px, 0px) rotate(-3deg); }
            50% { transform: translate(4px, -6px) rotate(2deg); }
        }
        @keyframes cartoonPlaneIdle {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-2.5px); }
        }
        @keyframes cartoonCloud {
            0%, 100% { transform: translateX(0px); }
            50% { transform: translateX(12px); }
        }
        @keyframes cartoonCloudReverse {
            0%, 100% { transform: translateX(0px); }
            50% { transform: translateX(-10px); }
        }
        @keyframes cartoonSparkle {
            0%, 100% { opacity: 0.35; transform: scale(0.8) rotate(0deg); }
            50% { opacity: 1; transform: scale(1.2) rotate(18deg); }
        }
        @keyframes cartoonBadgePop {
            0% { transform: scale(0.5); opacity: 0; }
            70% { transform: scale(1.15); opacity: 1; }
            100% { transform: scale(1); opacity: 1; }
        }
        @keyframes cartoonWiggle {
            0%, 100% { transform: rotate(0deg); }
            20% { transform: rotate(-5deg); }
            40% { transform: rotate(5deg); }
            60% { transform: rotate(-3deg); }
            80% { transform: rotate(3deg); }
        }
        @keyframes cartoonWalker {
            0%, 100% { transform: translateY(0px) rotate(-2deg); }
            50% { transform: translateY(-5px) rotate(3deg); }
        }
        @keyframes cartoonGlow {
            0%, 100% { filter: drop-shadow(0 0 3px rgba(201, 169, 97, 0.45)); }
            50% { filter: drop-shadow(0 0 10px rgba(201, 169, 97, 0.9)); }
        }

        .anim-bob { animation: cartoonBob 2.6s ease-in-out infinite; }
        .anim-wave { transform-origin: 48px 37px; animation: cartoonWave 2.2s ease-in-out infinite; }
        .anim-heartbeat { transform-origin: center; animation: cartoonHeartbeat 1.9s ease-in-out infinite; }
        .anim-coin { transform-origin: center; animation: cartoonCoinBounce 2.4s ease-in-out infinite; }
        .anim-stamp { transform-origin: center; animation: cartoonStamp 2.5s ease-in-out infinite; }
        .anim-plane { transform-origin: center; animation: cartoonPlane 2.6s ease-in-out infinite; }
        .anim-plane-idle { transform-origin: center; animation: cartoonPlaneIdle 3.2s ease-in-out infinite; }
        .anim-cloud { animation: cartoonCloud 7s ease-in-out infinite; }
        .anim-cloud-rev { animation: cartoonCloudReverse 8.5s ease-in-out infinite; }
        .anim-sparkle { transform-origin: center; animation: cartoonSparkle 2s ease-in-out infinite; }
        .anim-sparkle-delay { transform-origin: center; animation: cartoonSparkle 2s ease-in-out 0.8s infinite; }
        .anim-badge-pop { animation: cartoonBadgePop 0.55s cubic-bezier(0.22, 1, 0.36, 1) both; }
        .anim-wiggle { transform-origin: center; animation: cartoonWiggle 2.4s ease-in-out infinite; }
        .anim-walker { animation: cartoonWalker 1.8s ease-in-out infinite; }
        .anim-kaaba-glow { animation: cartoonGlow 2.4s ease-in-out infinite; }

        .cartoon-step-card {
            transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.25s ease;
        }
        .cartoon-step-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 22px -6px rgba(15, 105, 56, 0.16);
        }

        @media (prefers-reduced-motion: reduce) {
            .anim-bob, .anim-wave, .anim-heartbeat, .anim-coin, .anim-stamp,
            .anim-plane, .anim-plane-idle, .anim-cloud, .anim-cloud-rev,
            .anim-sparkle, .anim-sparkle-delay, .anim-badge-pop, .anim-wiggle,
            .anim-walker, .anim-kaaba-glow {
                animation: none !important;
            }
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

                {{-- 5-Stage Animated Cartoon Progress Journey --}}
                @php
                    $isFemale = strtoupper((string) ($pilgrim->gender ?? '')) === 'P';

                    $step1Done = $enrollment->departure_status === 'BERANGKAT';
                    $step2Done = in_array($istithaah, ['MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN'], true);
                    $step2Danger = $istithaah === 'TIDAK_MEMENUHI';
                    $step3Done = $lunas;
                    $step4Done = $verif === 'TERIMA' && $biovisa;
                    $step4Warn = in_array($verif, ['TOLAK', 'DIPERBAIKI'], true);
                    $step5Done = ! empty($enrollment->kloter);

                    $completedSteps = ($step1Done ? 1 : 0)
                        + ($step2Done ? 1 : 0)
                        + ($step3Done ? 1 : 0)
                        + ($step4Done ? 1 : 0)
                        + ($step5Done ? 1 : 0);
                    $journeyPct = (int) round(($completedSteps / 5) * 100);
                    $walkerLeftPct = max(6, min(92, $journeyPct));

                    $journeyMessage = match ($completedSteps) {
                        5 => 'MasyaAllah! Seluruh 5 tahap tuntas — siap terbang menuju Baitullah!',
                        4 => 'Alhamdulillah, 4 tahap sudah beres — tinggal menunggu jadwal kloter!',
                        3 => 'Semangat! Lebih dari separuh perjalanan persiapan sudah tuntas.',
                        2 => 'Langkah yang baik! Mari tuntaskan sisa persyaratan berikutnya.',
                        1 => 'Langkah awal dimulai! Yuk lanjutkan pemeriksaan kesehatan & pelunasan.',
                        default => 'Yuk mulai melengkapi tahapan persiapan keberangkatan haji Anda!',
                    };
                @endphp

                {{-- Banner Jalur Perjalanan Kartun: Kota Pasuruan -> Ka'bah --}}
                <div class="relative overflow-hidden rounded-2xl border border-[#c9a961]/40 bg-gradient-to-b from-[#e8f6ee] via-[#f6fbf6] to-[#fff9eb] p-4 sm:p-5">
                    {{-- Awan Kartun Melayang --}}
                    <svg class="anim-cloud pointer-events-none absolute top-2 left-10 w-16 h-8 opacity-75" viewBox="0 0 80 40" fill="none">
                        <path d="M18 32H62C68 32 72 28 72 23C72 18.5 68.5 15 64 14.5C62.5 8 56.5 4 49.5 4C43.5 4 38.5 7.5 36.5 12.5C35 11.8 33.2 11.5 31.5 11.5C25.5 11.5 20.5 16 20 22C15.5 22.5 12 25.5 12 29.5C12 31 14.5 32 18 32Z" fill="#ffffff"/>
                    </svg>
                    <svg class="anim-cloud-rev pointer-events-none absolute top-3 right-20 w-14 h-7 opacity-70" viewBox="0 0 80 40" fill="none">
                        <path d="M18 32H62C68 32 72 28 72 23C72 18.5 68.5 15 64 14.5C62.5 8 56.5 4 49.5 4C43.5 4 38.5 7.5 36.5 12.5C35 11.8 33.2 11.5 31.5 11.5C25.5 11.5 20.5 16 20 22C15.5 22.5 12 25.5 12 29.5C12 31 14.5 32 18 32Z" fill="#ffffff"/>
                    </svg>

                    <div class="relative z-10 flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#0f6938]">Perjalanan Persiapan Menuju Baitullah</p>
                            <p class="text-xs sm:text-sm font-medium text-[#1a1410]">{{ $journeyMessage }}</p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#0f6938] text-white shadow-sm">
                            {{ $completedSteps }} / 5 Tahap ({{ $journeyPct }}%)
                        </span>
                    </div>

                    {{-- Jalur Kartun dengan Karakter Jamaah & Ka'bah --}}
                    <div class="relative z-10 pt-10 pb-2 px-1">
                        {{-- Karakter Jamaah Haji Kartun yang Bergerak Sesuai Progres --}}
                        <div class="absolute top-0 -translate-x-1/2 transition-all duration-700 ease-out" style="left: {{ $walkerLeftPct }}%;">
                            <div class="anim-walker flex flex-col items-center">
                                <svg class="w-11 h-11 drop-shadow-sm" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                                    @if ($isFemale)
                                        {{-- Jamaah Perempuan Kartun (Hijab Putih & Senyum Ceria) --}}
                                        <path d="M19 30C19 18 25 12 32 12C39 12 45 18 45 30L47 46C47 48 45 50 42 50H22C19 50 17 48 17 46L19 30Z" fill="#ffffff" stroke="#0f6938" stroke-width="2"/>
                                        <circle cx="32" cy="27" r="9.5" fill="#FDE1C3" stroke="#d49b6a" stroke-width="1.4"/>
                                        <circle cx="28.5" cy="26" r="1.4" fill="#1a1410"/>
                                        <circle cx="35.5" cy="26" r="1.4" fill="#1a1410"/>
                                        <circle cx="26.5" cy="29" r="1.5" fill="#f7a8a8" opacity="0.7"/>
                                        <circle cx="37.5" cy="29" r="1.5" fill="#f7a8a8" opacity="0.7"/>
                                        <path d="M29 30.5C30.5 32.5 33.5 32.5 35 30.5" stroke="#9e5a34" stroke-width="1.6" stroke-linecap="round"/>
                                        <path d="M23 48L24 57H30L31 48M33 48L34 57H40L41 48" fill="#0f6938"/>
                                        <rect x="27" y="38" width="10" height="7" rx="2" fill="#c9a961"/>
                                    @else
                                        {{-- Jamaah Laki-laki Kartun (Peci Putih, Ihram & Senyum Ceria) --}}
                                        <rect x="22" y="10" width="20" height="9" rx="4" fill="#ffffff" stroke="#0f6938" stroke-width="2"/>
                                        <circle cx="32" cy="25" r="9.5" fill="#FDE1C3" stroke="#d49b6a" stroke-width="1.4"/>
                                        <circle cx="28.5" cy="24" r="1.4" fill="#1a1410"/>
                                        <circle cx="35.5" cy="24" r="1.4" fill="#1a1410"/>
                                        <circle cx="26.5" cy="27" r="1.5" fill="#f7a8a8" opacity="0.7"/>
                                        <circle cx="37.5" cy="27" r="1.5" fill="#f7a8a8" opacity="0.7"/>
                                        <path d="M29 28.5C30.5 30.5 33.5 30.5 35 28.5" stroke="#9e5a34" stroke-width="1.6" stroke-linecap="round"/>
                                        <path d="M21 37C21 34 25 33 32 33C39 33 43 34 43 37L45 50H19L21 37Z" fill="#ffffff" stroke="#0f6938" stroke-width="2"/>
                                        <path d="M23 35L41 47" stroke="#c9a961" stroke-width="3" stroke-linecap="round"/>
                                        <rect x="24" y="50" width="6" height="7" rx="2" fill="#0f6938"/>
                                        <rect x="34" y="50" width="6" height="7" rx="2" fill="#0f6938"/>
                                    @endif
                                </svg>
                            </div>
                        </div>

                        {{-- Ikon Ka'bah Kartun di Ujung Kanan --}}
                        <div class="absolute right-0 top-1 flex flex-col items-center">
                            <svg class="w-10 h-10 {{ $completedSteps >= 4 ? 'anim-kaaba-glow' : '' }}" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                                {{-- Bintang Kilau --}}
                                <path class="anim-sparkle" d="M12 10L13.5 14L17.5 15.5L13.5 17L12 21L10.5 17L6.5 15.5L10.5 14L12 10Z" fill="#c9a961"/>
                                <path class="anim-sparkle-delay" d="M53 8L54 11L57 12L54 13L53 16L52 13L49 12L52 11L53 8Z" fill="#c9a961"/>
                                {{-- Bangunan Ka'bah Kartun --}}
                                <rect x="15" y="18" width="34" height="36" rx="4" fill="#231f1d" stroke="#1a1410" stroke-width="2"/>
                                {{-- Kiswah Emas --}}
                                <rect x="15" y="25" width="34" height="5.5" fill="#d9b24c"/>
                                <path d="M19 27.8H26M30 27.8H35M39 27.8H45" stroke="#855f0b" stroke-width="1.5" stroke-linecap="round"/>
                                {{-- Pintu Ka'bah --}}
                                <rect x="36" y="36" width="7" height="12" rx="1.5" fill="#d9b24c"/>
                                {{-- Alas --}}
                                <rect x="11" y="52" width="42" height="5" rx="2.5" fill="#e5d5a7"/>
                            </svg>
                        </div>

                        {{-- Bar Jalan Progres --}}
                        <div class="w-full h-3.5 rounded-full bg-white/90 border border-[#c9a961]/40 overflow-hidden shadow-inner mt-2">
                            <div class="h-full rounded-full bg-gradient-to-r from-[#c9a961] via-[#34a853] to-[#0f6938] transition-all duration-700" style="width: {{ max(8, $journeyPct) }}%;"></div>
                        </div>

                        <div class="flex items-center justify-between text-[10.5px] font-semibold text-stone-500 mt-1.5">
                            <span class="flex items-center gap-1 text-[#0f6938]">
                                <span class="w-2 h-2 rounded-full bg-[#0f6938]"></span>
                                Kota Pasuruan
                            </span>
                            <span class="text-[#8f6c17]">Baitullah (Makkah)</span>
                        </div>
                    </div>
                </div>

                {{-- 5 Kartu Tahapan Kartun Animasi --}}
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-center">
                    {{-- 1. Kesediaan --}}
                    <div class="cartoon-step-card relative p-3.5 rounded-2xl border flex flex-col items-center justify-between {{ $step1Done ? ($isCadangan ? 'bg-gradient-to-b from-amber-50 to-white border-amber-300' : 'bg-gradient-to-b from-[#edf9f2] to-white border-[#0f6938]/35') : 'bg-gradient-to-b from-stone-50 to-white border-stone-200' }}">
                        @if ($step1Done)
                            <span class="anim-badge-pop absolute top-2 right-2 w-5 h-5 rounded-full {{ $isCadangan ? 'bg-amber-500' : 'bg-[#0f6938]' }} text-white flex items-center justify-center text-[10px] font-bold shadow-sm">✓</span>
                        @else
                            <span class="absolute top-2 right-2 w-5 h-5 rounded-full bg-stone-200 text-stone-600 flex items-center justify-center text-[10px] font-bold">1</span>
                        @endif

                        {{-- Kartun Jamaah Melambai & Koper --}}
                        <div class="my-1">
                            <svg class="w-16 h-16 {{ $step1Done ? 'anim-bob' : '' }}" viewBox="0 0 72 72" fill="none" aria-hidden="true">
                                <circle cx="36" cy="36" r="30" fill="{{ $step1Done ? ($isCadangan ? '#fef3c7' : '#d8f3e3') : '#f3f4f6' }}"/>
                                {{-- Koper Haji Mini --}}
                                <rect x="12" y="39" width="14" height="17" rx="3" fill="#c9a961" stroke="#8f6c17" stroke-width="1.6"/>
                                <path d="M16 39V35.5C16 34.7 16.7 34 17.5 34H20.5C21.3 34 22 34.7 22 35.5V39" stroke="#8f6c17" stroke-width="1.6"/>
                                <line x1="15" y1="45" x2="23" y2="45" stroke="#fff8e7" stroke-width="1.5" stroke-linecap="round"/>
                                {{-- Karakter Jamaah --}}
                                @if ($isFemale)
                                    <path d="M27.5 29C27.5 18.5 32 13 38 13C44 13 48.5 18.5 48.5 29L50 54H26L27.5 29Z" fill="#ffffff" stroke="#0f6938" stroke-width="1.8"/>
                                    <circle cx="38" cy="26.5" r="7.5" fill="#FDE1C3" stroke="#d49b6a" stroke-width="1.4"/>
                                    <circle cx="35.3" cy="25.5" r="1.2" fill="#1a1410"/>
                                    <circle cx="40.7" cy="25.5" r="1.2" fill="#1a1410"/>
                                    <path d="M35.5 29C36.8 30.7 39.2 30.7 40.5 29" stroke="#9e5a34" stroke-width="1.5" stroke-linecap="round"/>
                                    <rect x="33" y="38" width="10" height="6" rx="2" fill="#c9a961"/>
                                @else
                                    <rect x="30" y="13" width="16" height="7" rx="3.5" fill="#ffffff" stroke="#0f6938" stroke-width="1.7"/>
                                    <circle cx="38" cy="26" r="8" fill="#FDE1C3" stroke="#d49b6a" stroke-width="1.4"/>
                                    <circle cx="35.3" cy="25" r="1.2" fill="#1a1410"/>
                                    <circle cx="40.7" cy="25" r="1.2" fill="#1a1410"/>
                                    <path d="M35.5 28.5C36.8 30.2 39.2 30.2 40.5 28.5" stroke="#9e5a34" stroke-width="1.5" stroke-linecap="round"/>
                                    {{-- Badan --}}
                                    <path d="M29 37C29 34.5 32.5 33.5 38 33.5C43.5 33.5 47 34.5 47 37L48.5 55H27.5L29 37Z" fill="#ffffff" stroke="#0f6938" stroke-width="1.8"/>
                                    <path d="M31 35L45 48" stroke="#c9a961" stroke-width="2.5" stroke-linecap="round"/>
                                @endif
                                {{-- Lengan Melambai --}}
                                <g class="{{ $step1Done ? 'anim-wave' : '' }}">
                                    <path d="M47 39L56 30" stroke="#FDE1C3" stroke-width="4.5" stroke-linecap="round"/>
                                    <circle cx="57" cy="29" r="3" fill="#FDE1C3" stroke="#d49b6a" stroke-width="1"/>
                                </g>
                            </svg>
                        </div>

                        <div>
                            <div class="text-[11px] font-medium text-stone-500">1. Kesediaan</div>
                            <div class="font-bold text-xs sm:text-sm mt-0.5 leading-snug {{ $isCadangan && $step1Done ? 'text-amber-900' : ($step1Done ? 'text-[#0f6938]' : 'text-stone-800') }}">
                                {{ $departureLabel }}
                            </div>
                            @if ($isCadangan && $step1Done)
                                <div class="text-[10px] text-amber-700 mt-0.5">Menunggu sisa kuota</div>
                            @endif
                        </div>
                    </div>

                    {{-- 2. Kesehatan --}}
                    <div class="cartoon-step-card relative p-3.5 rounded-2xl border flex flex-col items-center justify-between {{ $step2Done ? 'bg-gradient-to-b from-[#edf9f2] to-white border-[#0f6938]/35' : ($step2Danger ? 'bg-gradient-to-b from-red-50 to-white border-red-300' : 'bg-gradient-to-b from-stone-50 to-white border-stone-200') }}">
                        @if ($step2Done)
                            <span class="anim-badge-pop absolute top-2 right-2 w-5 h-5 rounded-full bg-[#0f6938] text-white flex items-center justify-center text-[10px] font-bold shadow-sm">✓</span>
                        @elseif ($step2Danger)
                            <span class="absolute top-2 right-2 w-5 h-5 rounded-full bg-red-500 text-white flex items-center justify-center text-[10px] font-bold">!</span>
                        @else
                            <span class="absolute top-2 right-2 w-5 h-5 rounded-full bg-stone-200 text-stone-600 flex items-center justify-center text-[10px] font-bold">2</span>
                        @endif

                        {{-- Kartun Hati Tersenyum & Stetoskop --}}
                        <div class="my-1">
                            <svg class="w-16 h-16 {{ $step2Done ? 'anim-heartbeat' : ($step2Danger ? 'anim-wiggle' : 'anim-bob') }}" viewBox="0 0 72 72" fill="none" aria-hidden="true">
                                <circle cx="36" cy="36" r="30" fill="{{ $step2Done ? '#d8f3e3' : ($step2Danger ? '#fee2e2' : '#f3f4f6') }}"/>
                                {{-- Ikon Hati Kartun Lucu --}}
                                <path d="M36 55C36 55 17 44 17 29.5C17 22.8 22.2 18 28.2 18C31.9 18 34.8 20 36 22.5C37.2 20 40.1 18 43.8 18C49.8 18 55 22.8 55 29.5C55 44 36 55 36 55Z" fill="{{ $step2Done ? '#22a05b' : ($step2Danger ? '#ef4444' : '#9ca3af') }}" stroke="{{ $step2Done ? '#0f6938' : ($step2Danger ? '#b91c1c' : '#6b7280') }}" stroke-width="2"/>
                                {{-- Wajah Lucu di Hati --}}
                                <circle cx="30" cy="32" r="2" fill="#ffffff"/>
                                <circle cx="42" cy="32" r="2" fill="#ffffff"/>
                                @if ($step2Danger)
                                    <path d="M31 41C33 38.5 39 38.5 41 41" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round"/>
                                @else
                                    <path d="M31 38C33 41 39 41 41 38" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round"/>
                                @endif
                                {{-- Tanda Plus Medis / Kilau --}}
                                <rect x="48" y="13" width="12" height="12" rx="6" fill="#ffffff" stroke="{{ $step2Done ? '#0f6938' : '#9ca3af' }}" stroke-width="1.5"/>
                                <path d="M54 16V22M51 19H57" stroke="{{ $step2Done ? '#0f6938' : '#6b7280' }}" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </div>

                        <div>
                            <div class="text-[11px] font-medium text-stone-500">2. Kesehatan</div>
                            <div class="font-bold text-xs mt-0.5 leading-snug {{ $step2Done ? 'text-[#0f6938]' : ($step2Danger ? 'text-red-700' : 'text-stone-800') }}">
                                {{ $istithaahLabel }}
                            </div>
                        </div>
                    </div>

                    {{-- 3. Biaya Haji --}}
                    <div class="cartoon-step-card relative p-3.5 rounded-2xl border flex flex-col items-center justify-between {{ $step3Done ? 'bg-gradient-to-b from-[#edf9f2] to-white border-[#0f6938]/35' : 'bg-gradient-to-b from-[#fff9eb] to-white border-[#c9a961]/55' }}">
                        @if ($step3Done)
                            <span class="anim-badge-pop absolute top-2 right-2 w-5 h-5 rounded-full bg-[#0f6938] text-white flex items-center justify-center text-[10px] font-bold shadow-sm">✓</span>
                        @else
                            <span class="absolute top-2 right-2 w-5 h-5 rounded-full bg-[#c9a961]/30 text-[#8f6c17] flex items-center justify-center text-[10px] font-bold">3</span>
                        @endif

                        {{-- Kartun Koin Emas & Buku Tabungan Haji --}}
                        <div class="my-1">
                            <svg class="w-16 h-16" viewBox="0 0 72 72" fill="none" aria-hidden="true">
                                <circle cx="36" cy="36" r="30" fill="{{ $step3Done ? '#d8f3e3' : '#fef3c7' }}"/>
                                {{-- Buku Tabungan / Dompet Haji --}}
                                <rect x="16" y="34" width="38" height="22" rx="5" fill="{{ $step3Done ? '#0f6938' : '#b8941e' }}" stroke="#1a1410" stroke-width="1.6"/>
                                <rect x="38" y="41" width="18" height="8" rx="3" fill="#fff8e7" stroke="#1a1410" stroke-width="1.4"/>
                                <circle cx="43" cy="45" r="2" fill="{{ $step3Done ? '#0f6938' : '#b8941e' }}"/>
                                {{-- Koin Emas Memantul --}}
                                <g class="anim-coin">
                                    <circle cx="35" cy="25" r="10.5" fill="#f6c945" stroke="#9e7c16" stroke-width="1.8"/>
                                    <circle cx="35" cy="25" r="7.2" stroke="#fff3c4" stroke-width="1.2" stroke-dasharray="2 2"/>
                                    <text x="35" y="29" text-anchor="middle" font-size="10" font-weight="bold" fill="#7f5a0a">Rp</text>
                                </g>
                                @if ($step3Done)
                                    <path class="anim-sparkle" d="M55 15L56.2 18.5L59.5 19.5L56.2 20.5L55 24L53.8 20.5L50.5 19.5L53.8 18.5L55 15Z" fill="#d9a621"/>
                                @endif
                            </svg>
                        </div>

                        <div>
                            <div class="text-[11px] font-medium text-stone-500">3. Biaya Haji</div>
                            <div class="font-bold text-xs sm:text-sm mt-0.5 leading-snug {{ $step3Done ? 'text-[#0f6938]' : 'text-[#8f6c17]' }}">
                                {{ $step3Done ? 'Sudah Lunas' : 'Belum Lunas' }}
                            </div>
                        </div>
                    </div>

                    {{-- 4. Paspor & Visa --}}
                    <div class="cartoon-step-card relative p-3.5 rounded-2xl border flex flex-col items-center justify-between {{ $step4Done ? 'bg-gradient-to-b from-[#edf9f2] to-white border-[#0f6938]/35' : ($step4Warn ? 'bg-gradient-to-b from-red-50 to-white border-red-300' : 'bg-gradient-to-b from-stone-50 to-white border-stone-200') }}">
                        @if ($step4Done)
                            <span class="anim-badge-pop absolute top-2 right-2 w-5 h-5 rounded-full bg-[#0f6938] text-white flex items-center justify-center text-[10px] font-bold shadow-sm">✓</span>
                        @elseif ($step4Warn)
                            <span class="absolute top-2 right-2 w-5 h-5 rounded-full bg-red-500 text-white flex items-center justify-center text-[10px] font-bold">!</span>
                        @else
                            <span class="absolute top-2 right-2 w-5 h-5 rounded-full bg-stone-200 text-stone-600 flex items-center justify-center text-[10px] font-bold">4</span>
                        @endif

                        {{-- Kartun Buku Paspor Hijau & Stempel Visa --}}
                        <div class="my-1">
                            <svg class="w-16 h-16 {{ $step4Done ? 'anim-stamp' : ($step4Warn ? 'anim-wiggle' : 'anim-bob') }}" viewBox="0 0 72 72" fill="none" aria-hidden="true">
                                <circle cx="36" cy="36" r="30" fill="{{ $step4Done ? '#d8f3e3' : ($step4Warn ? '#fee2e2' : '#f3f4f6') }}"/>
                                {{-- Buku Paspor --}}
                                <rect x="19" y="15" width="30" height="42" rx="4" fill="{{ $step4Done ? '#0f6938' : ($step4Warn ? '#dc2626' : '#576b60') }}" stroke="#1a1410" stroke-width="1.7"/>
                                <rect x="23" y="15" width="3" height="42" fill="#0b4d29" opacity="0.35"/>
                                {{-- Lambang Globe Emas Lucu --}}
                                <circle cx="35.5" cy="31" r="7.5" stroke="#f6d365" stroke-width="1.6"/>
                                <ellipse cx="35.5" cy="31" rx="3.5" ry="7.5" stroke="#f6d365" stroke-width="1.2"/>
                                <line x1="28" y1="31" x2="43" y2="31" stroke="#f6d365" stroke-width="1.2"/>
                                {{-- Garis Teks Paspor --}}
                                <line x1="29" y1="45" x2="42" y2="45" stroke="#f6d365" stroke-width="2" stroke-linecap="round"/>
                                {{-- Stempel Visa OK --}}
                                <g transform="rotate(-12 49 44)">
                                    <rect x="38" y="38" width="21" height="12" rx="3" fill="#ffffff" stroke="{{ $step4Done ? '#0f6938' : ($step4Warn ? '#dc2626' : '#9ca3af') }}" stroke-width="1.8"/>
                                    <text x="48.5" y="46.5" text-anchor="middle" font-size="7.5" font-weight="bold" fill="{{ $step4Done ? '#0f6938' : ($step4Warn ? '#dc2626' : '#6b7280') }}">VISA</text>
                                </g>
                            </svg>
                        </div>

                        <div>
                            <div class="text-[11px] font-medium text-stone-500">4. Paspor &amp; Visa</div>
                            <div class="font-bold text-xs mt-0.5 leading-snug {{ $step4Done ? 'text-[#0f6938]' : ($step4Warn ? 'text-red-700' : 'text-stone-800') }}">
                                {{ $pasporVisaLabel }}
                            </div>
                        </div>
                    </div>

                    {{-- 5. Kloter --}}
                    <div class="cartoon-step-card relative col-span-2 sm:col-span-1 p-3.5 rounded-2xl border flex flex-col items-center justify-between {{ $step5Done ? 'bg-gradient-to-b from-[#edf9f2] to-white border-[#0f6938]/35' : 'bg-gradient-to-b from-stone-50 to-white border-stone-200' }}">
                        @if ($step5Done)
                            <span class="anim-badge-pop absolute top-2 right-2 w-5 h-5 rounded-full bg-[#0f6938] text-white flex items-center justify-center text-[10px] font-bold shadow-sm">✓</span>
                        @else
                            <span class="absolute top-2 right-2 w-5 h-5 rounded-full bg-stone-200 text-stone-600 flex items-center justify-center text-[10px] font-bold">5</span>
                        @endif

                        {{-- Kartun Pesawat Haji Melayang --}}
                        <div class="my-1">
                            <svg class="w-16 h-16" viewBox="0 0 72 72" fill="none" aria-hidden="true">
                                <circle cx="36" cy="36" r="30" fill="{{ $step5Done ? '#d8f3e3' : '#f3f4f6' }}"/>
                                {{-- Awan Kecil --}}
                                <path d="M14 50H32C34 50 35.5 48.7 35.5 47C35.5 45.3 34 44 32 44C31.5 41.8 29.5 40.5 27 40.5C24.8 40.5 23 41.8 22.3 43.5C19.5 43.5 17 45.3 17 47.8C15 48 14 49 14 50Z" fill="#ffffff"/>
                                {{-- Pesawat Kartun --}}
                                <g class="{{ $step5Done ? 'anim-plane' : 'anim-plane-idle' }}">
                                    {{-- Ekor --}}
                                    <path d="M18 35L13 24L22 28L25 34Z" fill="{{ $step5Done ? '#c9a961' : '#9ca3af' }}" stroke="#1a1410" stroke-width="1.5" stroke-linejoin="round"/>
                                    {{-- Sayap Belakang --}}
                                    <path d="M34 31L42 20L48 22L43 32Z" fill="{{ $step5Done ? '#0f6938' : '#6b7280' }}" stroke="#1a1410" stroke-width="1.5" stroke-linejoin="round"/>
                                    {{-- Badan Pesawat --}}
                                    <path d="M17 37C17 34 22 31 32 30L52 29C57 29 60 31.5 60 34C60 36.8 56.5 39 51 39.5L26 41C20 41.3 17 39.5 17 37Z" fill="#ffffff" stroke="#1a1410" stroke-width="1.6"/>
                                    {{-- Strip Hijau-Emas Badan --}}
                                    <path d="M21 36.5L56 34.5" stroke="{{ $step5Done ? '#0f6938' : '#9ca3af' }}" stroke-width="2.5" stroke-linecap="round"/>
                                    {{-- Jendela Kokpit & Penumpang --}}
                                    <path d="M51 31.3H55.5C56.5 31.3 57.5 32.3 57.5 33.2H51V31.3Z" fill="#7dd3fc"/>
                                    <circle cx="33" cy="34" r="1.4" fill="#7dd3fc"/>
                                    <circle cx="38" cy="33.8" r="1.4" fill="#7dd3fc"/>
                                    <circle cx="43" cy="33.5" r="1.4" fill="#7dd3fc"/>
                                    {{-- Sayap Depan --}}
                                    <path d="M32 37L27 49L34 48L41 37Z" fill="{{ $step5Done ? '#0f6938' : '#6b7280' }}" stroke="#1a1410" stroke-width="1.5" stroke-linejoin="round"/>
                                </g>
                            </svg>
                        </div>

                        <div>
                            <div class="text-[11px] font-medium text-stone-500">5. Kloter</div>
                            <div class="font-bold text-xs sm:text-sm mt-0.5 leading-snug {{ $step5Done ? 'text-[#0f6938]' : 'text-stone-800' }}">
                                {{ $enrollment->kloter ?? 'Menunggu' }}
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    $damPaid = $enrollment->payment?->dam_status === 'SUDAH';
                    $damType = $enrollment->payment?->dam_type;
                    $damCategory = $damPaid ? \App\Models\PilgrimPayment::classifyDamType($damType) : null;
                    $damPaidAtText = $enrollment->payment?->dam_paid_at
                        ? \App\Models\HajjSeason::formatDateLong($enrollment->payment->dam_paid_at)
                        : null;
                    $damConfirmCode = $enrollment->payment?->dam_confirm_code;
                    $damTitleLabel = match ($damCategory) {
                        \App\Models\PilgrimPayment::DAM_CATEGORY_PUASA => 'Puasa (Pengganti DAM)',
                        \App\Models\PilgrimPayment::DAM_CATEGORY_HAJI_IFRAD => 'Haji Ifrad',
                        default => 'Sudah Bayar',
                    };
                    $damBadgeText = match ($damCategory) {
                        \App\Models\PilgrimPayment::DAM_CATEGORY_PUASA => '✓ DAM PUASA',
                        \App\Models\PilgrimPayment::DAM_CATEGORY_HAJI_IFRAD => '✓ HAJI IFRAD',
                        default => '✓ DAM LUNAS',
                    };
                    $damDetailPrefix = match ($damCategory) {
                        \App\Models\PilgrimPayment::DAM_CATEGORY_PUASA => 'Tercatat memilih Puasa (3 hari di Tanah Suci & 7 hari di Tanah Air)',
                        \App\Models\PilgrimPayment::DAM_CATEGORY_HAJI_IFRAD => "Tercatat memilih Haji Ifrad (tidak wajib DAM Tamattu')",
                        default => $damType ?: 'Tercatat di SISKOHAT',
                    };
                    $damDateLabel = in_array($damCategory, [\App\Models\PilgrimPayment::DAM_CATEGORY_PUASA, \App\Models\PilgrimPayment::DAM_CATEGORY_HAJI_IFRAD], true)
                        ? 'Tgl. Konfirmasi'
                        : 'Tgl. Setor';
                @endphp

                <div class="cartoon-step-card p-3.5 rounded-2xl border flex flex-wrap items-center justify-between gap-3 text-xs sm:text-sm {{ $damPaid ? 'bg-gradient-to-r from-[#edf9f2] via-white to-[#fff9eb] border-[#0f6938]/30 text-[#14532d]' : 'bg-stone-50 border-stone-200 text-stone-700' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-11 h-11 shrink-0 {{ $damPaid ? 'anim-bob' : '' }}" viewBox="0 0 56 56" fill="none" aria-hidden="true">
                            <circle cx="28" cy="28" r="24" fill="{{ $damPaid ? '#d8f3e3' : '#e7e5e4' }}"/>
                            <path d="M28 11L42 17V27C42 35.5 36 42.2 28 45C20 42.2 14 35.5 14 27V17L28 11Z" fill="{{ $damPaid ? '#0f6938' : '#78716c' }}" stroke="#1a1410" stroke-width="1.5" stroke-linejoin="round"/>
                            @if ($damPaid)
                                <path d="M22 28L26.2 32.2L34.5 23.5" stroke="#f6d365" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                <path class="anim-sparkle" d="M45 9L46 12L49 13L46 14L45 17L44 14L41 13L44 12L45 9Z" fill="#d9a621"/>
                            @else
                                <circle cx="28" cy="27" r="4.5" stroke="#fafaf9" stroke-width="2"/>
                                <path d="M28 24.5V27L30 28.5" stroke="#fafaf9" stroke-width="1.8" stroke-linecap="round"/>
                            @endif
                        </svg>
                        <div class="space-y-0.5">
                            <div class="font-bold">
                                {{ in_array($damCategory, [\App\Models\PilgrimPayment::DAM_CATEGORY_PUASA, \App\Models\PilgrimPayment::DAM_CATEGORY_HAJI_IFRAD], true) ? 'Pilihan DAM:' : 'Pembayaran DAM:' }}
                                @if ($damPaid)
                                    <span class="text-[#0f6938]">{{ $damTitleLabel }}</span>
                                @else
                                    <span class="text-stone-600">Belum Tercatat</span>
                                @endif
                            </div>
                            @if ($damPaid)
                                <div class="text-xs text-[#14532d]/90">
                                    {{ $damDetailPrefix }}{{ $damPaidAtText ? " • {$damDateLabel}: {$damPaidAtText}" : '' }}{{ $damConfirmCode ? " • Kode: {$damConfirmCode}" : '' }}
                                </div>
                            @else
                                <div class="text-xs text-stone-500">
                                    Data setoran / konfirmasi pilihan DAM (Luar Negeri, Dalam Negeri, Puasa, atau Haji Ifrad) akan muncul otomatis setelah sinkronisasi SISKOHAT.
                                </div>
                            @endif
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold {{ $damPaid ? 'bg-[#0f6938] text-white shadow-sm' : 'bg-stone-200 text-stone-600' }}">
                        {{ $damPaid ? $damBadgeText : 'BELUM DAM' }}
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
