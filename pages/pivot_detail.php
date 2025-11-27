<div class="bg-white p-6 rounded-lg shadow-md">
    <div class="mb-6 flex justify-between items-start gap-4">
        <div>
            <h3 id="detail-title" class="text-xl font-bold text-gray-800">Memuat...</h3>
            <p id="detail-rekening-info" class="text-base text-gray-700"></p>
            <p id="detail-subtitle" class="text-sm text-gray-600 mt-1">Menghitung data...</p>
        </div>
        <button onclick="window.close();" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 flex items-center justify-center shadow-md w-auto flex-shrink-0">
            <i class="fas fa-times mr-2"></i> Tutup
        </button>
    </div>

    <div class="overflow-x-auto border rounded-lg">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-700 sticky top-0 z-10">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Tgl Posting</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Tgl Valuta</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Keterangan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Nama Rekening</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase">Jumlah (Rp)</th>
                </tr>
            </thead>
            <tbody id="detail-table-body" class="bg-white divide-y divide-gray-200">
                <tr>
                    <td colspan="5" class="p-8 text-center text-gray-500">
                        <i class="fas fa-spinner fa-spin text-4xl"></i>
                    </td>
                </tr>
            </tbody>
            <tfoot class="bg-gray-100">
                <tr>
                    <td colspan="4" class="px-6 py-3 text-right text-sm font-bold text-gray-900 uppercase">Grand Total</td>
                    <td id="detail-grand-total" class="px-6 py-3 text-right text-sm font-bold text-gray-900 font-mono">Rp 0</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="fixed bottom-5 right-5 z-40">
    <button id="pivot-detail-fab" class="w-16 h-16 bg-blue-600 text-white rounded-full shadow-lg flex items-center justify-center transform transition-transform duration-300 hover:scale-110">
        <i id="pivot-detail-fab-icon" class="fas fa-search fa-lg"></i>
    </button>

    <div id="pivot-detail-controls-panel" class="absolute bottom-20 right-0 w-[450px] bg-white rounded-lg shadow-2xl border flex flex-col gap-0 transform transition-all duration-300 origin-bottom-right scale-95 opacity-0 pointer-events-none">

        <div class="p-4 border-b text-sm text-gray-600">
            Menampilkan <strong id="detail-count-display" class="font-bold text-gray-900">0</strong> dari
            <strong id="detail-count-total" class="font-bold text-gray-900">0</strong> data.
        </div>

        <div class="p-4 border-b">
            <label for="detailSearchInput" class="block text-sm font-medium text-gray-700">Cari Keterangan / Rekening / Nominal</label>
            <div class="relative mt-1">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3"><i class="fas fa-search text-gray-400"></i></span>
                <input type="text" id="detailSearchInput" placeholder="Cari..." class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
        </div>

        <div class="px-4 py-3 border-b">
            <label for="detailDateRange" class="block text-sm font-medium text-gray-700">Filter Tgl Posting</label>
            <div class="relative mt-1">
                <input type="text" id="detailDateRange" class="block w-full p-2 pl-10 border border-gray-300 rounded-md text-sm" placeholder="Semua tanggal...">
                <i class="fas fa-calendar-alt absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                <button id="clearDetailDateFilter" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-red-500 hidden">&times;</button>
            </div>
        </div>

        <div class="px-4 py-3 border-b">
            <label for="detailRekeningFilter" class="block text-sm font-medium text-gray-700">Filter Nama Rekening</label>
            <select id="detailRekeningFilter" multiple placeholder="Semua rekening..."></select>
        </div>

        <div class="p-4 bg-gray-50 rounded-b-lg">
            <button id="exportDetailBtn" class="w-full px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 flex items-center justify-center shadow-md">
                <i class="fas fa-file-excel mr-2"></i> Ekspor ke XLSX
            </button>
        </div>
    </div>
</div>