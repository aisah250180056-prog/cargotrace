@extends('layouts.app')

@section('title', 'Daftar Maskapai (Carriers) - CargoTrace')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-black text-blue-950">Mitra Maskapai Logistik (Carriers)</h1>
            <p class="text-xs text-slate-500 font-medium">Daftar operator pelayaran kontainer dan kargo udara internasional</p>
        </div>

        <!-- Filter Pencarian -->
        <form action="{{ route('carriers.index') }}" method="GET" class="flex gap-2 text-xs">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari Carrier..." class="bg-white border-2 border-slate-300 rounded-xl px-3 py-2 text-black font-medium focus:outline-none focus:border-blue-950">
            <select name="mode" class="bg-white border-2 border-slate-300 rounded-xl px-3 py-2 text-slate-800 font-bold focus:outline-none focus:border-blue-950">
                <option value="">Semua Mode</option>
                <option value="SEA" {{ request('mode') === 'SEA' ? 'selected' : '' }}>Laut (SEA)</option>
                <option value="AIR" {{ request('mode') === 'AIR' ? 'selected' : '' }}>Udara (AIR)</option>
                <option value="LAND" {{ request('mode') === 'LAND' ? 'selected' : '' }}>Darat (LAND)</option>
            </select>
            <button type="submit" class="px-4 py-2 bg-blue-950 hover:bg-black text-white rounded-xl font-bold shadow-sm transition">Cari</button>
        </form>
    </div>

    <!-- Carrier Table (Putih Bersih dengan Header Hitam) -->
    <div class="bg-white border-2 border-slate-200 rounded-2xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-800">
                <thead class="bg-slate-900 text-white uppercase text-[11px] font-extrabold tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5">Kode SCAC</th>
                        <th class="px-4 py-3.5">Nama Maskapai / Perusahaan</th>
                        <th class="px-4 py-3.5">Mode Transportasi</th>
                        <th class="px-4 py-3.5">Email Operasional</th>
                        <th class="px-4 py-3.5">Total Kargo Aktif</th>
                        <th class="px-4 py-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($carriers as $c)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="px-4 py-3.5 font-mono font-black text-blue-950">{{ $c->code }}</td>
                        <td class="px-4 py-3.5 font-bold text-slate-900">{{ $c->name }}</td>
                        <td class="px-4 py-3.5">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold
                                {{ $c->transport_mode === 'SEA' ? 'bg-blue-100 text-blue-950 border border-blue-400' : '' }}
                                {{ $c->transport_mode === 'AIR' ? 'bg-sky-100 text-sky-950 border border-sky-400' : '' }}
                                {{ $c->transport_mode === 'LAND' ? 'bg-amber-100 text-amber-950 border border-amber-400' : '' }}">
                                {{ $c->transport_mode }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-slate-600 font-medium">{{ $c->contact_email ?? '-' }}</td>
                        <td class="px-4 py-3.5 font-bold">{{ $c->shipments_count }} shipment</td>
                        <td class="px-4 py-3.5">
                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-950 border border-emerald-400 font-black text-[10px]">Aktif ✓</span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-6 text-slate-500 font-medium">Tidak ada data carrier.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t-2 border-slate-200 bg-slate-50 text-slate-600">
            {{ $carriers->links() }}
        </div>
    </div>
</div>
@endsection
