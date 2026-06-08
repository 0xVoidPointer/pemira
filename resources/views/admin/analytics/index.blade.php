@extends('layouts.admin')
@section('title', 'Hasil & Analitik')
@section('content')
<div class="space-y-6" x-data="analyticsDashboard()" x-init="init()">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Hasil & Analitik</h1>
            <p class="text-sm text-gray-500 mt-1">Perolehan suara real-time per kategori</p>
        </div>
        <div class="flex items-center gap-3">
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
        {{-- Category Tabs --}}
        <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-4">
            <div class="flex flex-wrap gap-2">
                <button @click="switchType('PRESIDENT')"
                        :class="activeType === 'PRESIDENT' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition">
                    Presiden
                </button>
                <button @click="switchType('GOVERNOR')"
                        :class="activeType === 'GOVERNOR' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition">
                    Gubernur
                </button>
                <button @click="switchType('FACULTY_GOVERNOR')"
                        :class="activeType === 'FACULTY_GOVERNOR' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition">
                    Gubernur Fakultas
                </button>
            </div>

            {{-- Faculty selector for FACULTY_GOVERNOR --}}
            <template x-if="activeType === 'FACULTY_GOVERNOR' && governorFaculties.length > 0">
                <div class="mt-3 flex flex-wrap gap-2">
                    <template x-for="fac in governorFaculties" :key="fac.category_id">
                        <button @click="switchFaculty(fac.category_id)"
                                :class="activeFacultyCategory == fac.category_id ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'"
                                class="px-2.5 py-1 rounded-lg text-xs font-medium transition"
                                x-text="fac.code">
                        </button>
                    </template>
                </div>
            </template>
        </div>

        {{-- Tallies --}}
        <template x-if="tallies">
            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-semibold text-gray-700" x-text="tallies.category.title"></h3>
                    <span class="text-xs text-gray-400" x-text="'Total: ' + fmt(tallies.total_votes) + ' suara'"></span>
                </div>
                <div class="space-y-3">
                    <template x-for="c in tallies.candidates" :key="c.id">
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <div class="flex items-center gap-2">
                                    <span class="flex items-center justify-center w-6 h-6 rounded-full text-[10px] font-bold"
                                          :class="c.is_empty_box ? 'bg-gray-200 text-gray-600' : 'bg-indigo-100 text-indigo-700'"
                                          x-text="c.number"></span>
                                    <span class="text-sm font-medium text-gray-800" x-text="c.label"></span>
                                </div>
                                <div class="text-right">
                                    <span class="text-sm font-bold text-gray-900" x-text="fmt(c.votes)"></span>
                                    <span class="text-xs text-gray-400 ml-1" x-text="'(' + c.percent + '%)'"></span>
                                </div>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-3">
                                <div class="h-3 rounded-full transition-all duration-500"
                                     :class="c.is_empty_box ? 'bg-gray-400' : 'bg-indigo-500'"
                                     :style="'width:' + c.percent + '%'"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        {{-- Trend Chart --}}
        <template x-if="trend.length > 0">
            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Trend Suara Masuk</h3>
                <div class="flex items-end gap-1 h-32">
                    <template x-for="(t, i) in trend" :key="i">
                        <div class="flex-1 bg-indigo-200 rounded-t hover:bg-indigo-400 transition relative group"
                             :style="'height:' + (t.count > 0 ? Math.max(8, (t.count / maxTrend) * 100) : 3) + '%'">
                            <div class="absolute -top-6 left-1/2 -translate-x-1/2 bg-gray-800 text-white text-[10px] px-1.5 py-0.5 rounded opacity-0 group-hover:opacity-100 whitespace-nowrap" x-text="t.hour.split(' ')[1] + ' - ' + t.count"></div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    @endif
</div>

@push('scripts')
<script>
function analyticsDashboard() {
    return {
        activeType: @json($activeType ?? 'PRESIDENT'),
        activeFacultyCategory: @json($activeCategory?->id ?? ''),
        governorFaculties: @json($governorFaculties ?? []),
        tallies: @json($tallies),
        trend: @json($trend ?? []),
        loading: false,
        interval: null,
        get maxTrend() {
            if (!this.trend?.length) return 1;
            return Math.max(1, ...this.trend.map(t => t.count));
        },
        init() {
            this.interval = setInterval(() => this.refresh(), 60000);
        },
        fmt(n) {
            return Number(n).toLocaleString('id-ID');
        },
        switchType(type) {
            this.activeType = type;
            this.activeFacultyCategory = '';
            this.refresh();
        },
        switchFaculty(catId) {
            this.activeFacultyCategory = catId;
            this.refresh();
        },
        async refresh() {
            this.loading = true;
            try {
                let url = '{{ route("admin.analytics.data") }}?fresh=1&type=' + this.activeType;
                if (this.activeFacultyCategory) {
                    url += '&faculty_category=' + this.activeFacultyCategory;
                }
                const res = await fetch(url);
                const json = await res.json();
                if (json.ok) {
                    this.tallies = json.tallies;
                    this.trend = json.trend;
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
