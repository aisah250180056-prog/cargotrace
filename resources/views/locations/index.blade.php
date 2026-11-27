@extends('layouts.app')

@section('title', 'Daftar Pelabuhan & Lokasi - CargoTrace')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-black text-blue-950">Jaringan Pelabuhan & Hub Logistik Dunia</h1>
            <p class="text-xs text-slate-500 font-medium">Titik simpul koordinat geospasial pelayaran global (Leaflet.js Data Points)</p>
        </div>

        <!-- Filter Pencarian -->
        <form action="{{ route('locations.index') }}" method="GET" class="flex gap-2 text-xs">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari Pelabuhan / UN/LOCODE..." class="bg-white border-2 border-slate-300 rounded-xl px-3 py-2 text-black font-medium focus:outline-none focus:border-blue-950 w-56">
            <button type="submit" class="px-4 py-2 bg-blue-950 hover:bg-black text-white rounded-xl font-bold shadow-sm transition">Cari</button>
        </form>
    </div>

    <!-- Locations Table (Putih Bersih dengan Header Hitam) -->
    <div class="bg-white border-2 border-slate-200 rounded-2xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-800">
                <thead class="bg-slate-900 text-white uppercase text-[11px] font-extrabold tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5">UN/LOCODE</th>
                        <th class="px-4 py-3.5">Nama Pelabuhan / Terminal</th>
                        <th class="px-4 py-3.5">Kota & Negara</th>
                        <th class="px-4 py-3.5">Koordinat GPS (Lat, Long)</th>
                        <th class="px-4 py-3.5 text-right">Peta</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($locations as $loc)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="px-4 py-3.5 font-mono font-black text-blue-950">{{ $loc->unlocode }}</td>
                        <td class="px-4 py-3.5 font-bold text-slate-900">{{ $loc->name }}</td>
                        <td class="px-4 py-3.5 font-medium text-slate-700">{{ $loc->city }}, <span class="font-extrabold text-black">{{ $loc->country_code }}</span></td>
                        <td class="px-4 py-3.5 font-mono font-bold text-slate-600">{{ $loc->latitude }}, {{ $loc->longitude }}</td>
                        <td class="px-4 py-3.5 text-right">
                            <a href="https://www.openstreetmap.org/?mlat={{ $loc->latitude }}&mlon={{ $loc->longitude }}#map=12/{{ $loc->latitude }}/{{ $loc->longitude }}" target="_blank" class="px-3 py-1.5 bg-slate-100 hover:bg-blue-950 hover:text-white text-slate-800 rounded-lg border border-slate-300 text-[11px] font-bold transition shadow-sm inline-block">
                                Lihat Titik ↗
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-6 text-slate-500 font-medium">Tidak ada data lokasi.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t-2 border-slate-200 bg-slate-50 text-slate-600">
            {{ $locations->links() }}
        </div>
    </div>
</div>
@endsection
