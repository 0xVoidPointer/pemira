{{-- Shared form partial for Create/Edit Departemen --}}
@php $d = $departemen ?? null; @endphp

@if($errors->any())
    <div class="p-4 bg-red-50 border border-red-200 rounded-xl">
        <ul class="list-disc list-inside text-sm text-red-600 space-y-1">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
    <div>
        <label for="faculty_code" class="block text-sm font-medium text-gray-700 mb-1.5">Fakultas <span class="text-red-500">*</span></label>
        <select id="faculty_code" name="faculty_code" required
                class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white">
            <option value="">Pilih Fakultas</option>
            @foreach($fakultas as $f)
                <option value="{{ $f->code }}" {{ old('faculty_code', $d?->faculty_code) === $f->code ? 'selected' : '' }}>
                    {{ $f->name }} ({{ $f->code }})
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="name" class="block text-sm font-medium text-gray-700 mb-1.5">Nama Departemen <span class="text-red-500">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $d?->name) }}" required
               class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow"
               placeholder="Teknik Informatika">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1.5">Status</label>
        <label class="inline-flex items-center gap-2 cursor-pointer">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $d?->is_active ?? true) ? 'checked' : '' }}
                   class="w-5 h-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
            <span class="text-sm text-gray-600">Aktif</span>
        </label>
    </div>
</div>
