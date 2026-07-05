@extends('layouts.admin')
@section('title', 'Live Monitoring')
@section('content')
<div class="space-y-6" x-data="monitoringDashboard()" x-init="init()">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Live Monitoring</h1>
            <p class="text-sm text-gray-500 mt-1">Pemantauan voting secara real-time</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-xs text-gray-400" x-text="'Terakhir: ' + generatedAt"></span>
            <button @click="refresh()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-indigo-700 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition">
                <svg class="w-3.5 h-3.5" :class="loading && 'animate-spin'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Refresh
            </button>
        </div>
    </div>

    @if(!$period)
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-6 text-center">
            <p class="text-amber-800 font-medium">Tidak ada periode voting aktif saat ini.</p>
        </div>
    @else
        {{-- Turnout Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">DPT</p>
                <p class="text-2xl font-bold text-gray-900 mt-1" x-text="fmt(data?.turnout?.dpt ?? 0)">{{ $data['turnout']['dpt'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Sudah Memilih</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1" x-text="fmt(data?.turnout?.voted ?? 0)">{{ $data['turnout']['voted'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Belum Memilih</p>
                <p class="text-2xl font-bold text-orange-600 mt-1" x-text="fmt(data?.turnout?.remaining ?? 0)">{{ $data['turnout']['remaining'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Partisipasi</p>
                <p class="text-2xl font-bold text-indigo-600 mt-1" x-text="(data?.turnout?.percent ?? 0) + '%'">{{ $data['turnout']['percent'] ?? 0 }}%</p>
            </div>
        </div>

        {{-- Velocity & Hourly Trend --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Kecepatan Voting (5 menit terakhir)</h3>
                <p class="text-3xl font-bold text-gray-900" x-text="fmt(data?.velocity?.ballots ?? 0) + ' suara'">{{ $data['velocity']['ballots'] ?? 0 }} suara</p>
                <p class="text-xs text-gray-500 mt-1" x-text="'~' + (data?.velocity?.per_minute ?? 0).toFixed(1) + ' suara/menit'">~{{ number_format($data['velocity']['per_minute'] ?? 0, 1) }} suara/menit</p>
            </div>

            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Trend Per Jam (Hari Ini)</h3>
                <div class="flex items-end gap-1 h-24">
                    <template x-for="(h, i) in (data?.hourly_trend ?? [])" :key="i">
                        <div class="flex-1 bg-indigo-200 rounded-t hover:bg-indigo-400 transition relative group"
                             :style="'height:' + (h.count > 0 ? Math.max(10, (h.count / maxHourly) * 100) : 4) + '%'">
                            <div class="absolute -top-6 left-1/2 -translate-x-1/2 bg-gray-800 text-white text-[10px] px-1.5 py-0.5 rounded opacity-0 group-hover:opacity-100 whitespace-nowrap" x-text="h.hour + ': ' + h.count"></div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Turnout by Category & Faculty --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Partisipasi per Kategori</h3>
                <div class="space-y-2">
                    <template x-for="cat in (data?.turnout_by_category ?? [])" :key="cat.category_id">
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-gray-700 font-medium" x-text="cat.title"></span>
                                <span class="text-gray-500" x-text="cat.voted + '/' + cat.eligible + ' (' + cat.percent + '%)'"></span>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-2">
                                <div class="bg-indigo-500 h-2 rounded-full transition-all" :style="'width:' + cat.percent + '%'"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Partisipasi per Fakultas</h3>
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    <template x-for="fac in (data?.turnout_by_faculty ?? [])" :key="fac.faculty_code">
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-gray-700 font-medium" x-text="fac.code"></span>
                                <span class="text-gray-500" x-text="fac.voted + '/' + fac.eligible + ' (' + fac.percent + '%)'"></span>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-2">
                                <div class="bg-emerald-500 h-2 rounded-full transition-all" :style="'width:' + fac.percent + '%'"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Top IPs & Velocity Outliers --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Top IP Address</h3>
                <div class="space-y-1.5">
                    <template x-for="ip in (data?.top_ips ?? [])" :key="ip.ip">
                        <div class="flex justify-between items-center text-xs">
                            <code class="text-gray-600 bg-gray-50 px-2 py-0.5 rounded" x-text="ip.ip"></code>
                            <span class="font-medium text-gray-900" x-text="ip.count + ' votes'"></span>
                        </div>
                    </template>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Anomali Kecepatan</h3>
                <template x-if="(data?.velocity_outliers ?? []).length === 0">
                    <p class="text-xs text-gray-400">Tidak ada anomali terdeteksi</p>
                </template>
                <div class="space-y-1.5">
                    <template x-for="o in (data?.velocity_outliers ?? [])" :key="o.minute">
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-gray-600" x-text="o.minute"></span>
                            <span class="font-medium text-red-600" x-text="o.count + ' votes/min'"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Critical Events --}}
        <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Event Kritis (24 Jam Terakhir)</h3>
            <div class="flex flex-wrap gap-2">
                <template x-for="event in (data?.critical_events ?? [])" :key="event.event_type + '_' + event.entity_type">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-red-50 text-red-700 rounded-lg text-xs font-medium">
                        <span x-text="event.entity_type + ' ' + event.event_type"></span>
                        <span class="bg-red-200 text-red-800 px-1.5 py-0.5 rounded-full text-[10px] font-bold" x-text="event.count"></span>
                    </span>
                </template>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
function monitoringDashboard() {
    return {
        data: @json($data),
        loading: false,
        generatedAt: '{{ $data["generated_at"] ?? "-" }}',
        interval: null,
        get maxHourly() {
            if (!this.data?.hourly_trend) return 1;
            return Math.max(1, ...this.data.hourly_trend.map(h => h.count));
        },
        init() {
            this.interval = setInterval(() => this.refresh(), 60000);
        },
        fmt(n) {
            return Number(n).toLocaleString('id-ID');
        },
        async refresh() {
            this.loading = true;
            try {
                const res = await fetch('{{ route("admin.monitoring.data") }}?fresh=1');
                const json = await res.json();
                if (json.ok) {
                    this.data = json.data;
                    this.generatedAt = json.data.generated_at;
                }
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endpush
@endsection