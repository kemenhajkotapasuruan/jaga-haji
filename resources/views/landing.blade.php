<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JAGA HAJI — Jaringan Pemantauan &amp; Mitigasi Jamaah Haji Kota Pasuruan</title>
    <meta name="description" content="JAGA HAJI (Jaringan Pemantauan &amp; Mitigasi Jamaah Haji) — Dashboard publik kesiapan &amp; mitigasi jamaah haji Kantor Kementerian Haji dan Umrah Kota Pasuruan.">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Poppins"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        serif: ['"Amiri"', 'Georgia', 'serif'],
                    },
                    colors: {
                        kemenhaj: {
                            gold: '#c9a961',
                            goldDark: '#b8941e',
                            goldDeep: '#9e7c16',
                            bronze: '#b8925a',
                            dark: '#1a1410',
                            ivory: '#fff8e7',
                            cream: '#faf7ee',
                            green: '#0f6938',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        :root {
            --primary-color: #c9a961;
            --secondary-color: #b8941e;
            --accent-bronze: #b8925a;
            --text-color: #1a1410;
            --bg-ivory: #fff8e7;
        }
        .hero-kemenhaj {
            background-color: #3d2e17;
            background-image:
                radial-gradient(circle at 50% 28%, rgba(201, 169, 97, 0.22), transparent 55%),
                linear-gradient(90deg, #382914 0%, #503b1c 45%, #6f532b 82%, #7c5f33 100%);
        }
        .geo-grid {
            background-image: radial-gradient(rgba(201, 169, 97, 0.14) 1px, transparent 1px);
            background-size: 24px 24px;
        }
        .btn-gold {
            background: linear-gradient(135deg, #c9a961 0%, #b8941e 100%);
            box-shadow: 0 4px 14px rgba(201, 169, 97, 0.35);
        }
        .btn-gold:hover {
            background: linear-gradient(135deg, #b8941e 0%, #9e7c16 100%);
            box-shadow: 0 6px 20px rgba(201, 169, 97, 0.48);
        }
        .thead-gold {
            background: linear-gradient(135deg, #c9a961 0%, #b8925a 100%);
        }
        .card-haji {
            background-color: #ffffff;
            border: 1px solid rgba(201, 169, 97, 0.26);
            box-shadow: 0 2px 12px rgba(26, 20, 16, 0.04);
        }
        /* Tampilan Layar Menu HP per Segmen (< 1024px) — Desktop (>= 1024px) tetap tampil penuh */
        @keyframes mobileScreenIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @media (max-width: 1023px) {
            body.has-mobile-screens {
                padding-bottom: calc(4.75rem + env(safe-area-inset-bottom, 0px));
            }
            body.has-mobile-screens [data-mobile-screen] {
                display: none !important;
            }
            body.has-mobile-screens [data-mobile-screen].mobile-screen-active {
                display: block !important;
                animation: mobileScreenIn 180ms ease-out;
            }
            body.has-mobile-screens #rekap.mobile-screen-active {
                display: grid !important;
            }
            body.has-mobile-screens:not([data-active-screen="kpi"]) [data-mobile-hero="kpi"] {
                display: none !important;
            }
            .mobile-bottom-nav {
                padding-bottom: env(safe-area-inset-bottom, 0px);
                box-shadow: 0 -6px 24px rgba(26, 20, 16, 0.09);
            }
            .mobile-tab-btn.is-active {
                color: #9e7c16;
            }
            .mobile-tab-btn.is-active .mobile-tab-pill {
                background: linear-gradient(135deg, rgba(201, 169, 97, 0.24), rgba(250, 242, 216, 0.85));
                border-color: rgba(184, 148, 30, 0.45);
                color: #7f6113;
            }
        }
    </style>
</head>
<body data-active-screen="kpi" class="has-mobile-screens font-sans antialiased bg-kemenhaj-cream text-kemenhaj-dark selection:bg-[#c9a961]/30 selection:text-kemenhaj-dark">

    {{-- Top Navbar --}}
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-[#c9a961]/30 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-3">
                <img src="{{ asset('images/logo-kemenhaj.png') }}"
                     alt="Logo Kementerian Haji dan Umrah"
                     class="w-10 h-10 rounded-full object-contain shadow-sm ring-1 ring-[#c9a961]/50">
                <div class="leading-tight">
                    <div class="flex items-center gap-2">
                        <span class="font-serif font-bold text-kemenhaj-dark tracking-wide text-xl">JAGA HAJI</span>
                        <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider bg-[#c9a961]/15 text-kemenhaj-goldDeep border border-[#c9a961]/40">Kota Pasuruan</span>
                    </div>
                    <p class="text-[11px] text-stone-500 font-medium">Jaringan Pemantauan &amp; Mitigasi Jamaah Haji</p>
                </div>
            </a>

            <nav class="hidden lg:flex items-center gap-6 text-sm font-medium text-stone-600">
                <a href="#kpi" class="hover:text-kemenhaj-goldDeep transition">Statistik</a>
                <a href="#grafik" class="hover:text-kemenhaj-goldDeep transition">Grafik Analitik</a>
                <a href="#rekap" class="hover:text-kemenhaj-goldDeep transition">Rekap Wilayah &amp; KBIHU</a>
                <a href="{{ route('public.cek-status') }}" class="hover:text-kemenhaj-goldDeep transition">Cek Status</a>
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ url('/admin') }}"
                       class="btn-gold inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold text-white transition">
                        Masuk Dashboard
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                    </a>
                @else
                    <a href="{{ url('/admin/login') }}"
                       class="btn-gold inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold text-white transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                        Login Petugas
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Executive Hero Header (Official Centered Emblem & Kemenhaj Kota Pasuruan Banner) --}}
    <section data-mobile-hero="kpi" class="hero-kemenhaj relative overflow-hidden text-white border-b-4 border-kemenhaj-gold">
        <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-12 sm:pt-10 sm:pb-16 text-center">
            <div class="flex flex-col items-center">
                <img src="{{ asset('images/logo-kemenhaj.png') }}"
                     alt="Logo Kementerian Haji dan Umrah Republik Indonesia"
                     class="w-20 h-20 sm:w-32 sm:h-32 object-contain drop-shadow-[0_8px_18px_rgba(0,0,0,0.45)] mb-3 sm:mb-5">

                <h1 class="font-sans text-xl sm:text-4xl lg:text-[2.65rem] font-extrabold tracking-wide uppercase leading-tight text-white drop-shadow-sm">
                    KEMENTERIAN HAJI DAN UMRAH<br>
                    KOTA PASURUAN
                </h1>

                <p class="mt-2 sm:mt-3 text-xs sm:text-base font-medium text-[#f3e1b0]">
                    JAGA HAJI &mdash; Dashboard Publik Kesiapan &amp; Jaringan Pemantauan Mitigasi Jamaah Haji
                </p>
            </div>
        </div>
    </section>

    {{-- Public Global Filter Bar --}}
    <section data-mobile-hero="kpi" class="relative -mt-6 sm:-mt-8 z-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <form method="GET" action="{{ route('landing') }}" class="card-haji rounded-2xl p-3.5 sm:p-5">
            @if ($selectedQuotaGroup !== 'all')
                <input type="hidden" name="quota_group" value="{{ $selectedQuotaGroup }}">
            @endif
            {{-- Mobile Filter Toggle Button --}}
            <button type="button" id="mobileFilterToggle"
                    class="lg:hidden w-full flex items-center justify-between text-xs font-semibold text-kemenhaj-goldDeep py-0.5">
                <span class="inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z"/></svg>
                    Filter Musim, Kecamatan &amp; KBIHU
                    @if ($selectedDistrictId || $selectedKbihuId)
                        <span class="px-1.5 py-0.5 rounded-full bg-[#0f6938] text-white text-[10px]">Aktif</span>
                    @endif
                </span>
                <span id="mobileFilterChevron" class="text-stone-500 text-[11px]">{{ ($selectedDistrictId || $selectedKbihuId) ? 'Tutup ↑' : 'Buka ↓' }}</span>
            </button>
            <div id="mobileFilterBody" class="{{ ($selectedDistrictId || $selectedKbihuId) ? 'grid' : 'hidden lg:grid' }} mt-3 lg:mt-0 grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                <div>
                    <label for="filter_season" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1">Musim Haji</label>
                    <select id="filter_season" name="season_id" onchange="this.form.submit()"
                            class="w-full rounded-xl border border-[#c9a961]/40 bg-[#fff8e7]/60 px-3 py-2 text-sm font-medium text-kemenhaj-dark focus:outline-none focus:ring-2 focus:ring-kemenhaj-gold">
                        @foreach ($seasons as $s)
                            <option value="{{ $s->id }}" @selected($season && $season->id === $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_district" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1">Kecamatan</label>
                    <select id="filter_district" name="district_id" onchange="this.form.submit()"
                            class="w-full rounded-xl border border-[#c9a961]/40 bg-[#fff8e7]/60 px-3 py-2 text-sm font-medium text-kemenhaj-dark focus:outline-none focus:ring-2 focus:ring-kemenhaj-gold">
                        <option value="">Semua Kecamatan ({{ $stats['districts'] }})</option>
                        @foreach ($districts as $d)
                            <option value="{{ $d->id }}" @selected($selectedDistrictId === $d->id)>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_kbihu" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-500 mb-1">KBIHU</label>
                    <select id="filter_kbihu" name="kbihu_id" onchange="this.form.submit()"
                            class="w-full rounded-xl border border-[#c9a961]/40 bg-[#fff8e7]/60 px-3 py-2 text-sm font-medium text-kemenhaj-dark focus:outline-none focus:ring-2 focus:ring-kemenhaj-gold">
                        <option value="">Semua KBIHU ({{ $stats['kbihus'] }})</option>
                        @foreach ($kbihus as $k)
                            <option value="{{ $k->id }}" @selected($selectedKbihuId === $k->id)>{{ $k->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="btn-gold flex-1 text-white font-semibold text-sm py-2 px-4 rounded-xl transition">
                        Terapkan Filter
                    </button>
                    @if ($selectedDistrictId || $selectedKbihuId || $selectedQuotaGroup !== 'all')
                        <a href="{{ route('landing', $season ? ['season_id' => $season->id] : []) }}"
                           class="px-3.5 py-2 rounded-xl border border-[#c9a961]/50 text-stone-700 hover:bg-[#fff8e7] text-sm font-medium transition">
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </section>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

        {{-- 5 Jadwal Operasional Resmi Sesuai SE Musim Keberangkatan --}}
        <section id="jadwal" data-mobile-screen="jadwal">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-3">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-kemenhaj-goldDeep">
                        Jadwal Operasional Resmi • {{ $season?->name ?? 'Musim Haji Aktif' }}
                    </span>
                    <h2 class="font-serif text-xl sm:text-2xl font-bold text-kemenhaj-dark">Batas Waktu Pelunasan, Paspor, Penggabungan &amp; Mutasi</h2>
                    @if ($season?->regulation_ref)
                        <p class="text-xs text-stone-600 mt-1">
                            Dasar: <span class="font-semibold text-kemenhaj-dark">{{ $season->regulation_ref }}</span>
                            @if ($season->default_bpih_amount)
                                • Bipih Embarkasi Surabaya: <span class="font-semibold text-kemenhaj-goldDeep">Rp{{ number_format((float) $season->default_bpih_amount, 0, ',', '.') }}</span>
                            @endif
                        </p>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2 text-xs font-semibold">
                    <span class="px-2.5 py-1 rounded-full bg-[#fff8e7] text-kemenhaj-goldDeep border border-[#c9a961]/40">Tahap I: {{ number_format($stats['tahap1']) }}</span>
                    <span class="px-2.5 py-1 rounded-full bg-[#1a1410] text-[#c9a961]">Tahap II: {{ number_format($stats['tahap2']) }}</span>
                    <span class="px-2.5 py-1 rounded-full bg-stone-100 text-stone-700 border border-stone-200">Mutasi Keluar/Masuk: {{ $stats['mutasi_keluar'] }} / {{ $stats['mutasi_masuk'] }}</span>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                @foreach ($deadlines as $dl)
                    <div class="card-haji rounded-2xl p-4 flex flex-col justify-between {{ $dl['urgent'] ? 'ring-1 ring-[#b8941e]/60 bg-[#fff8e7]/60' : '' }}">
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-xs font-bold text-kemenhaj-goldDeep leading-snug">{{ $dl['date_fmt'] }}</span>
                            <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-bold {{ $dl['urgent'] ? 'bg-red-100 text-red-700' : 'bg-[#c9a961]/20 text-kemenhaj-goldDeep' }}">
                                {{ $dl['badge'] }}
                            </span>
                        </div>
                        <div class="mt-2">
                            <h3 class="text-sm font-bold text-kemenhaj-dark leading-snug">{{ $dl['title'] }}</h3>
                            <p class="text-[11px] text-stone-500 mt-0.5 leading-relaxed">{{ $dl['subtitle'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Ringkasan Bahasa Sederhana + Tab Kategori + 6 KPI Alur Tahapan Kesiapan --}}
        @php
            $tabParams = array_filter([
                'season_id' => $season?->id,
                'district_id' => $selectedDistrictId,
                'kbihu_id' => $selectedKbihuId,
            ]);
            $tabItems = [
                'all' => ['label' => 'Semua Kuota', 'count' => $quotaTabs['all'] ?? $stats['total_jamaah']],
                'urut_porsi_lansia' => ['label' => 'Urut Porsi & P.Lansia', 'count' => $quotaTabs['urut_porsi_lansia'] ?? 0],
                'cadangan' => ['label' => 'Cadangan', 'count' => $quotaTabs['cadangan'] ?? 0],
                'penggabungan' => ['label' => 'Penggabungan / Pendampingan', 'count' => $quotaTabs['penggabungan'] ?? 0],
            ];
            $activeTabLabel = $tabItems[$selectedQuotaGroup]['label'] ?? 'Semua Kuota';
            $formatSplit = function (array $item): string {
                $parts = [
                    'Urut Porsi/Lansia: ' . number_format($item['reg'] ?? 0),
                    'Cadangan: ' . number_format($item['cad'] ?? 0),
                ];
                if (($item['gab'] ?? 0) > 0) {
                    $parts[] = 'Gabung: ' . number_format($item['gab']);
                }
                return implode(' • ', $parts);
            };
        @endphp
        <section id="kpi" data-mobile-screen="kpi" class="mobile-screen-active space-y-4">
            {{-- Tab Switcher Cepat Kategori Kuota --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-kemenhaj-goldDeep">Tampilkan Data Agregat Berdasarkan Kategori</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($tabItems as $key => $item)
                        @php
                            $isActiveTab = $selectedQuotaGroup === $key;
                            $urlParams = $key === 'all' ? $tabParams : array_merge($tabParams, ['quota_group' => $key]);
                        @endphp
                        <a href="{{ route('landing', $urlParams) }}#kpi"
                           class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ $isActiveTab ? 'btn-gold text-white shadow-sm' : 'bg-white text-stone-700 border border-[#c9a961]/35 hover:bg-[#fff8e7] hover:text-kemenhaj-goldDeep' }}">
                            <span>{{ $item['label'] }}</span>
                            <span data-tab-count="{{ $key }}"
                                  class="px-1.5 py-0.5 rounded-full text-[11px] font-bold {{ $isActiveTab ? 'bg-white/20 text-white' : 'bg-[#fff8e7] text-kemenhaj-goldDeep border border-[#c9a961]/30' }}">
                                {{ number_format($item['count']) }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Narasi Otomatis Ramah Publik --}}
            <div class="card-haji rounded-2xl p-5 border-l-4 border-l-kemenhaj-gold bg-gradient-to-r from-[#fffcf2] via-white to-[#f6fbf8]">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#fff8e7] text-kemenhaj-goldDeep border border-[#c9a961]/40">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#0f6938] animate-pulse"></span>
                                Ringkasan Kesiapan &mdash; {{ $activeTabLabel }}
                            </span>
                            @if (($stats['allocated_quota'] ?? 0) > 0)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#0f6938]/10 text-[#0f6938] border border-[#0f6938]/25">
                                    Alokasi Kuota Kota Pasuruan: {{ number_format($stats['allocated_quota']) }} Jamaah
                                </span>
                            @endif
                            <span class="text-xs text-stone-500">Data agregat real-time Kota Pasuruan</span>
                        </div>
                        <p class="text-sm sm:text-[15px] text-stone-700 leading-relaxed">
                            @if ($selectedQuotaGroup === 'all')
                                @if (($stats['allocated_quota'] ?? 0) > 0 && ! $selectedDistrictId && ! $selectedKbihuId)
                                    Dari <strong class="text-[#0f6938]">alokasi kuota {{ number_format($stats['allocated_quota']) }} jamaah</strong> (daftar berhak lunas aktif: <strong class="text-kemenhaj-dark" data-stat="total_jamaah">{{ number_format($stats['total_jamaah']) }}</strong>), sebanyak
                                @else
                                    Dari <strong class="text-kemenhaj-dark" data-stat="total_jamaah">{{ number_format($stats['total_jamaah']) }}</strong> jamaah dalam daftar estimasi musim ini, sebanyak
                                @endif
                            @else
                                Khusus kategori <strong class="text-kemenhaj-goldDeep">{{ $activeTabLabel }}</strong>: dari <strong class="text-kemenhaj-dark" data-stat="total_jamaah">{{ number_format($stats['total_jamaah']) }}</strong> jamaah terdata, sebanyak
                            @endif
                            <strong class="text-kemenhaj-dark" data-stat="berangkat">{{ number_format($stats['berangkat']) }} jamaah</strong> telah menyatakan rencana berangkat
                            <span class="text-stone-500">(<span data-stat="tunda">{{ number_format($stats['tunda']) }}</span> tunda, <span data-stat="belum_konfirmasi">{{ number_format($stats['belum_konfirmasi']) }}</span> menunggu konfirmasi)</span>.
                            Hingga saat ini, <strong class="text-[#0f6938]" data-stat="istithaah">{{ number_format($stats['istithaah']) }}</strong> dinyatakan sehat (Istithaah),
                            <strong class="text-kemenhaj-goldDeep" data-stat="lunas">{{ number_format($stats['lunas']) }}</strong> telah lunas biaya haji
                            @if (($stats['is_city_wide_all'] ?? false) && ($stats['allocated_quota'] ?? 0) > 0)
                                <span class="text-stone-600">(<strong class="text-[#0f6938]"><span data-stat="pct_kuota_lunas">{{ $stats['pct_kuota_lunas'] }}</span>%</strong> dari kuota {{ number_format($stats['allocated_quota']) }}, sisa <strong data-stat="sisa_kuota">{{ number_format($stats['sisa_kuota']) }}</strong> kuota)</span>,
                            @else
                                ,
                            @endif
                            <strong class="text-[#0f6938]" data-stat="visa_terima">{{ number_format($stats['visa_terima']) }}</strong> lolos Paspor &amp; BioVisa, sehingga
                            <strong class="text-[#0f6938] underline decoration-[#0f6938]/30 underline-offset-2"><span data-stat="ready_to_fly">{{ number_format($stats['ready_to_fly']) }}</span> jamaah (<span data-stat="pct_ready">{{ $stats['pct_ready'] }}</span>%) telah 100% Siap Terbang</strong>.
                        </p>
                        @if (($stats['is_city_wide_all'] ?? false) && ($stats['allocated_quota'] ?? 0) > 0)
                            <div class="pt-2">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-1">
                                    <span class="font-semibold text-kemenhaj-dark">Serapan Alokasi Kuota Kota Pasuruan ({{ number_format($stats['allocated_quota']) }} Jamaah)</span>
                                    <span class="font-bold text-[#0f6938]">
                                        <span data-stat="lunas">{{ number_format($stats['lunas']) }}</span> / {{ number_format($stats['allocated_quota']) }} (<span data-stat="pct_kuota_lunas">{{ $stats['pct_kuota_lunas'] }}</span>%) &bull; Sisa Kuota: <span data-stat="sisa_kuota">{{ number_format($stats['sisa_kuota']) }}</span>
                                    </span>
                                </div>
                                <div class="w-full h-2.5 rounded-full bg-stone-200/80 overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-[#c9a961] via-[#22a05b] to-[#0f6938] transition-all duration-500" data-bar="pct_kuota_lunas" style="width: {{ min(100, $stats['pct_kuota_lunas']) }}%"></div>
                                </div>
                            </div>
                        @endif
                        <p class="text-xs text-stone-500 pt-0.5">
                            Ingin melihat progres persyaratan Anda secara pribadi? Buka menu
                            <a href="{{ route('public.cek-status') }}" class="font-semibold text-kemenhaj-goldDeep hover:underline">Cek Status</a>
                            di bagian atas menggunakan 10 digit Nomor Porsi.
                        </p>
                    </div>
                </div>

                {{-- Kamus Istilah & Panduan Membaca Data (Buka-Tutup) --}}
                <details class="mt-3 pt-3 border-t border-[#c9a961]/25 group">
                    <summary class="cursor-pointer list-none flex items-center justify-between text-xs font-semibold text-kemenhaj-goldDeep hover:text-kemenhaj-dark select-none">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
                            Panduan Cara Membaca Data &amp; Arti Istilah Haji
                        </span>
                        <span class="text-[11px] font-medium text-stone-500 group-open:hidden">Klik untuk lihat penjelasan &darr;</span>
                        <span class="text-[11px] font-medium text-stone-500 hidden group-open:inline">Tutup penjelasan &uarr;</span>
                    </summary>
                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs text-stone-600">
                        <div class="rounded-xl bg-[#faf7ee]/80 border border-[#c9a961]/20 p-3">
                            <p class="font-bold text-kemenhaj-dark mb-0.5">1. Daftar Estimasi vs Rencana Berangkat</p>
                            <p><strong>Daftar Estimasi</strong> adalah seluruh jamaah Kota Pasuruan yang berhak berangkat musim ini (urut porsi, lansia, cadangan, penggabungan). <strong>Rencana Berangkat</strong> adalah jamaah yang sudah mengonfirmasi siap berangkat tahun ini.</p>
                        </div>
                        <div class="rounded-xl bg-[#faf7ee]/80 border border-[#c9a961]/20 p-3">
                            <p class="font-bold text-kemenhaj-dark mb-0.5">2. Istithaah Kesehatan</p>
                            <p>Status kelayakan kesehatan jamaah berdasarkan pemeriksaan medis resmi Dinas Kesehatan (Siskohatkes) sebagai syarat wajib sebelum melunasi biaya haji.</p>
                        </div>
                        <div class="rounded-xl bg-[#faf7ee]/80 border border-[#c9a961]/20 p-3">
                            <p class="font-bold text-kemenhaj-dark mb-0.5">3. Pelunasan BPIH (Tahap I &amp; II)</p>
                            <p>Pembayaran sisa Biaya Perjalanan Ibadah Haji di bank. <strong>Tahap I</strong> untuk jamaah urut porsi &amp; lansia; <strong>Tahap II</strong> untuk cadangan, penggabungan mahram, &amp; pendamping lansia.</p>
                        </div>
                        <div class="rounded-xl bg-[#faf7ee]/80 border border-[#c9a961]/20 p-3">
                            <p class="font-bold text-kemenhaj-dark mb-0.5">4. Paspor &amp; BioVisa</p>
                            <p>Penyerahan paspor fisik ke Kemenhaj Kota Pasuruan, verifikasi kelengkapan dokumen (TERIMA), serta perekaman biometrik wajah &amp; sidik jari untuk penerbitan visa Arab Saudi.</p>
                        </div>
                        <div class="rounded-xl bg-[#faf7ee]/80 border border-[#c9a961]/20 p-3">
                            <p class="font-bold text-kemenhaj-dark mb-0.5">5. 100% Siap Terbang (Lengkap)</p>
                            <p>Jamaah yang telah menyelesaikan <strong>seluruh 4 syarat sekaligus</strong>: konfirmasi berangkat, lolos Istithaah, lunas BPIH, serta paspor &amp; BioVisa diterima.</p>
                        </div>
                        <div class="rounded-xl bg-[#faf7ee]/80 border border-[#c9a961]/20 p-3">
                            <p class="font-bold text-kemenhaj-dark mb-0.5">6. Mutasi &amp; Pendampingan Petugas</p>
                            <p><strong>Mutasi Keluar (-)</strong> artinya jamaah pindah keberangkatan ke luar kota; <strong>Mutasi Masuk (+)</strong> pindah masuk ke Kota Pasuruan. <strong>Dalam Pendampingan</strong> adalah jumlah jamaah yang masih dibantu petugas melengkapi syaratnya.</p>
                        </div>
                    </div>
                </details>
            </div>

            {{-- 6 Kartu KPI Berurutan (Tahap 1 -> Hasil Akhir) --}}
            <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3 sm:gap-4">
                {{-- Tahap 1: Rencana Berangkat --}}
                <div class="card-haji rounded-2xl p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-[#fff8e7] text-kemenhaj-goldDeep border border-[#c9a961]/35">Tahap 1</span>
                            <span class="text-stone-400 hover:text-kemenhaj-goldDeep cursor-help" title="Jamaah dari daftar estimasi Kota Pasuruan yang telah menyatakan siap berangkat musim ini">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
                            </span>
                        </div>
                        <h3 class="text-xs font-semibold text-stone-600 mt-2">Rencana Berangkat</h3>
                        <p class="text-3xl font-bold text-kemenhaj-dark mt-1" data-stat="berangkat">{{ number_format($stats['berangkat']) }}</p>
                    </div>
                    <div class="mt-3 space-y-1.5">
                        <div class="w-full h-1.5 rounded-full bg-stone-100 overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-[#c9a961] to-[#9e7c16] transition-all duration-500" data-bar="pct_berangkat" style="width: {{ min(100, $stats['pct_berangkat']) }}%"></div>
                        </div>
                        <p class="text-[11px] text-kemenhaj-goldDeep font-medium leading-snug" data-stat-sub="berangkat">
                            {{ $stats['pct_berangkat'] }}% dari {{ number_format($stats['total_jamaah']) }} estimasi &bull; Mutasi: -{{ $stats['mutasi_keluar'] }} / +{{ $stats['mutasi_masuk'] }}
                        </p>
                        @if ($selectedQuotaGroup === 'all')
                            <p class="pt-1.5 border-t border-stone-100 text-[10.5px] text-stone-500 leading-snug" data-split="berangkat">
                                {{ $formatSplit($stats['split']['berangkat']) }}
                            </p>
                        @endif
                    </div>
                </div>

                {{-- Tahap 2: Sehat (Istithaah) --}}
                <div class="card-haji rounded-2xl p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-[#0f6938]/10 text-[#0f6938]">Tahap 2</span>
                            <span class="text-stone-400 hover:text-[#0f6938] cursor-help" title="Jamaah yang dinyatakan sehat & layak terbang oleh Dinas Kesehatan (Siskohatkes)">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
                            </span>
                        </div>
                        <h3 class="text-xs font-semibold text-stone-600 mt-2">Sehat (Istithaah)</h3>
                        <p class="text-3xl font-bold text-kemenhaj-dark mt-1" data-stat="istithaah">{{ number_format($stats['istithaah']) }}</p>
                    </div>
                    <div class="mt-3 space-y-1.5">
                        <div class="w-full h-1.5 rounded-full bg-stone-100 overflow-hidden">
                            <div class="h-full rounded-full bg-[#0f6938] transition-all duration-500" data-bar="pct_istithaah" style="width: {{ min(100, $stats['pct_istithaah']) }}%"></div>
                        </div>
                        <p class="text-[11px] text-[#0f6938] font-medium leading-snug" data-stat-sub="istithaah">
                            {{ $stats['pct_istithaah'] }}% dari rencana berangkat (lolos Dinkes)
                            @if (($stats['istithaah_mut_out'] ?? 0) > 0)
                                &bull; Incl. mutasi keluar: {{ number_format($stats['istithaah_all']) }}
                            @endif
                        </p>
                        @if ($selectedQuotaGroup === 'all')
                            <p class="pt-1.5 border-t border-stone-100 text-[10.5px] text-stone-500 leading-snug" data-split="istithaah">
                                {{ $formatSplit($stats['split']['istithaah']) }}
                            </p>
                        @endif
                    </div>
                </div>

                {{-- Tahap 3: Lunas Biaya Haji (BPIH) --}}
                <div class="card-haji rounded-2xl p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-[#fff8e7] text-kemenhaj-goldDeep border border-[#c9a961]/35">Tahap 3</span>
                            <span class="text-stone-400 hover:text-kemenhaj-goldDeep cursor-help" title="Jamaah yang telah menyelesaikan pelunasan Biaya Perjalanan Ibadah Haji (BPIH) di bank">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
                            </span>
                        </div>
                        <h3 class="text-xs font-semibold text-stone-600 mt-2">Lunas Biaya Haji (BPIH)</h3>
                        <p class="text-3xl font-bold text-kemenhaj-dark mt-1">
                            <span data-stat="lunas">{{ number_format($stats['lunas']) }}</span>
                            @if (($stats['is_city_wide_all'] ?? false) && ($stats['allocated_quota'] ?? 0) > 0)
                                <span class="text-sm font-semibold text-stone-400">/ {{ number_format($stats['allocated_quota']) }}</span>
                            @endif
                        </p>
                    </div>
                    <div class="mt-3 space-y-1.5">
                        @php
                            $lunasBarKey = (($stats['is_city_wide_all'] ?? false) && ($stats['allocated_quota'] ?? 0) > 0) ? 'pct_kuota_lunas' : 'pct_lunas';
                            $lunasBarVal = (($stats['is_city_wide_all'] ?? false) && ($stats['allocated_quota'] ?? 0) > 0) ? $stats['pct_kuota_lunas'] : $stats['pct_lunas'];
                        @endphp
                        <div class="w-full h-1.5 rounded-full bg-stone-100 overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-[#c9a961] to-[#b8941e] transition-all duration-500" data-bar="{{ $lunasBarKey }}" style="width: {{ min(100, $lunasBarVal) }}%"></div>
                        </div>
                        <p class="text-[11px] text-kemenhaj-goldDeep font-medium leading-snug" data-stat-sub="lunas">
                            @if (($stats['is_city_wide_all'] ?? false) && ($stats['allocated_quota'] ?? 0) > 0)
                                {{ $stats['pct_kuota_lunas'] }}% serapan kuota &bull; Sisa kuota: {{ number_format($stats['sisa_kuota']) }}
                            @else
                                {{ $stats['pct_lunas'] }}% sudah melunasi di bank penerima
                            @endif
                            @if (($stats['lunas_mut_out'] ?? 0) > 0)
                                &bull; Mutasi keluar: +{{ number_format($stats['lunas_mut_out']) }}
                            @endif
                            @if (($stats['lunas_tunda_batal'] ?? 0) > 0)
                                &bull; Tunda: {{ number_format($stats['lunas_tunda_batal']) }}
                            @endif
                        </p>
                        @if ($selectedQuotaGroup === 'all')
                            <p class="pt-1.5 border-t border-stone-100 text-[10.5px] text-stone-500 leading-snug" data-split="lunas">
                                {{ $formatSplit($stats['split']['lunas']) }}
                            </p>
                        @endif
                    </div>
                </div>

                {{-- Tahap 4A: Paspor Terkumpul --}}
                <div class="card-haji rounded-2xl p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-[#fff8e7] text-kemenhaj-goldDeep border border-[#c9a961]/35">Tahap 4A</span>
                            <span class="text-stone-400 hover:text-kemenhaj-goldDeep cursor-help" title="Jumlah paspor fisik jamaah yang sudah dikumpulkan ke Kemenhaj Kota Pasuruan">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
                            </span>
                        </div>
                        <h3 class="text-xs font-semibold text-stone-600 mt-2">Paspor Terkumpul</h3>
                        <p class="text-3xl font-bold text-kemenhaj-dark mt-1" data-stat="paspor_terkumpul">{{ number_format($stats['paspor_terkumpul']) }}</p>
                    </div>
                    <div class="mt-3 space-y-1.5">
                        <div class="w-full h-1.5 rounded-full bg-stone-100 overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-[#c9a961] to-[#9e7c16] transition-all duration-500" data-bar="pct_paspor" style="width: {{ min(100, $stats['pct_paspor']) }}%"></div>
                        </div>
                        <p class="text-[11px] text-kemenhaj-goldDeep font-medium leading-snug" data-stat-sub="paspor">
                            {{ $stats['pct_paspor'] }}% aktif berangkat &bull; Belum: {{ number_format($stats['paspor_belum']) }}
                        </p>
                        @if ($selectedQuotaGroup === 'all')
                            <p class="pt-1.5 border-t border-stone-100 text-[10.5px] text-stone-500 leading-snug" data-split="paspor">
                                {{ $formatSplit($stats['split']['paspor']) }}
                            </p>
                        @endif
                    </div>
                </div>

                {{-- Tahap 4B: Lolos Paspor & BioVisa --}}
                <div class="card-haji rounded-2xl p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-[#0f6938]/10 text-[#0f6938]">Tahap 4B</span>
                            <span class="text-stone-400 hover:text-[#0f6938] cursor-help" title="Paspor sudah lolos verifikasi (TERIMA) dan selesai rekam biometrik BioVisa">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
                            </span>
                        </div>
                        <h3 class="text-xs font-semibold text-stone-600 mt-2">Lolos Paspor &amp; BioVisa</h3>
                        <p class="text-3xl font-bold text-kemenhaj-dark mt-1" data-stat="visa_terima">{{ number_format($stats['visa_terima']) }}</p>
                    </div>
                    <div class="mt-3 space-y-1.5">
                        <div class="w-full h-1.5 rounded-full bg-stone-100 overflow-hidden">
                            <div class="h-full rounded-full bg-[#0f6938] transition-all duration-500" data-bar="pct_visa" style="width: {{ min(100, $stats['pct_visa']) }}%"></div>
                        </div>
                        <p class="text-[11px] text-[#0f6938] font-medium leading-snug" data-stat-sub="visa">
                            {{ $stats['pct_visa'] }}% lolos verifikasi &amp; rekam biometrik
                        </p>
                        @if ($selectedQuotaGroup === 'all')
                            <p class="pt-1.5 border-t border-stone-100 text-[10.5px] text-stone-500 leading-snug" data-split="visa">
                                {{ $formatSplit($stats['split']['visa']) }}
                            </p>
                        @endif
                    </div>
                </div>

                {{-- Hasil Akhir: 100% Siap Terbang --}}
                <div class="rounded-2xl p-5 flex flex-col justify-between border border-[#0f6938]/35 bg-gradient-to-br from-[#f2fbf5] via-white to-[#eef8f1] shadow-sm">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-[#0f6938] text-white">Hasil Akhir</span>
                            <span class="text-[#0f6938]/70 hover:text-[#0f6938] cursor-help" title="Jamaah yang telah menuntaskan seluruh syarat: Berangkat + Sehat + Lunas + Lolos Paspor & BioVisa">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </span>
                        </div>
                        <h3 class="text-xs font-bold text-[#0f6938] mt-2">100% Siap Terbang</h3>
                        <p class="text-3xl font-bold text-[#0f6938] mt-1" data-stat="ready_to_fly">{{ number_format($stats['ready_to_fly']) }}</p>
                    </div>
                    <div class="mt-3 space-y-1.5">
                        <div class="w-full h-1.5 rounded-full bg-[#0f6938]/15 overflow-hidden">
                            <div class="h-full rounded-full bg-[#0f6938] transition-all duration-500" data-bar="pct_ready" style="width: {{ min(100, $stats['pct_ready']) }}%"></div>
                        </div>
                        <p class="text-[11px] text-[#0f6938] font-semibold leading-snug" data-stat-sub="ready">
                            {{ $stats['pct_ready'] }}% tuntas seluruh syarat haji
                        </p>
                        @if ($selectedQuotaGroup === 'all')
                            <p class="pt-1.5 border-t border-[#0f6938]/15 text-[10.5px] text-stone-600 leading-snug" data-split="ready">
                                {{ $formatSplit($stats['split']['ready']) }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Progres Pembayaran DAM Strip --}}
            <div class="card-haji rounded-2xl px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-[#0f6938]/20">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-[#0f6938]/10 text-[#0f6938] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#0f6938]">Pembayaran DAM (SISKOHAT)</span>
                            <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-[#0f6938]/10 text-[#0f6938]">
                                <span data-stat="dam_sudah">{{ number_format($stats['dam_sudah']) }}</span> Jamaah
                            </span>
                        </div>
                        <p class="text-xs text-stone-600 mt-0.5" data-stat-sub="dam">
                            {{ $stats['pct_dam'] }}% dari jamaah Lunas BIPIH &bull; Luar Negeri: {{ number_format($stats['dam_luar_negeri']) }} &bull; Dalam Negeri (BAZNAS/LAZ): {{ number_format($stats['dam_dalam_negeri']) }} &bull; Puasa: {{ number_format($stats['dam_puasa'] ?? 0) }} &bull; Haji Ifrad: {{ number_format($stats['dam_haji_ifrad'] ?? 0) }}
                        </p>
                    </div>
                </div>
                <div class="w-full sm:w-64 shrink-0">
                    <div class="flex justify-between text-[11px] font-semibold text-[#0f6938] mb-1">
                        <span>Capaian Setor DAM</span>
                        <span><span data-stat="pct_dam">{{ $stats['pct_dam'] }}</span>%</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-stone-200 overflow-hidden">
                        <div class="h-full rounded-full bg-gradient-to-r from-[#b8941e] to-[#0f6938] transition-all duration-500" data-bar="pct_dam" style="width: {{ min(100, $stats['pct_dam']) }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Demographic & Quota Aggregate Strip --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div class="card-haji rounded-xl px-4 py-3 flex items-center justify-between" title="Jumlah jamaah yang saat ini dibantu petugas Kemenhaj & KBIHU untuk menuntaskan sisa syarat keberangkatan">
                    <span class="text-xs text-stone-500">Dalam Pendampingan</span>
                    <span class="text-sm font-bold text-amber-700"><span data-stat="jamaah_pendampingan">{{ number_format($stats['jamaah_pendampingan']) }}</span> org</span>
                </div>
                <div class="card-haji rounded-xl px-4 py-3 flex items-center justify-between" title="Jamaah Urut Porsi, Prioritas Lansia, dan Lunas Tunda">
                    <span class="text-xs text-stone-500">Kuota Reguler</span>
                    <span class="text-sm font-bold text-kemenhaj-dark" data-stat="reguler">{{ number_format($stats['reguler']) }}</span>
                </div>
                <div class="card-haji rounded-xl px-4 py-3 flex items-center justify-between" title="Jamaah Cadangan yang disiapkan mengisi sisa kuota">
                    <span class="text-xs text-stone-500">Kuota Cadangan</span>
                    <span class="text-sm font-bold text-kemenhaj-goldDeep" data-stat="cadangan">{{ number_format($stats['cadangan']) }}</span>
                </div>
                <div class="card-haji rounded-xl px-4 py-3 flex items-center justify-between" title="Perbandingan jumlah jamaah Laki-laki dan Perempuan">
                    <span class="text-xs text-stone-500">Laki-laki / Perempuan</span>
                    <span class="text-sm font-bold text-kemenhaj-dark">{{ $stats['male'] }} / {{ $stats['female'] }}</span>
                </div>
                <div class="card-haji rounded-xl px-4 py-3 flex items-center justify-between" title="Jamaah berusia 65 tahun ke atas yang mendapat perhatian layanan khusus">
                    <span class="text-xs text-stone-500">Jamaah Lansia (&ge;65 th)</span>
                    <span class="text-sm font-bold text-kemenhaj-bronze">{{ number_format($stats['lansia']) }}</span>
                </div>
                <div class="card-haji rounded-xl px-4 py-3 flex items-center justify-between" title="Jumlah Kelompok Terbang (Kloter) yang telah disusun">
                    <span class="text-xs text-stone-500">Kloter Terbentuk</span>
                    <span class="text-sm font-bold text-kemenhaj-goldDark">{{ number_format($stats['kloters']) }}</span>
                </div>
            </div>
        </section>

        {{-- 6 Interactive Dashboard Charts --}}
        <section id="grafik" data-mobile-screen="grafik" class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-kemenhaj-goldDeep">Visualisasi Analitik</span>
                    <h2 class="font-serif text-2xl sm:text-3xl font-bold text-kemenhaj-dark">Grafik Kesiapan &amp; Sebaran Jamaah</h2>
                </div>
                <p class="text-xs text-stone-500">Seluruh grafik menampilkan angka agregat real-time dari basis data JAGA HAJI.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="card-haji rounded-2xl p-5 sm:p-6">
                    <h3 class="text-sm font-bold text-kemenhaj-dark">Pipeline Kesiapan Keberangkatan (5 Tahap)</h3>
                    <p class="text-xs text-stone-500 mb-3">Perbandingan jumlah jamaah pada tiap tahapan kesiapan operasional.</p>
                    <div id="publicFunnelChart" class="min-h-[300px]"></div>
                </div>

                <div class="card-haji rounded-2xl p-5 sm:p-6">
                    <h3 class="text-sm font-bold text-kemenhaj-dark">Progres Pelunasan &amp; Status per KBIHU</h3>
                    <p class="text-xs text-stone-500 mb-3">Distribusi status lunas, belum lunas, serta tunda/batal di setiap KBIHU.</p>
                    <div id="publicKbihuChart" class="min-h-[300px]"></div>
                </div>

                <div class="card-haji rounded-2xl p-5 sm:p-6 lg:col-span-2">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                        <div>
                            <h3 class="text-sm font-bold text-kemenhaj-dark">Progres Pengumpulan Paspor per KBIHU</h3>
                            <p class="text-xs text-stone-500">
                                Aktif Berangkat terkumpul: <strong>{{ number_format($stats['paspor_berangkat']) }} / {{ number_format($stats['berangkat']) }}</strong> ({{ $stats['pct_paspor'] }}%) &bull; Belum Kumpul: <strong>{{ number_format($stats['paspor_belum']) }}</strong>
                            </p>
                        </div>
                        <div class="w-full sm:w-56">
                            <div class="flex justify-between text-[11px] font-semibold text-kemenhaj-goldDeep mb-1">
                                <span>Capaian Paspor</span>
                                <span>{{ $stats['pct_paspor'] }}%</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-stone-200 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#b8941e] to-[#0f6938]" style="width: {{ min(100, $stats['pct_paspor']) }}%"></div>
                            </div>
                        </div>
                    </div>
                    <div id="publicPassportChart" class="min-h-[300px]"></div>
                </div>

                <div class="card-haji rounded-2xl p-5 sm:p-6">
                    <h3 class="text-sm font-bold text-kemenhaj-dark">Sebaran Jamaah per Kecamatan (Kota Pasuruan)</h3>
                    <p class="text-xs text-stone-500 mb-3">Komposisi keberangkatan dan penundaan pada 4 kecamatan wilayah kerja.</p>
                    <div id="publicDistrictChart" class="min-h-[290px]"></div>
                </div>

                <div class="card-haji rounded-2xl p-5 sm:p-6">
                    <h3 class="text-sm font-bold text-kemenhaj-dark">Radar Kasus Mitigasi Aktif per Kategori</h3>
                    <p class="text-xs text-stone-500 mb-3">Rekap tingkat prioritas mitigasi aktif tanpa menampilkan identitas jamaah.</p>
                    <div id="publicMitigationChart" class="min-h-[290px]"></div>
                </div>

                <div class="card-haji rounded-2xl p-5 sm:p-6">
                    <h3 class="text-sm font-bold text-kemenhaj-dark">Distribusi Alasan Tunda / Batal</h3>
                    <p class="text-xs text-stone-500 mb-3">Proporsi kategori penyebab penundaan atau pembatalan keberangkatan.</p>
                    <div id="publicDelayChart" class="min-h-[290px]"></div>
                </div>

                <div class="card-haji rounded-2xl p-5 sm:p-6">
                    <h3 class="text-sm font-bold text-kemenhaj-dark">Tren Pelunasan BPIH &amp; Verifikasi Paspor</h3>
                    <p class="text-xs text-stone-500 mb-3">Perkembangan harian penyelesaian pelunasan BPIH dan verifikasi dokumen.</p>
                    <div id="publicTrendChart" class="min-h-[290px]"></div>
                </div>
            </div>
        </section>

        {{-- Aggregate Tables: Kecamatan & KBIHU (haji.go.id gold gradient table header) --}}
        <section id="rekap" data-mobile-screen="rekap" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="card-haji rounded-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-[#c9a961]/25 bg-[#fff8e7]/60">
                    <h3 class="font-serif text-lg font-bold text-kemenhaj-dark">Rekapitulasi Wilayah per Kecamatan</h3>
                    <p class="text-xs text-stone-500">Ringkasan angka kesiapan di {{ $stats['districts'] }} Kecamatan Kota Pasuruan</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs sm:text-sm text-left">
                        <thead class="thead-gold text-[11px] uppercase text-white">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Kecamatan</th>
                                <th class="py-3 px-3 text-right font-semibold">Total</th>
                                <th class="py-3 px-3 text-right font-semibold">Berangkat</th>
                                <th class="py-3 px-3 text-right font-semibold">Istithaah</th>
                                <th class="py-3 px-3 text-right font-semibold">Lunas</th>
                                <th class="py-3 px-4 text-right font-semibold">Mitigasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#c9a961]/15">
                            @foreach ($districtSummary as $row)
                                <tr class="hover:bg-[#c9a961]/10 transition">
                                    <td class="py-2.5 px-4 font-semibold text-kemenhaj-dark">{{ $row['name'] }}</td>
                                    <td class="py-2.5 px-3 text-right font-medium">{{ $row['total'] }}</td>
                                    <td class="py-2.5 px-3 text-right text-[#0f6938] font-semibold">{{ $row['berangkat'] }}</td>
                                    <td class="py-2.5 px-3 text-right text-stone-700">{{ $row['istithaah'] }}</td>
                                    <td class="py-2.5 px-3 text-right text-kemenhaj-goldDeep font-semibold">{{ $row['lunas'] }}</td>
                                    <td class="py-2.5 px-4 text-right">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold {{ $row['mitigasi'] > 0 ? 'bg-red-100 text-red-700' : 'bg-[#0f6938]/10 text-[#0f6938]' }}">
                                            {{ $row['mitigasi'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-haji rounded-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-[#c9a961]/25 bg-[#fff8e7]/60">
                    <h3 class="font-serif text-lg font-bold text-kemenhaj-dark">Rekapitulasi Progres per KBIHU</h3>
                    <p class="text-xs text-stone-500">Capaian pelunasan agregat {{ $stats['kbihus'] }} KBIHU mitra</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs sm:text-sm text-left">
                        <thead class="thead-gold text-[11px] uppercase text-white">
                            <tr>
                                <th class="py-3 px-4 font-semibold">KBIHU</th>
                                <th class="py-3 px-3 text-right font-semibold">Total</th>
                                <th class="py-3 px-3 text-right font-semibold">Berangkat</th>
                                <th class="py-3 px-3 text-right font-semibold">Lunas</th>
                                <th class="py-3 px-4 text-right font-semibold">% Lunas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#c9a961]/15">
                            @foreach ($kbihuSummary as $row)
                                <tr class="hover:bg-[#c9a961]/10 transition">
                                    <td class="py-2.5 px-4 font-semibold text-kemenhaj-dark">{{ $row['name'] }}</td>
                                    <td class="py-2.5 px-3 text-right font-medium">{{ $row['total'] }}</td>
                                    <td class="py-2.5 px-3 text-right text-[#0f6938] font-semibold">{{ $row['berangkat'] }}</td>
                                    <td class="py-2.5 px-3 text-right">{{ $row['lunas'] }}</td>
                                    <td class="py-2.5 px-4 text-right">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold {{ $row['pct_lunas'] >= 80 ? 'bg-[#0f6938]/15 text-[#0f6938]' : ($row['pct_lunas'] >= 50 ? 'bg-[#c9a961]/20 text-kemenhaj-goldDeep' : 'bg-stone-100 text-stone-700') }}">
                                            {{ $row['pct_lunas'] }}%
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    {{-- Footer (haji.go.id Charcoal & Gold) --}}
    <footer class="bg-kemenhaj-dark text-stone-300 border-t-4 border-kemenhaj-gold mt-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
            <div class="text-center sm:text-left">
                <p class="font-serif text-base font-bold text-kemenhaj-gold">JAGA HAJI — Kantor Kementerian Haji dan Umrah Kota Pasuruan</p>
                <p class="mt-0.5 text-stone-400">Jaringan Pemantauan &amp; Mitigasi Jamaah Haji • Halaman publik ini hanya menyajikan statistik agregat; data pribadi jamaah dilindungi.</p>
            </div>
            <p class="text-stone-400">&copy; {{ date('Y') }} Kemenhaj Kota Pasuruan</p>
        </div>
    </footer>

    {{-- Bottom Navigation Bar Ala Aplikasi HP (Khusus Mobile < 1024px) --}}
    <nav aria-label="Menu Layar Mobile"
         class="mobile-bottom-nav lg:hidden fixed bottom-0 inset-x-0 z-50 bg-white/95 backdrop-blur-md border-t border-[#c9a961]/35">
        <div class="grid grid-cols-5 max-w-lg mx-auto px-1.5 py-1.5 gap-1">
            <button type="button" data-mobile-tab="kpi"
                    class="mobile-tab-btn is-active flex flex-col items-center justify-center py-1 rounded-xl text-stone-500 transition">
                <span class="mobile-tab-pill w-10 h-7 rounded-full border border-transparent flex items-center justify-center mb-0.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                </span>
                <span class="text-[10px] font-semibold leading-none">Statistik</span>
            </button>

            <button type="button" data-mobile-tab="jadwal"
                    class="mobile-tab-btn flex flex-col items-center justify-center py-1 rounded-xl text-stone-500 transition">
                <span class="mobile-tab-pill w-10 h-7 rounded-full border border-transparent flex items-center justify-center mb-0.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                </span>
                <span class="text-[10px] font-semibold leading-none">Jadwal</span>
            </button>

            <button type="button" data-mobile-tab="grafik"
                    class="mobile-tab-btn flex flex-col items-center justify-center py-1 rounded-xl text-stone-500 transition">
                <span class="mobile-tab-pill w-10 h-7 rounded-full border border-transparent flex items-center justify-center mb-0.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5"/></svg>
                </span>
                <span class="text-[10px] font-semibold leading-none">Grafik</span>
            </button>

            <button type="button" data-mobile-tab="rekap"
                    class="mobile-tab-btn flex flex-col items-center justify-center py-1 rounded-xl text-stone-500 transition">
                <span class="mobile-tab-pill w-10 h-7 rounded-full border border-transparent flex items-center justify-center mb-0.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0112 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25"/></svg>
                </span>
                <span class="text-[10px] font-semibold leading-none">Rekap</span>
            </button>

            <a href="{{ route('public.cek-status') }}"
               class="mobile-tab-btn flex flex-col items-center justify-center py-1 rounded-xl text-stone-500 hover:text-kemenhaj-goldDeep transition">
                <span class="mobile-tab-pill w-10 h-7 rounded-full border border-transparent flex items-center justify-center mb-0.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                </span>
                <span class="text-[10px] font-semibold leading-none">Cek Status</span>
            </a>
        </div>
    </nav>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Mobile Filter Collapsible Toggle
            const filterToggle = document.getElementById('mobileFilterToggle');
            const filterBody = document.getElementById('mobileFilterBody');
            const filterChevron = document.getElementById('mobileFilterChevron');
            if (filterToggle && filterBody) {
                filterToggle.addEventListener('click', () => {
                    const isHidden = filterBody.classList.contains('hidden');
                    filterBody.classList.toggle('hidden', !isHidden);
                    filterBody.classList.toggle('grid', isHidden);
                    if (filterChevron) filterChevron.textContent = isHidden ? 'Tutup ↑' : 'Buka ↓';
                });
            }

            // 2. Mobile App Per-Segment Screen Switcher (< 1024px)
            const validScreens = ['kpi', 'jadwal', 'grafik', 'rekap'];
            let allCharts = [];
            let chartsNeedResize = true;

            const activateMobileScreen = (screen, shouldScroll = false) => {
                if (!validScreens.includes(screen)) screen = 'kpi';
                document.body.dataset.activeScreen = screen;

                document.querySelectorAll('[data-mobile-screen]').forEach((sec) => {
                    sec.classList.toggle('mobile-screen-active', sec.getAttribute('data-mobile-screen') === screen);
                });

                document.querySelectorAll('[data-mobile-tab]').forEach((btn) => {
                    btn.classList.toggle('is-active', btn.getAttribute('data-mobile-tab') === screen);
                });

                try {
                    sessionStorage.setItem('jaga_haji_mobile_screen', screen);
                } catch (e) {}

                if (window.innerWidth < 1024) {
                    if (shouldScroll) {
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                    if (screen === 'grafik') {
                        setTimeout(() => {
                            window.dispatchEvent(new Event('resize'));
                            if (chartsNeedResize && allCharts.length) {
                                allCharts.forEach((c) => {
                                    try { c.updateOptions({}, false, false); } catch (e) {}
                                });
                                chartsNeedResize = false;
                            }
                        }, 60);
                    }
                }
            };

            document.querySelectorAll('[data-mobile-tab]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = btn.getAttribute('data-mobile-tab');
                    activateMobileScreen(target, true);
                    if (history.replaceState) {
                        history.replaceState(null, '', '#' + target);
                    }
                });
            });

            const initialHash = (window.location.hash || '').replace('#', '');
            let initialScreen = validScreens.includes(initialHash) ? initialHash : 'kpi';
            activateMobileScreen(initialScreen, false);

            window.addEventListener('hashchange', () => {
                const h = (window.location.hash || '').replace('#', '');
                if (validScreens.includes(h)) {
                    activateMobileScreen(h, true);
                }
            });

            if (typeof ApexCharts === 'undefined') return;

            const font = '"Poppins", sans-serif';

            const funnelData = @json($funnelChart);
            const funnelChart = new ApexCharts(document.querySelector('#publicFunnelChart'), {
                chart: { type: 'bar', height: 300, fontFamily: font, toolbar: { show: false } },
                series: [{ name: 'Jumlah Jamaah', data: funnelData.data }],
                xaxis: { categories: funnelData.categories },
                plotOptions: { bar: { horizontal: true, borderRadius: 6, distributed: true } },
                colors: ['#57534e', '#b8925a', '#c9a961', '#b8941e', '#1a8f4f', '#0f6938'],
                legend: { show: false },
                dataLabels: { enabled: true },
            });
            funnelChart.render();

            const kbihuData = @json($kbihuChart);
            const kbihuChart = new ApexCharts(document.querySelector('#publicKbihuChart'), {
                chart: { type: 'bar', height: 300, stacked: true, fontFamily: font, toolbar: { show: false } },
                series: [
                    { name: 'Sudah Lunas', data: kbihuData.lunas },
                    { name: 'Berangkat (Belum Lunas)', data: kbihuData.belum_lunas },
                    { name: 'Belum Konfirmasi', data: kbihuData.belum_konf },
                    { name: 'Tunda / Batal / Mutasi', data: kbihuData.tunda_batal },
                ],
                xaxis: { categories: kbihuData.categories },
                colors: ['#0f6938', '#c9a961', '#a8a29e', '#dc2626'],
                plotOptions: { bar: { borderRadius: 4 } },
                legend: { position: 'top' },
            });
            kbihuChart.render();

            const passportData = @json($passportChart);
            const passportChart = new ApexCharts(document.querySelector('#publicPassportChart'), {
                chart: { type: 'bar', height: 300, stacked: true, fontFamily: font, toolbar: { show: false } },
                series: [
                    { name: 'Paspor Diterima (TERIMA)', data: passportData.accepted },
                    { name: 'Terkumpul (Proses / Perbaikan / Tolak)', data: passportData.other },
                    { name: 'Belum Kumpul (Berangkat)', data: passportData.belum_berangkat },
                    { name: 'Belum Kumpul (Belum Konfirmasi)', data: passportData.belum_konf },
                ],
                xaxis: { categories: passportData.categories },
                colors: ['#0f6938', '#c9a961', '#dc2626', '#a8a29e'],
                plotOptions: { bar: { borderRadius: 4 } },
                legend: { position: 'top' },
            });
            passportChart.render();

            const districtData = @json($districtChart);
            const districtChart = new ApexCharts(document.querySelector('#publicDistrictChart'), {
                chart: { type: 'bar', height: 290, fontFamily: font, toolbar: { show: false } },
                series: [
                    { name: 'Berangkat', data: districtData.berangkat },
                    { name: 'Belum Konfirmasi', data: districtData.belum_konf },
                    { name: 'Tunda', data: districtData.tunda },
                    { name: 'Batal / Wafat / Mutasi', data: districtData.batal_wafat },
                ],
                xaxis: { categories: districtData.categories },
                colors: ['#0f6938', '#a8a29e', '#c9a961', '#57534e'],
                plotOptions: { bar: { borderRadius: 4, columnWidth: '60%' } },
                legend: { position: 'top' },
            });
            districtChart.render();

            const mitigationData = @json($mitigationChart);
            const mitigationChart = new ApexCharts(document.querySelector('#publicMitigationChart'), {
                chart: { type: 'bar', height: 290, stacked: true, fontFamily: font, toolbar: { show: false } },
                series: [
                    { name: 'Kritis', data: mitigationData.critical },
                    { name: 'Tinggi', data: mitigationData.high },
                    { name: 'Sedang / Rendah', data: mitigationData.medium },
                ],
                xaxis: { categories: mitigationData.categories },
                colors: ['#dc2626', '#d97706', '#c9a961'],
                plotOptions: { bar: { borderRadius: 4 } },
                legend: { position: 'top' },
            });
            mitigationChart.render();

            const delayData = @json($delayChart);
            const delayChart = new ApexCharts(document.querySelector('#publicDelayChart'), {
                chart: { type: 'donut', height: 290, fontFamily: font },
                series: delayData.series,
                labels: delayData.labels,
                colors: delayData.has_data
                    ? ['#c9a961', '#b8941e', '#1a1410', '#dc2626', '#0f6938', '#b8925a', '#78716c']
                    : ['#e7e5e4'],
                legend: { position: 'bottom' },
            });
            delayChart.render();

            const trendData = @json($trendChart);
            const trendChart = new ApexCharts(document.querySelector('#publicTrendChart'), {
                chart: { type: 'area', height: 290, fontFamily: font, toolbar: { show: false } },
                series: [
                    { name: 'Pelunasan BPIH', data: trendData.paid },
                    { name: 'Verifikasi Paspor/Visa', data: trendData.verified },
                ],
                xaxis: { categories: trendData.dates },
                colors: ['#b8941e', '#0f6938'],
                stroke: { curve: 'smooth', width: 2 },
                fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
                legend: { position: 'top' },
                noData: { text: 'Belum ada data tren harian pada filter ini' },
            });
            trendChart.render();
            allCharts = [funnelChart, kbihuChart, passportChart, districtChart, mitigationChart, delayChart, trendChart];
            if (window.innerWidth < 1024 && document.body.dataset.activeScreen === 'grafik') {
                setTimeout(() => window.dispatchEvent(new Event('resize')), 80);
            }

            // Realtime auto-refresh setiap 10 detik tanpa reload halaman
            const fmtNum = (n) => new Intl.NumberFormat('en-US').format(Number(n || 0));
            const refreshRealtime = async () => {
                if (document.hidden) return;
                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('format', 'json');
                    url.searchParams.set('_t', Date.now());
                    const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                    if (!res.ok) return;
                    const payload = await res.json();
                    const s = payload.stats;
                    if (!s) return;

                    document.querySelectorAll('[data-stat]').forEach((el) => {
                        const key = el.getAttribute('data-stat');
                        if (key in s) el.textContent = fmtNum(s[key]);
                    });
                    document.querySelectorAll('[data-bar]').forEach((el) => {
                        const key = el.getAttribute('data-bar');
                        if (key in s) el.style.width = `${Math.min(100, Math.max(0, Number(s[key] || 0)))}%`;
                    });
                    const subB = document.querySelector('[data-stat-sub="berangkat"]');
                    if (subB) subB.textContent = `${s.pct_berangkat}% dari ${fmtNum(s.total_jamaah)} estimasi • Mutasi: -${s.mutasi_keluar} / +${s.mutasi_masuk}`;
                    const subP = document.querySelector('[data-stat-sub="paspor"]');
                    if (subP) subP.textContent = `${s.pct_paspor}% aktif berangkat • Belum: ${fmtNum(s.paspor_belum)}`;
                    const subI = document.querySelector('[data-stat-sub="istithaah"]');
                    if (subI) {
                        const extraI = (s.istithaah_mut_out || 0) > 0 ? ` • Incl. mutasi keluar: ${fmtNum(s.istithaah_all)}` : '';
                        subI.textContent = `${s.pct_istithaah}% dari rencana berangkat (lolos Dinkes)${extraI}`;
                    }
                    const subL = document.querySelector('[data-stat-sub="lunas"]');
                    if (subL) {
                        const extraL = ((s.lunas_mut_out || 0) > 0 ? ` • Mutasi keluar: +${fmtNum(s.lunas_mut_out)}` : '')
                            + ((s.lunas_tunda_batal || 0) > 0 ? ` • Tunda: ${fmtNum(s.lunas_tunda_batal)}` : '');
                        const baseL = (s.is_city_wide_all && (s.allocated_quota || 0) > 0)
                            ? `${s.pct_kuota_lunas}% serapan kuota • Sisa kuota: ${fmtNum(s.sisa_kuota)}`
                            : `${s.pct_lunas}% sudah melunasi di bank penerima`;
                        subL.textContent = `${baseL}${extraL}`;
                    }
                    const subV = document.querySelector('[data-stat-sub="visa"]');
                    if (subV) subV.textContent = `${s.pct_visa}% lolos verifikasi & rekam biometrik`;
                    const subR = document.querySelector('[data-stat-sub="ready"]');
                    if (subR) subR.textContent = `${s.pct_ready}% tuntas seluruh syarat haji`;
                    const subD = document.querySelector('[data-stat-sub="dam"]');
                    if (subD) subD.textContent = `${s.pct_dam}% dari jamaah Lunas BIPIH • Luar Negeri: ${fmtNum(s.dam_luar_negeri)} • Dalam Negeri (BAZNAS/LAZ): ${fmtNum(s.dam_dalam_negeri)} • Puasa: ${fmtNum(s.dam_puasa || 0)} • Haji Ifrad: ${fmtNum(s.dam_haji_ifrad || 0)}`;

                    if (payload.quotaTabs) {
                        document.querySelectorAll('[data-tab-count]').forEach((el) => {
                            const key = el.getAttribute('data-tab-count');
                            if (key in payload.quotaTabs) el.textContent = fmtNum(payload.quotaTabs[key]);
                        });
                    }
                    if (s.split) {
                        document.querySelectorAll('[data-split]').forEach((el) => {
                            const key = el.getAttribute('data-split');
                            const item = s.split[key];
                            if (!item) return;
                            const parts = [`Urut Porsi/Lansia: ${fmtNum(item.reg)}`, `Cadangan: ${fmtNum(item.cad)}`];
                            if (Number(item.gab || 0) > 0) parts.push(`Gabung: ${fmtNum(item.gab)}`);
                            el.textContent = parts.join(' • ');
                        });
                    }

                    funnelChart.updateSeries([{ name: 'Jumlah Jamaah', data: payload.funnelChart.data }]);
                    kbihuChart.updateSeries([
                        { name: 'Sudah Lunas', data: payload.kbihuChart.lunas },
                        { name: 'Berangkat (Belum Lunas)', data: payload.kbihuChart.belum_lunas },
                        { name: 'Belum Konfirmasi', data: payload.kbihuChart.belum_konf },
                        { name: 'Tunda / Batal / Mutasi', data: payload.kbihuChart.tunda_batal },
                    ]);
                    passportChart.updateSeries([
                        { name: 'Paspor Diterima (TERIMA)', data: payload.passportChart.accepted },
                        { name: 'Terkumpul (Proses / Perbaikan / Tolak)', data: payload.passportChart.other },
                        { name: 'Belum Kumpul (Berangkat)', data: payload.passportChart.belum_berangkat },
                        { name: 'Belum Kumpul (Belum Konfirmasi)', data: payload.passportChart.belum_konf },
                    ]);
                    districtChart.updateSeries([
                        { name: 'Berangkat', data: payload.districtChart.berangkat },
                        { name: 'Belum Konfirmasi', data: payload.districtChart.belum_konf },
                        { name: 'Tunda', data: payload.districtChart.tunda },
                        { name: 'Batal / Wafat / Mutasi', data: payload.districtChart.batal_wafat },
                    ]);
                    mitigationChart.updateSeries([
                        { name: 'Kritis', data: payload.mitigationChart.critical },
                        { name: 'Tinggi', data: payload.mitigationChart.high },
                        { name: 'Sedang / Rendah', data: payload.mitigationChart.medium },
                    ]);
                    delayChart.updateOptions({ labels: payload.delayChart.labels, series: payload.delayChart.series });
                    trendChart.updateOptions({
                        xaxis: { categories: payload.trendChart.dates },
                        series: [
                            { name: 'Pelunasan BPIH', data: payload.trendChart.paid },
                            { name: 'Verifikasi Paspor/Visa', data: payload.trendChart.verified },
                        ],
                    });
                } catch (e) {
                    // abaikan error jaringan sementara
                }
            };

            setInterval(refreshRealtime, 30000);
        });
    </script>
</body>
</html>
