<div class="bg-white p-6 rounded-lg shadow-md">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Pengelolaan Anggaran Tahun <span id="currentYearTitle"></span></h2>
        <p class="text-gray-600">Ubah nilai anggaran untuk rekening di bawah ini. Perubahan akan disimpan untuk tahun yang dipilih.</p>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase w-1/4">Kode Rekening</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase w-1/2">Nama Rekening</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase w-1/4">Jumlah Anggaran (Rp)</th>
                </tr>
            </thead>
            <tbody id="anggaran-table-body" class="bg-white divide-y divide-gray-200">
            </tbody>
        </table>
    </div>
</div>

<div class="fixed bottom-5 right-5 z-40">
    <button id="anggaran-fab" class="w-16 h-16 bg-blue-600 text-white rounded-full shadow-lg flex items-center justify-center transform transition-transform duration-300 hover:scale-110">
        <i id="anggaran-fab-icon" class="fas fa-search fa-lg"></i>
    </button>

    <div id="anggaran-controls-panel" class="absolute bottom-20 right-0 w-96 bg-white p-4 rounded-lg shadow-2xl border flex flex-col gap-4 transform transition-all duration-300 origin-bottom-right scale-95 opacity-0 pointer-events-none">
        <div class="relative flex-grow">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3"><i class="fas fa-search text-gray-400"></i></span>
            <input type="text" id="searchInputAnggaran" placeholder="Cari rekening..." class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
        </div>

        <div class="grid grid-cols-3 gap-2">
            <button id="resetAnggaranBtn" class="w-full px-2 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 flex items-center justify-center shadow-md text-sm" title="Kosongkan semua">
                <i class="fas fa-undo mr-1"></i> Reset
            </button>
            <button id="exportAnggaranBtn" class="w-full px-2 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 flex items-center justify-center shadow-md text-sm" title="Ekspor ke Excel">
                <i class="fas fa-file-excel mr-1"></i> Ekspor
            </button>
            <button id="saveAnggaranBtn" class="w-full px-2 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center justify-center shadow-md text-sm">
                <i class="fas fa-save mr-1"></i> Simpan
            </button>
        </div>
    </div>
</div>