{{-- Shared form partial for Create/Edit Calon with dynamic members --}}
@php $c = $calon ?? null; @endphp

@if($errors->any())
    <div class="p-4 bg-red-50 border border-red-200 rounded-xl">
        <ul class="list-disc list-inside text-sm text-red-600 space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

{{-- Section: Data Paslon --}}
<div class="mb-6">
    <h3 class="text-sm font-semibold text-gray-800 uppercase tracking-wider mb-4 flex items-center gap-2">
        <span class="w-1.5 h-5 bg-indigo-500 rounded-full"></span>
        Data Paslon
    </h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label for="category_id" class="block text-sm font-medium text-gray-700 mb-1.5">Kategori Pemilihan <span class="text-red-500">*</span></label>
            <select id="category_id" name="category_id" required class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                <option value="">Pilih Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ old('category_id', $c?->category_id) === $cat->id ? 'selected' : '' }}>
                        {{ $cat->title }} ({{ $cat->scope_faculty_code ? \App\Models\Faculty::find($cat->scope_faculty_code)?->name ?? $cat->scope_faculty_code : 'Universitas' }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="number" class="block text-sm font-medium text-gray-700 mb-1.5">Nomor Urut <span class="text-red-500">*</span></label>
            <input type="number" id="number" name="number" value="{{ old('number', $c?->number) }}" required min="1"
                   class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow">
        </div>

        <div class="sm:col-span-2">
            <label for="photo" class="block text-sm font-medium text-gray-700 mb-1.5">Foto Paslon (Umum)</label>
            @if($c?->photo_url)
                <div class="mb-3">
                    <img src="{{ asset('storage/' . $c->photo_url) }}" alt="Current photo" class="w-24 h-24 rounded-xl object-cover border-2 border-gray-100">
                </div>
            @endif
            <input type="file" id="photo" name="photo" accept="image/*"
                   class="w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-colors">
            <p class="text-xs text-gray-400 mt-1">Format: JPG, PNG. Maks: 2MB</p>
        </div>

        <div>
            <label for="photo_portrait" class="block text-sm font-medium text-gray-700 mb-1.5">Foto Portrait <span class="text-gray-400 font-normal">(9:16)</span></label>
            @if($c?->photo_url_portrait)
                <div class="mb-3">
                    <img src="{{ asset('storage/' . $c->photo_url_portrait) }}" alt="Current portrait photo" class="w-16 h-28 rounded-xl object-cover border-2 border-gray-100">
                </div>
            @endif
            <input type="file" id="photo_portrait" name="photo_portrait" accept="image/*"
                   class="w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-colors">
            <p class="text-xs text-gray-400 mt-1">Rasio 9:16 (portrait). Format: JPG, PNG. Maks: 2MB</p>
        </div>

        <div>
            <label for="photo_landscape" class="block text-sm font-medium text-gray-700 mb-1.5">Foto Landscape <span class="text-gray-400 font-normal">(16:9)</span></label>
            @if($c?->photo_url_landscape)
                <div class="mb-3">
                    <img src="{{ asset('storage/' . $c->photo_url_landscape) }}" alt="Current landscape photo" class="w-36 h-20 rounded-xl object-cover border-2 border-gray-100">
                </div>
            @endif
            <input type="file" id="photo_landscape" name="photo_landscape" accept="image/*"
                   class="w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-colors">
            <p class="text-xs text-gray-400 mt-1">Rasio 16:9 (landscape). Format: JPG, PNG. Maks: 2MB</p>
        </div>

        <div class="sm:col-span-2">
            <label for="vision" class="block text-sm font-medium text-gray-700 mb-1.5">Visi <span class="text-red-500">*</span></label>
            <textarea id="vision" name="vision" rows="4" required
                      class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow resize-none"
                      placeholder="Visi paslon...">{{ old('vision', $c?->vision) }}</textarea>
        </div>

        <div class="sm:col-span-2">
            <label for="mission" class="block text-sm font-medium text-gray-700 mb-1.5">Misi <span class="text-red-500">*</span></label>
            <textarea id="mission" name="mission" rows="6" required
                      class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow resize-none"
                      placeholder="Misi paslon (bisa berupa poin-poin)...">{{ old('mission', $c?->mission) }}</textarea>
        </div>
    </div>
</div>

{{-- Section: Anggota Paslon (Dynamic) --}}
<div>
    <h3 class="text-sm font-semibold text-gray-800 uppercase tracking-wider mb-4 flex items-center gap-2">
        <span class="w-1.5 h-5 bg-purple-500 rounded-full"></span>
        Anggota Paslon
    </h3>
    <p class="text-xs text-gray-500 mb-4">Tambahkan minimal 1 anggota paslon (Ketua). Klik tombol di bawah untuk menambah anggota.</p>

    <div id="members-container" class="space-y-4">
        {{-- Existing members (edit mode) or old input --}}
        @php
            $members = old('members', []);
            if (empty($members) && $c) {
                $members = $c->members->map(fn($m) => [
                    'name' => $m->name,
                    'nim' => $m->nim,
                    'role' => $m->role->value ?? $m->role ?? '',
                ])->toArray();
            }
            if (empty($members)) {
                $members = [['name' => '', 'nim' => '', 'role' => 'KETUA']];
            }
        @endphp

        @foreach($members as $i => $member)
            <div class="member-row p-4 bg-gray-50 border border-gray-200 rounded-xl relative group" data-index="{{ $i }}">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Lengkap <span class="text-red-500">*</span></label>
                        <input type="text" name="members[{{ $i }}][name]" value="{{ $member['name'] ?? '' }}" required
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow"
                               placeholder="Nama lengkap">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">NIM <span class="text-red-500">*</span></label>
                        <input type="text" name="members[{{ $i }}][nim]" value="{{ $member['nim'] ?? '' }}" required maxlength="20"
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow"
                               placeholder="12345678">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Jabatan <span class="text-red-500">*</span></label>
                        <select name="members[{{ $i }}][role]" required
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                            <option value="KETUA" {{ ($member['role'] ?? '') === 'KETUA' ? 'selected' : '' }}>Ketua</option>
                            <option value="WAKIL" {{ ($member['role'] ?? '') === 'WAKIL' ? 'selected' : '' }}>Wakil Ketua</option>
                            <option value="INDIVIDUAL" {{ ($member['role'] ?? '') === 'INDIVIDUAL' ? 'selected' : '' }}>Individual</option>
                        </select>
                    </div>
                </div>
                @if($i > 0)
                    <button type="button" onclick="removeMember(this)"
                            class="absolute top-2 right-2 p-1.5 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-all opacity-0 group-hover:opacity-100">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                @endif
            </div>
        @endforeach
    </div>

    <button type="button" onclick="addMember()"
            class="mt-4 inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl transition-colors">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
        </svg>
        Tambah Anggota
    </button>
</div>

@push('scripts')
<script>
    let memberIndex = {{ count($members) }};

    function addMember() {
        const container = document.getElementById('members-container');
        const html = `
            <div class="member-row p-4 bg-gray-50 border border-gray-200 rounded-xl relative group" data-index="${memberIndex}">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Lengkap <span class="text-red-500">*</span></label>
                        <input type="text" name="members[${memberIndex}][name]" required
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow"
                               placeholder="Nama lengkap">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">NIM <span class="text-red-500">*</span></label>
                        <input type="text" name="members[${memberIndex}][nim]" required maxlength="20"
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-shadow"
                               placeholder="12345678">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Jabatan <span class="text-red-500">*</span></label>
                        <select name="members[${memberIndex}][role]" required
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                            <option value="KETUA">Ketua</option>
                            <option value="WAKIL" selected>Wakil Ketua</option>
                            <option value="INDIVIDUAL">Individual</option>
                        </select>
                    </div>
                </div>
                <button type="button" onclick="removeMember(this)"
                        class="absolute top-2 right-2 p-1.5 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-all opacity-0 group-hover:opacity-100">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
        memberIndex++;
    }

    function removeMember(btn) {
        const row = btn.closest('.member-row');
        row.style.transition = 'opacity 0.3s ease-out, transform 0.3s ease-out';
        row.style.opacity = '0';
        row.style.transform = 'translateX(20px)';
        setTimeout(() => row.remove(), 300);
    }
</script>
@endpush
