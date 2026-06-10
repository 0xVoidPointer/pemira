@extends('layouts.admin')

@section('title', 'Identitas Calon')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Identitas Calon / Paslon</h1>
            @if($allPeriods->isNotEmpty())
                <form action="{{ route('admin.calon.index') }}" method="GET" class="mt-2 flex items-center gap-2">
                    <label for="period-selector" class="text-sm text-gray-500 font-medium">Periode:</label>
                    <select id="period-selector" name="period" onchange="this.form.submit()" class="px-3 py-1.5 border border-gray-300 rounded-xl text-sm font-semibold focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white text-gray-700 cursor-pointer transition-all duration-200">
                        @foreach($allPeriods as $p)
                            <option value="{{ $p->id }}" {{ $selectedPeriod && $selectedPeriod->id === $p->id ? 'selected' : '' }}>
                                {{ $p->name }} ({{ $p->year }}) — {{ $p->status->value }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @else
                <p class="text-sm text-amber-600 mt-1">Tidak ada periode saat ini</p>
            @endif
        </div>
        @if($isEditable)
            <a href="{{ route('admin.calon.create', ['period' => $selectedPeriod->id]) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white text-sm font-semibold rounded-xl shadow-lg shadow-indigo-500/20 hover:shadow-indigo-500/30 transition-all duration-300">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                </svg>
                Tambah Paslon
            </a>
        @endif
    </div>

    @if($allPeriods->isEmpty())
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-6">
            <div class="flex items-center gap-3">
                <div class="flex-shrink-0 w-10 h-10 bg-amber-100 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-amber-800">Tidak Ada Periode</h3>
                    <p class="text-xs text-amber-600">Buat periode pemilihan terlebih dahulu untuk mengelola data calon.</p>
                </div>
            </div>
        </div>
    @else
        @if(!$isEditable && $selectedPeriod)
            <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4">
                <div class="flex items-center gap-3">
                    <div class="flex-shrink-0 w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                        <svg class="w-4 h-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 111.063.852l-.708 2.836a.75.75 0 001.063.852l.041-.028M12 9h.008v.008H12V9zm9 3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs text-blue-700 font-medium">
                            Data calon tidak dapat ditambah, diubah, atau dihapus karena periode telah masuk tahapan <strong class="uppercase">{{ $selectedPeriod->status->value }}</strong>.
                        </p>
                    </div>
                </div>
            </div>
        @endif
        @if($categories->isNotEmpty())
            <div class="border-b border-gray-200">
                <nav class="flex gap-1 overflow-x-auto px-1 -mb-px" aria-label="Kategori">
                    @foreach($categories as $category)
                        <a href="{{ route('admin.calon.index', ['period' => $selectedPeriod->id, 'category' => $category->id]) }}"
                           class="shrink-0 px-4 py-2.5 text-sm font-medium rounded-t-lg border-b-2 transition-colors whitespace-nowrap
                               {{ $activeCategory && $activeCategory->id === $category->id
                                   ? 'border-indigo-600 text-indigo-600 bg-indigo-50/50'
                                   : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                            {{ $category->title }}
                        </a>
                    @endforeach
                </nav>
            </div>
        @endif

        @if($isEmptyBoxActive)
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4">
                <div class="flex items-center gap-3">
                    <div class="flex-shrink-0 w-8 h-8 bg-amber-100 rounded-lg flex items-center justify-center">
                        <svg class="w-4 h-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs text-amber-700 font-medium">
                            <strong>Kotak Kosong aktif</strong> karena hanya terdapat 1 paslon. Kotak Kosong akan muncul di ballot pemilih.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <!-- Table -->
        <div class="bg-white rounded-2xl border border-gray-200/60 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50/80 border-b border-gray-200">
                            <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">No. Urut</th>
                            <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Anggota Paslon</th>
                            <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Visi</th>
                            <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($calons as $c)
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl text-white font-bold text-lg shadow-md">
                                        {{ $c->number }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="space-y-1">
                                        @forelse($c->members as $m)
                                            <div class="flex items-center gap-2">
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold uppercase
                                                    {{ $m->role->value === 'KETUA' ? 'bg-indigo-100 text-indigo-700' : 'bg-purple-100 text-purple-700' }}">
                                                    {{ $m->role->value }}
                                                </span>
                                                <span class="text-sm text-gray-800">{{ $m->name ?? '-' }}</span>
                                                <span class="text-xs text-gray-400">({{ $m->nim ?? '-' }})</span>
                                            </div>
                                        @empty
                                            <span class="text-xs text-gray-400 italic">Belum ada anggota</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-gray-600 text-xs max-w-xs truncate">{{ Str::limit($c->vision, 80) }}</td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        @if($isEditable)
                                            <a href="{{ route('admin.calon.edit', [$c, 'period' => $selectedPeriod->id]) }}"
                                               class="p-2 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-all" title="Edit">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/>
                                                </svg>
                                            </a>
                                            <form action="{{ route('admin.calon.destroy', $c) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus paslon ini?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-all" title="Hapus">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        @else
                                            <span class="p-2 text-gray-300 cursor-not-allowed rounded-lg inline-block" title="Tidak dapat diedit karena periode berstatus {{ $selectedPeriod->status->value }}">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/>
                                                </svg>
                                            </span>
                                            <span class="p-2 text-gray-300 cursor-not-allowed rounded-lg inline-block" title="Tidak dapat diedit karena periode berstatus {{ $selectedPeriod->status->value }}">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                                </svg>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-gray-400">
                                    <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
                                    </svg>
                                    <p class="font-medium">Belum ada data calon/paslon</p>
                                    <p class="text-xs mt-1">Klik tombol "Tambah Paslon" untuk menambahkan calon baru</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($calons instanceof \Illuminate\Pagination\LengthAwarePaginator && $calons->hasPages())
                <div class="px-6 py-4 border-t border-gray-100">
                    {{ $calons->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
