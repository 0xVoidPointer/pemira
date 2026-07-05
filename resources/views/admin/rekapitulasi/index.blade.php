@extends('layouts.admin')
@section('title', 'Rekapitulasi')
@section('content')
<div class="space-y-6" x-data="rekapDashboard()">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Rekapitulasi</h1>
                <p class="text-sm text-gray-500 mt-1">Rekapitulasi hasil pemilihan</p>
            </div>
            @if($period && $periods->count() > 1)
                <select onchange="window.location.href='{{ route('admin.rekapitulasi.index') }}?period_id='+this.value"
                        class="text-sm border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ $period->id === $p->id ? 'selected' : '' }}>
                            {{ $p->name }}
                        </option>
                    @endforeach
                </select>
            @endif
        </div>
        <div class="flex items-center gap-3">
            @if($period)
                <a href="{{ route('admin.rekapitulasi.pdf', ['period_id' => $period->id]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-red-700 bg-red-50 rounded-lg hover:bg-red-100 transition">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z"/></svg>
                    Export PDF
                </a>
                <a href="{{ route('admin.rekapitulasi.csv', ['period_id' => $period->id]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-emerald-700 bg-emerald-50 rounded-lg hover:bg-emerald-100 transition">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    Export CSV
                </a>
            @endif
        </div>
    </div>

    @if(!$period)
        @if($periods->isEmpty())
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-6 text-center">
                <p class="text-amber-800 font-medium">Belum ada periode dengan status DONE.</p>
            </div>
        @else
            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Pilih Periode</h2>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($periods as $p)
                        <a href="{{ route('admin.rekapitulasi.index', ['period_id' => $p->id]) }}"
                           class="block p-4 rounded-xl border border-gray-200 hover:border-indigo-300 hover:bg-indigo-50 transition">
                            <p class="font-semibold text-gray-900">{{ $p->name }}</p>
                            <p class="text-xs text-gray-500 mt-1">{{ $p->status->value }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    @else
        {{-- Info Periode --}}
        <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">{{ $period->name }}</h2>
                    <p class="text-sm text-gray-500">Status: <span class="font-semibold text-indigo-600">{{ $period->status->value }}</span></p>
                </div>
                <div class="text-right text-sm text-gray-500">
                    <p>Total suara: <span class="font-bold text-gray-900">{{ collect($categories)->sum('total_votes') }}</span></p>
                </div>
            </div>
        </div>

        {{-- Type Tabs --}}
        <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-4">
            <div class="flex flex-wrap gap-2">
                <button @click="activeType = ''"
                        :class="activeType === '' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium transition">
                    Semua
                </button>
                @foreach($types->keys() as $t)
                    <button @click="activeType = '{{ $t }}'"
                            :class="activeType === '{{ $t }}' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium transition">
                        {{ match($t) { 'PRESIDENT' => 'Presiden', 'DPM' => 'DPM', 'FACULTY_GOVERNOR' => 'Gubernur Fakultas', default => $t } }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Categories --}}
        <template x-for="(cat, i) in filteredCategories" :key="cat.id">
            <div class="bg-white rounded-xl border border-gray-200/60 shadow-sm p-5">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-700" x-text="cat.type_label + ': ' + cat.title"></h3>
                        <p class="text-xs text-gray-400" x-show="cat.faculty" x-text="cat.faculty"></p>
                    </div>
                    <span class="text-xs text-gray-400" x-text="'Total: ' + fmt(cat.total_votes) + ' suara'"></span>
                </div>
                <div class="space-y-3">
                    <template x-for="c in cat.candidates" :key="c.number">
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
    @endif
</div>

@push('scripts')
<script>
function rekapDashboard() {
    return {
        activeType: '',
        categories: @json($categories),
        get filteredCategories() {
            if (!this.activeType) return this.categories;
            return this.categories.filter(c => c.type === this.activeType);
        },
        fmt(n) {
            return Number(n).toLocaleString('id-ID');
        },
    };
}
</script>
@endpush
@endsection