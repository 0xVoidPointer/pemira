{{-- Shared form partial for Create/Edit Periode + Election Schedules --}}
@php
    $p = $periode ?? null;
    $existingSchedules = collect($p?->schedules ?? [])->keyBy('scope_faculty_code');
@endphp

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
                <option value="VOTING" {{ old('status', $p?->status?->value) === 'VOTING' ? 'selected' : '' }}>Aktif</option>
                <option value="DONE" {{ old('status', $p?->status?->value) === 'DONE' ? 'selected' : '' }}>Selesai</option>
            </select>
            <p class="text-xs text-gray-400 mt-1">⚠️ Hanya satu periode yang boleh berstatus "Aktif"</p>
        </div>
    </div>
</div>

{{-- Section: Jadwal Voting per Fakultas --}}
<div>
    <h3 class="text-sm font-semibold text-gray-800 uppercase tracking-wider mb-1 flex items-center gap-2">
        <span class="w-1.5 h-5 bg-purple-500 rounded-full"></span>
        Jadwal Voting per Fakultas
    </h3>
    <p class="text-xs text-gray-400 mb-4">Semua fakultas aktif harus diisi sebelum periode dapat diaktifkan.</p>

    @if($faculties->isEmpty())
        <p class="text-sm text-gray-400 italic">Belum ada fakultas aktif.</p>
    @else
        <div class="overflow-x-auto rounded-xl border border-gray-200">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200">
                        <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider w-1/3">Fakultas</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Mulai Voting</th>
                        <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Selesai Voting</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($faculties as $faculty)
                        @php
                            $sched = $existingSchedules->get($faculty->code);
                            $oldStart = old("schedules.{$faculty->code}.vote_start_at", $sched?->vote_start_at?->format('Y-m-d\TH:i'));
                            $oldEnd   = old("schedules.{$faculty->code}.vote_end_at",   $sched?->vote_end_at?->format('Y-m-d\TH:i'));
                        @endphp
                        <tr class="hover:bg-gray-50/50">
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $faculty->name }}</td>
                            <td class="px-4 py-3">
                                <input type="datetime-local"
                                       name="schedules[{{ $faculty->code }}][vote_start_at]"
                                       value="{{ $oldStart }}"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
                            </td>
                            <td class="px-4 py-3">
                                <input type="datetime-local"
                                       name="schedules[{{ $faculty->code }}][vote_end_at]"
                                       value="{{ $oldEnd }}"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
