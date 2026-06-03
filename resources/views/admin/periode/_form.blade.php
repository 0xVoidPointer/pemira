{{-- Shared form partial for Create/Edit Periode + Election Schedule --}}
@php $p = $periode ?? null; $s = $p?->schedule; @endphp

{{-- Validation Errors --}}
@if($errors->any())
    <div class="p-4 bg-red-50 border border-red-200 rounded-xl">
        <ul class="list-disc list-inside text-sm text-red-600 space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Section: Informasi Periode --}}
<div class="mb-6">
    <h3 class="text-sm font-semibold text-gray-800 uppercase tracking-wider mb-4 flex items-center gap-2">
        <span class="w-1.5 h-5 bg-indigo-500 rounded-full"></span>
        Informasi Periode
    </h3>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="sm:col-span-2">
            <label for="name" class="block text-sm font-medium text-gray-700 mb-1.5">Nama Periode <span class="text-red-500">*</span></label>
            <input type="text" id="name" name="name" value="{{ old('name', $p?->name) }}" required
                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow"
                   placeholder="Pemira 2026">
        </div>

        <div>
            <label for="year" class="block text-sm font-medium text-gray-700 mb-1.5">Tahun <span class="text-red-500">*</span></label>
            <input type="number" id="year" name="year" value="{{ old('year', $p?->year ?? date('Y')) }}" required min="2020" max="2099"
                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
        </div>

        <div>
            <label for="status" class="block text-sm font-medium text-gray-700 mb-1.5">Status <span class="text-red-500">*</span></label>
            <select id="status" name="status" required
                    class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow bg-white">
                <option value="DRAFT" {{ old('status', $p?->status?->value) === 'DRAFT' ? 'selected' : '' }}>Draft</option>
                <option value="AKTIF" {{ old('status', $p?->status?->value) === 'AKTIF' ? 'selected' : '' }}>Aktif</option>
                <option value="DONE" {{ old('status', $p?->status?->value) === 'DONE' ? 'selected' : '' }}>Selesai</option>
            </select>
            <p class="text-xs text-gray-400 mt-1">⚠️ Hanya satu periode yang boleh berstatus "Aktif"</p>
        </div>
    </div>
</div>

{{-- Section: Jadwal Pemilihan (Election Schedule) --}}
<div>
    <h3 class="text-sm font-semibold text-gray-800 uppercase tracking-wider mb-4 flex items-center gap-2">
        <span class="w-1.5 h-5 bg-purple-500 rounded-full"></span>
        Jadwal Pemilihan
    </h3>
    <div class="space-y-5">
        {{-- Pemungutan Suara --}}
        <div class="p-4 bg-emerald-50/50 border border-emerald-100 rounded-xl">
            <p class="text-xs font-semibold text-emerald-700 uppercase tracking-wider mb-3">🗳️ Pemungutan Suara</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="vote_start" class="block text-sm font-medium text-gray-700 mb-1.5">Mulai</label>
                    <input type="datetime-local" id="vote_start" name="schedule[vote_start_at]"
                           value="{{ old('schedule.vote_start_at', $s?->vote_start_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
                </div>
                <div>
                    <label for="vote_end" class="block text-sm font-medium text-gray-700 mb-1.5">Selesai</label>
                    <input type="datetime-local" id="vote_end" name="schedule[vote_end_at]"
                           value="{{ old('schedule.vote_end_at', $s?->vote_end_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
                </div>
            </div>
        </div>
    </div>
</div>
