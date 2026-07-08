@extends('layouts.admin')
@section('title', 'Log Aktivitas Student')
@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-xl font-bold text-gray-900">Log Aktivitas Student</h1>
        <p class="text-sm text-gray-500 mt-1">Catatan aktivitas login, logout, dan voting mahasiswa</p>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-2xl border border-gray-200/60 shadow-sm p-4">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[160px]">
                <label class="block text-xs font-medium text-gray-500 mb-1">NIM</label>
                <input type="text" name="nim" value="{{ request('nim') }}"
                       placeholder="Cari NIM..."
                       class="w-full rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div class="min-w-[150px]">
                <label class="block text-xs font-medium text-gray-500 mb-1">Event</label>
                <select name="event_type" class="w-full rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">Semua</option>
                    @foreach(['LOGIN', 'LOGIN_FAILED', 'LOGOUT', 'VOTE'] as $type)
                        <option value="{{ $type }}" {{ request('event_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[180px]">
                <label class="block text-xs font-medium text-gray-500 mb-1">Periode</label>
                <select name="period_id" class="w-full rounded-lg border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">Semua</option>
                    @foreach($periods as $period)
                        <option value="{{ $period->id }}" {{ request('period_id') === $period->id ? 'selected' : '' }}>
                            {{ $period->name }} ({{ $period->year }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">
                    Filter
                </button>
                @if(request()->hasAny(['nim', 'event_type', 'period_id']))
                    <a href="{{ route('admin.student-activities.index') }}" class="px-4 py-2 bg-gray-100 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-200 transition-colors">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-gray-200/60 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-200">
                        <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Waktu</th>
                        <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">NIM</th>
                        <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Nama</th>
                        <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Fakultas</th>
                        <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Event</th>
                        <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Periode</th>
                        <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">IP</th>
                        <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4 text-gray-500 text-xs whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="px-6 py-4 font-mono text-xs text-gray-900">{{ $log->nim }}</td>
                            <td class="px-6 py-4 text-gray-700 text-xs">{{ $log->name ?? '-' }}</td>
                            <td class="px-6 py-4 text-gray-500 text-xs">{{ $log->faculty_code ?? '-' }}</td>
                            <td class="px-6 py-4">
                                @php
                                    $eventColors = [
                                        'LOGIN' => 'bg-emerald-100 text-emerald-700',
                                        'LOGIN_FAILED' => 'bg-red-100 text-red-700',
                                        'LOGOUT' => 'bg-gray-100 text-gray-600',
                                        'VOTE' => 'bg-blue-100 text-blue-700',
                                    ];
                                @endphp
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold {{ $eventColors[$log->event_type] ?? 'bg-gray-100 text-gray-600' }}">
                                    {{ $log->event_type }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-gray-500 text-xs">
                                @if($log->period)
                                    {{ $log->period->name }} ({{ $log->period->year }})
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-500 text-xs font-mono">{{ $log->ip_address }}</td>
                            <td class="px-6 py-4 text-gray-500 text-xs max-w-xs truncate">
                                @if($log->meta)
                                    @foreach($log->meta as $key => $val)
                                        <span class="inline-flex px-1.5 py-0.5 bg-gray-100 rounded text-xs mr-1">{{ $key }}: {{ is_array($val) ? implode(', ', $val) : Str::limit((string)$val, 30) }}</span>
                                    @endforeach
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-400">
                                <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                                <p class="font-medium">Belum ada log aktivitas student</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection
