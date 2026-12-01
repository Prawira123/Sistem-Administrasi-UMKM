{{--
    Stok opname satu langkah (FITUR_OPNAME_APPROVAL=false), khusus Administrator.
    Isi stok fisik lalu simpan: opname langsung final dan stok disesuaikan lewat kartu stok.
    Setiap baris punya state Alpine kecil { sistem, fisik } seperti halaman edit draft.
--}}
<x-layouts::app title="Stok Opname">
    <x-page-header title="Stok Opname"
        subtitle="Hitung stok fisik di rak lalu isi di bawah. Saat disimpan, stok langsung disesuaikan dan tercatat di kartu stok." />

    <x-filter-bar tombol="Tampilkan" :reset="false">
        <x-select name="kategori" :options="$daftarKategori" :selected="$idKategori" placeholder="Semua barang aktif" class="w-48" />
    </x-filter-bar>

    @error('opname')
        <x-alert type="error">{{ $message }}</x-alert>
    @enderror
    @error('hitung')
        <x-alert type="error">{{ $message }}</x-alert>
    @enderror
    @error('id_kategori')
        <x-alert type="error">{{ $message }}</x-alert>
    @enderror

    @if ($barang->isEmpty())
        <x-card>
            <x-empty-state icon="clipboard-check" title="Tidak ada barang aktif" description="Tidak ada barang aktif untuk dihitung pada pilihan ini." />
        </x-card>
    @else
        <datalist id="saran-keterangan">
            @foreach ($saranKeterangan as $saran)
                <option value="{{ $saran }}">
            @endforeach
        </datalist>

        <form method="POST" action="{{ route('stok-opname.store') }}">
            @csrf
            @if ($idKategori)
                <input type="hidden" name="id_kategori" value="{{ $idKategori }}">
            @endif

            <x-card :padding="false">
                <x-table :headers="['Kode', 'Nama Barang', 'Stok Sistem', 'Stok Fisik', 'Selisih', 'Keterangan Selisih']" :kanan="['Stok Sistem', 'Selisih']" :polos="true">
                    @foreach ($barang as $b)
                        @php
                            $fisik = old("hitung.{$b->id_barang}.stok_fisik", $b->stok);
                        @endphp
                        <tr x-data="{
                                sistem: {{ $b->stok }},
                                fisik: @js((string) $fisik),
                                selisih() { const n = parseInt(this.fisik, 10); return isNaN(n) ? 0 : n - this.sistem; },
                            }"
                            x-bind:class="selisih() !== 0 ? 'bg-warning-50' : ''">
                            <td class="font-mono text-xs whitespace-nowrap">{{ $b->kode_barang }}</td>
                            <td class="font-medium text-gray-900">{{ $b->nama_barang }}</td>
                            <td class="text-right whitespace-nowrap">{{ $b->stok }} {{ $b->satuan }}</td>
                            <td class="w-32">
                                <x-input type="number" min="0" step="1" required :name="'hitung['.$b->id_barang.'][stok_fisik]'"
                                    :id="'fisik-'.$b->id_barang" :value="$fisik" x-model="fisik" class="text-right" />
                                @error('hitung.'.$b->id_barang.'.stok_fisik')
                                    <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                                @enderror
                            </td>
                            <td class="text-right font-semibold whitespace-nowrap"
                                x-bind:class="selisih() < 0 ? 'text-danger-700' : (selisih() > 0 ? 'text-success-700' : 'text-gray-400')"
                                x-text="(selisih() > 0 ? '+' : '') + selisih()">0</td>
                            <td class="min-w-56">
                                <x-input :name="'hitung['.$b->id_barang.'][keterangan]'" :id="'keterangan-'.$b->id_barang"
                                    :value="old('hitung.'.$b->id_barang.'.keterangan')" maxlength="255" list="saran-keterangan"
                                    placeholder="Rusak / hilang / kedaluwarsa / salah catat" x-bind:required="selisih() !== 0" />
                                @error('hitung.'.$b->id_barang.'.keterangan')
                                    <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                                @enderror
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <x-slot:footer>
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div class="w-full max-w-md">
                            <x-label for="keterangan" value="Keterangan opname (opsional)" />
                            <x-input name="keterangan" :value="old('keterangan')" maxlength="255" class="mt-1"
                                placeholder="Mis. opname akhir bulan rak minuman" />
                        </div>
                        <div class="flex gap-2">
                            <x-button variant="secondary" :href="route('stok-opname.index')">Batal</x-button>
                            <x-button icon="check-circle">Simpan Stok Opname</x-button>
                        </div>
                    </div>
                    <p class="mt-3 text-sm text-gray-500">Selisih = stok fisik − stok sistem. Keterangan wajib untuk baris yang berselisih.</p>
                </x-slot:footer>
            </x-card>
        </form>
    @endif
</x-layouts::app>
