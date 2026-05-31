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
        {{-- Pendaftaran --}}
        <div class="p-4 bg-blue-50/50 border border-blue-100 rounded-xl">
            <p class="text-xs font-semibold text-blue-700 uppercase tracking-wider mb-3">📋 Tahap 1: Pendaftaran</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="reg_start" class="block text-sm font-medium text-gray-700 mb-1.5">Mulai</label>
                    <input type="datetime-local" id="reg_start" name="schedule[registration_start_at]"
                           value="{{ old('schedule.registration_start_at', $s?->registration_start_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
                </div>
                <div>
                    <label for="reg_end" class="block text-sm font-medium text-gray-700 mb-1.5">Selesai</label>
                    <input type="datetime-local" id="reg_end" name="schedule[registration_end_at]"
                           value="{{ old('schedule.registration_end_at', $s?->registration_end_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
                </div>
            </div>
        </div>

        {{-- Verifikasi --}}
        <div class="p-4 bg-amber-50/50 border border-amber-100 rounded-xl">
            <p class="text-xs font-semibold text-amber-700 uppercase tracking-wider mb-3">🔍 Tahap 2: Verifikasi</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="verif_start" class="block text-sm font-medium text-gray-700 mb-1.5">Mulai</label>
                    <input type="datetime-local" id="verif_start" name="schedule[verification_start_at]"
                           value="{{ old('schedule.verification_start_at', $s?->verification_start_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
                </div>
                <div>
                    <label for="verif_end" class="block text-sm font-medium text-gray-700 mb-1.5">Selesai</label>
                    <input type="datetime-local" id="verif_end" name="schedule[verification_end_at]"
                           value="{{ old('schedule.verification_end_at', $s?->verification_end_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
                </div>
            </div>
        </div>

        {{-- Kampanye --}}
        <div class="p-4 bg-purple-50/50 border border-purple-100 rounded-xl">
            <p class="text-xs font-semibold text-purple-700 uppercase tracking-wider mb-3">📢 Tahap 3: Kampanye</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="camp_start" class="block text-sm font-medium text-gray-700 mb-1.5">Mulai</label>
                    <input type="datetime-local" id="camp_start" name="schedule[campaign_start_at]"
                           value="{{ old('schedule.campaign_start_at', $s?->campaign_start_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
                </div>
                <div>
                    <label for="camp_end" class="block text-sm font-medium text-gray-700 mb-1.5">Selesai</label>
                    <input type="datetime-local" id="camp_end" name="schedule[campaign_end_at]"
                           value="{{ old('schedule.campaign_end_at', $s?->campaign_end_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
                </div>
            </div>
        </div>

        {{-- Pemungutan Suara --}}
        <div class="p-4 bg-emerald-50/50 border border-emerald-100 rounded-xl">
            <p class="text-xs font-semibold text-emerald-700 uppercase tracking-wider mb-3">🗳️ Tahap 4: Pemungutan Suara</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="vote_start" class="block text-sm font-medium text-gray-700 mb-1.5">Mulai</label>
                    <input type="datetime-local" id="vote_start" name="schedule[voting_start_at]"
                           value="{{ old('schedule.voting_start_at', $s?->voting_start_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
                </div>
                <div>
                    <label for="vote_end" class="block text-sm font-medium text-gray-700 mb-1.5">Selesai</label>
                    <input type="datetime-local" id="vote_end" name="schedule[voting_end_at]"
                           value="{{ old('schedule.voting_end_at', $s?->voting_end_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
                </div>
            </div>
        </div>
    </div>
</div>
