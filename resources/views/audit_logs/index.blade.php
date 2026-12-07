@extends('layouts.app')

@section('title', 'System Audit Trail - CargoTrace')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-blue-950">System Audit Trail</h1>
            <p class="text-xs text-slate-500 font-semibold">Catatan kepatuhan & seluruh aktivitas mutasi data kargo secara real-time.</p>
        </div>
        <div class="flex items-center space-x-2">
            <span class="px-3 py-1 bg-blue-100 text-blue-950 text-xs font-bold rounded-lg border border-blue-200">
                Total Log: {{ $logs->total() }}
            </span>
        </div>
    </div>

    <!-- Filter Aksi -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 flex flex-wrap gap-2 items-center">
        <span class="text-xs font-bold text-slate-700 mr-2">Filter Aksi:</span>
        <a href="{{ route('audit-logs.index') }}" class="px-3 py-1 text-xs font-bold rounded-lg {{ !request('action') ? 'bg-blue-950 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">Semua</a>
        <a href="{{ route('audit-logs.index', ['action' => 'CREATE_SHIPMENT']) }}" class="px-3 py-1 text-xs font-bold rounded-lg {{ request('action') === 'CREATE_SHIPMENT' ? 'bg-blue-950 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">CREATE_SHIPMENT</a>
        <a href="{{ route('audit-logs.index', ['action' => 'UPDATE_STATUS']) }}" class="px-3 py-1 text-xs font-bold rounded-lg {{ request('action') === 'UPDATE_STATUS' ? 'bg-blue-950 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">UPDATE_STATUS</a>
        <a href="{{ route('audit-logs.index', ['action' => 'ADD_TRACKING_EVENT']) }}" class="px-3 py-1 text-xs font-bold rounded-lg {{ request('action') === 'ADD_TRACKING_EVENT' ? 'bg-blue-950 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">ADD_TRACKING_EVENT</a>
        <a href="{{ route('audit-logs.index', ['action' => 'LOG_EXCEPTION']) }}" class="px-3 py-1 text-xs font-bold rounded-lg {{ request('action') === 'LOG_EXCEPTION' ? 'bg-blue-950 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">LOG_EXCEPTION</a>
        <a href="{{ route('audit-logs.index', ['action' => 'UPDATE_EXCEPTION_STATUS']) }}" class="px-3 py-1 text-xs font-bold rounded-lg {{ request('action') === 'UPDATE_EXCEPTION_STATUS' ? 'bg-blue-950 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">UPDATE_EXCEPTION_STATUS</a>
    </div>

    <!-- Tabel Audit Log -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-blue-950 text-white uppercase text-[10px] tracking-wider font-extrabold">
                        <th class="py-3 px-4">Waktu (UTC)</th>
                        <th class="py-3 px-4">Pengguna</th>
                        <th class="py-3 px-4">Aksi</th>
                        <th class="py-3 px-4">Entitas Target</th>
                        <th class="py-3 px-4">Rincian Perubahan</th>
                        <th class="py-3 px-4">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="py-3 px-4 font-mono text-slate-600 whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                        <td class="py-3 px-4 font-bold text-slate-900">
                            {{ $log->user->name ?? 'System' }}
                            <span class="block text-[10px] text-slate-500 font-normal uppercase">{{ $log->user->role ?? '-' }}</span>
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold 
                                {{ str_contains($log->action, 'CREATE') ? 'bg-emerald-100 text-emerald-900 border border-emerald-300' : '' }}
                                {{ str_contains($log->action, 'EXCEPTION') ? 'bg-rose-100 text-rose-900 border border-rose-300' : '' }}
                                {{ str_contains($log->action, 'TRACKING') ? 'bg-sky-100 text-sky-900 border border-sky-300' : '' }}
                                {{ !str_contains($log->action, 'CREATE') && !str_contains($log->action, 'EXCEPTION') && !str_contains($log->action, 'TRACKING') ? 'bg-amber-100 text-amber-900 border border-amber-300' : '' }}">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="py-3 px-4 font-mono text-slate-700">
                            {{ class_basename($log->entity_type) }} #{{ $log->entity_id }}
                        </td>
                        <td class="py-3 px-4 max-w-xs truncate font-mono text-[11px] text-slate-600">
                            {{ json_encode($log->new_values) }}
                        </td>
                        <td class="py-3 px-4 font-mono text-slate-500">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400 font-semibold">Belum ada catatan log aktivitas.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
        <div class="p-4 border-t border-slate-200">
            {{ $logs->links() }}
        </div>
        @endif
    </div>
</div>
@endsection