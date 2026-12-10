<x-filament-panels::page>
    @php
        $points = $this->getMapPoints();
        $hotspots = collect($points)->sortByDesc('mitigasi')->take(8);
    @endphp

    @assets
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    @endassets

    <div class="space-y-6">
        <x-filament::section heading="Peta Interaktif 34 Kelurahan Kota Pasuruan" description="Warna lingkaran menunjukkan tingkat risiko mitigasi (Merah: Ada Kasus Mitigasi Aktif, Kuning: Belum Lunas, Hijau: Siap/Aman, Abu-abu: 0 Jamaah).">
            <div wire:ignore>
                <div id="pasuruan-gis-map" style="height: 460px; width: 100%; border-radius: 10px; z-index: 1;"></div>
            </div>
            <div class="flex flex-wrap gap-4 mt-3 text-xs text-gray-600 dark:text-gray-300">
                <span class="inline-flex items-center gap-1.5"><span style="width:12px;height:12px;border-radius:999px;background:#e11d48;display:inline-block;"></span> Titik Panas Mitigasi Aktif</span>
                <span class="inline-flex items-center gap-1.5"><span style="width:12px;height:12px;border-radius:999px;background:#f59e0b;display:inline-block;"></span> Masih Proses Pelunasan / Tunda</span>
                <span class="inline-flex items-center gap-1.5"><span style="width:12px;height:12px;border-radius:999px;background:#10b981;display:inline-block;"></span> Aman / Siap Berangkat</span>
                <span class="inline-flex items-center gap-1.5"><span style="width:12px;height:12px;border-radius:999px;background:#94a3b8;display:inline-block;"></span> Belum Ada Jamaah</span>
            </div>
        </x-filament::section>

        <x-filament::section heading="Kelurahan Prioritas Mitigasi Tertinggi">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left divide-y divide-gray-200 dark:divide-gray-700">
                    <thead>
                        <tr class="text-xs uppercase text-gray-500">
                            <th class="py-2 px-3">Kelurahan</th>
                            <th class="py-2 px-3">Kecamatan</th>
                            <th class="py-2 px-3 text-right">Total Jamaah</th>
                            <th class="py-2 px-3 text-right">Berangkat</th>
                            <th class="py-2 px-3 text-right">Lunas</th>
                            <th class="py-2 px-3 text-right">Kasus Mitigasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($hotspots as $h)
                            <tr>
                                <td class="py-2 px-3 font-medium">{{ $h['name'] }} <span class="text-xs text-gray-400">({{ $h['postal_code'] }})</span></td>
                                <td class="py-2 px-3">{{ $h['district'] }}</td>
                                <td class="py-2 px-3 text-right">{{ $h['total'] }}</td>
                                <td class="py-2 px-3 text-right text-emerald-600">{{ $h['berangkat'] }}</td>
                                <td class="py-2 px-3 text-right">{{ $h['lunas'] }}</td>
                                <td class="py-2 px-3 text-right font-bold {{ $h['mitigasi'] > 0 ? 'text-rose-600' : 'text-gray-400' }}">{{ $h['mitigasi'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>

    @script
    <script>
        (function initPasuruanMap(attempt) {
            const el = document.getElementById('pasuruan-gis-map');
            if (!el) return;
            if (typeof L === 'undefined') {
                if (attempt < 20) setTimeout(() => initPasuruanMap(attempt + 1), 150);
                return;
            }
            if (el._leaflet_id) return;

            const map = L.map('pasuruan-gis-map').setView([-7.6510, 112.9060], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const points = @json($points);
            points.forEach(p => {
                let color = '#94a3b8';
                if (p.mitigasi > 0) color = '#e11d48';
                else if (p.total > 0 && p.lunas < p.berangkat) color = '#f59e0b';
                else if (p.total > 0) color = '#10b981';

                const radius = Math.max(7, Math.min(22, 6 + (p.total * 2) + (p.mitigasi * 2)));

                const popup = document.createElement('div');
                popup.style.fontSize = '12px';
                popup.style.lineHeight = '1.5';
                popup.innerHTML =
                    '<strong>Kel. ' + p.name + '<\/strong> (' + p.postal_code + ')<br>' +
                    'Kec. ' + p.district + '<hr style="margin:4px 0;">' +
                    'Total Jamaah: <strong>' + p.total + '<\/strong><br>' +
                    'Berangkat: <strong>' + p.berangkat + '<\/strong> | Tunda: <strong>' + p.tunda + '<\/strong><br>' +
                    'Istithaah: <strong>' + p.istithaah + '<\/strong> | Lunas: <strong>' + p.lunas + '<\/strong><br>' +
                    '<span style="color:' + (p.mitigasi > 0 ? '#be123c' : '#15803d') + ';font-weight:bold;">Kasus Mitigasi Aktif: ' + p.mitigasi + '<\/span>';

                L.circleMarker([p.lat, p.lng], {
                    radius: radius,
                    fillColor: color,
                    color: '#ffffff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.85
                }).addTo(map).bindPopup(popup);
            });
        })(0);
    </script>
    @endscript
</x-filament-panels::page>
