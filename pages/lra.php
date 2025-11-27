<div class="bg-white p-6 rounded-lg shadow-md">
    <div class="mb-4">
        <h2 class="text-2xl font-bold text-gray-800">Laporan Realisasi Anggaran (LRA)</h2>
        <p class="text-gray-600">Klik ikon <i class="fas fa-chevron-right text-xs text-blue-500"></i> untuk melihat rincian. Realisasi rekening postable bisa diubah langsung.</p>
    </div>

    <div class="sticky top-0 bg-white/95 backdrop-blur-sm py-4 z-20 mb-4">
        <div class="flex items-center justify-between gap-2">
            <div class="relative flex-grow">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3"><i class="fas fa-search text-gray-400"></i></span>
                <input type="text" id="lraSearchInput" placeholder="Cari kode atau uraian (hanya di data yang sudah tampil)..." class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
            <button id="showPenyesuaianBtn" class="px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 flex items-center justify-center shadow-md whitespace-nowrap" title="Lihat rekening yang disesuaikan manual">
                <i class="fas fa-list-alt mr-2"></i> Penyesuaian
            </button>
            <button id="saveLraBtn" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center justify-center shadow-md whitespace-nowrap">
                <i class="fas fa-save mr-2"></i> Simpan
            </button>
            <button id="exportLraPdfBtn" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 flex items-center justify-center shadow-md whitespace-nowrap" disabled>
                <i class="fas fa-file-pdf mr-2"></i> Ekspor
            </button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-700 sticky top-0 z-10">
                <tr>
                    <th rowspan="2" class="px-4 py-3 text-left text-xs font-medium text-white uppercase tracking-wider align-middle w-5/12">Kode & Uraian Rekening</th>
                    <th rowspan="2" class="px-4 py-3 text-right text-xs font-medium text-white uppercase tracking-wider align-middle">Anggaran (Rp)</th>
                    <th colspan="12" class="px-6 py-2 text-center text-xs font-medium text-white uppercase tracking-wider">Realisasi Per Bulan (Rp)</th>
                    <th rowspan="2" class="px-4 py-3 text-right text-xs font-medium text-white uppercase tracking-wider align-middle">Total Realisasi (Rp)</th>
                    <th rowspan="2" class="px-4 py-3 text-center text-xs font-medium text-white uppercase tracking-wider align-middle">%</th>
                </tr>
                <tr>
                    <th class="px-2 py-2 text-right text-xs font-medium text-white uppercase">Jan</th>
                    <th class="px-2 py-2 text-right text-xs font-medium text-white uppercase">Feb</th>
                    <th class="px-2 py-2 text-right text-xs font-medium text-white uppercase">Mar</th>
                    <th class="px-2 py-2 text-right text-xs font-medium text-white uppercase">Apr</th>
                    <th class="px-2 py-2 text-right text-xs font-medium text-white uppercase">Mei</th>
                    <th class="px-2 py-2 text-right text-xs font-medium text-white uppercase">Jun</th>
                    <th class="px-2 py-2 text-right text-xs font-medium text-white uppercase">Jul</th>
                    <th class="px-2 py-2 text-right text-xs font-medium text-white uppercase">Agu</th>
                    <th class="px-2 py-2 text-right text-xs font-medium text-white uppercase">Sep</th>
                    <th class="px-2 py-2 text-right text-xs font-medium text-white uppercase">Okt</th>
                    <th class="px-2 py-2 text-right text-xs font-medium text-white uppercase">Nov</th>
                    <th class="px-2 py-2 text-right text-xs font-medium text-white uppercase">Des</th>
                </tr>
            </thead>
            <tbody id="lra-table-body" class="bg-white divide-y divide-gray-200">
            </tbody>
        </table>
    </div>
</div>

<div id="penyesuaianModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-gray-500 bg-opacity-75">
    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white rounded-lg shadow-xl sm:max-w-2xl sm:w-full mx-4">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl leading-6 font-medium text-gray-900">Rekening Disesuaikan Manual (<span id="penyesuaianYear"></span>)</h3>
                    <button type="button" id="closePenyesuaianModalBtn" class="text-gray-400 hover:text-gray-600 text-2xl">&times;</button>
                </div>
                <p class="text-sm text-gray-600 mb-4">Klik pada salah satu rekening untuk mencarinya di tabel LRA.</p>
                <div id="penyesuaianListContainer" class="overflow-y-auto h-80 border rounded-lg p-2">
                </div>
            </div>
        </div>
    </div>
</div>