<style>
    #rekon-table-body.bulk-split-active tr {
        cursor: pointer;
    }
</style>

<div class="bg-white p-6 rounded-lg shadow-md">
    <div class="mb-6">
        <div class="mb-4">
            <h2 class="text-2xl font-bold text-gray-800">Rekonsiliasi Laporan</h2>
            <p class="text-gray-600">Impor data RC, lalu input nominal transaksi jika diperlukan.</p>
        </div>
        
        <div id="main-controls" class="flex gap-2">
            <button id="bulkSplitBtn" class="px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700 flex items-center justify-center shadow-md">
                <i class="fas fa-tasks mr-2"></i> Input Masal
            </button>
            <button id="importRCBtn" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center justify-center shadow-md">
                <i class="fas fa-file-import mr-2"></i> Impor RC
            </button>
            <button id="deleteRCBtn" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 flex items-center justify-center shadow-md">
                <i class="fas fa-trash-alt mr-2"></i> Hapus Data RC
            </button>
        </div>
        
        <div id="bulk-split-controls" class="hidden flex flex-row flex-wrap items-center justify-between gap-4 w-full p-3 bg-blue-100 rounded-lg">
            <div class="text-blue-800 text-sm font-medium">
                Mode Input Masal Aktif. Pilih transaksi yang akan diinput. Terpilih: <strong id="bulkSplitCount" class="text-lg">0</strong>
            </div>
            <div class="flex gap-2 flex-shrink-0">
                <button id="cancelBulkSplitBtn" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 flex items-center justify-center shadow-md">
                    <i class="fas fa-times mr-2"></i> Batal
                </button>
                <button id="processBulkSplitBtn" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 flex items-center justify-center shadow-md" disabled>
                    Lanjut Input <i class="fas fa-arrow-right ml-2"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-700">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-white uppercase rekon-checkbox-cell hidden">
                        <input type="checkbox" id="rekon-check-all" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Tgl Posting</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Tgl Valuta</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Keterangan</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase">Kredit (Rp)</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-white uppercase rekon-action-cell">Aksi</th>
                </tr>
            </thead>
            <tbody id="rekon-table-body" class="bg-white divide-y divide-gray-200"></tbody>
        </table>
    </div>
</div>

<div class="fixed bottom-5 right-5 z-40">
    <button id="rekon-fab" class="w-16 h-16 bg-blue-600 text-white rounded-full shadow-lg flex items-center justify-center transform transition-transform duration-300 hover:scale-110">
        <i id="rekon-fab-icon" class="fas fa-search fa-lg"></i>
    </button>

    <div id="rekon-controls-panel" class="absolute bottom-20 right-0 w-[450px] bg-white rounded-lg shadow-2xl border flex flex-col gap-4 transform transition-all duration-300 origin-bottom-right scale-95 opacity-0 pointer-events-none">
        <div class="p-4 border-b">
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3"><i class="fas fa-search text-gray-400"></i></span>
                <input type="text" id="rekonSearchInput" placeholder="Cari berdasarkan keterangan..." class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
        </div>

        <div class="px-4">
            <h4 class="font-semibold text-gray-700 mb-2">Filter Cepat</h4>
            <div class="grid grid-cols-3 gap-2" id="rekon-quick-filters">
                <button data-filter="no_skpd" class="filter-btn text-sm px-3 py-2 rounded-lg bg-gray-200 hover:bg-gray-300">Belum SKPD</button>
                <button data-filter="not_split" class="filter-btn text-sm px-3 py-2 rounded-lg bg-gray-200 hover:bg-gray-300">Belum Input</button>
                <button data-filter="no_rekening" class="filter-btn text-sm px-3 py-2 rounded-lg bg-gray-200 hover:bg-gray-300">Belum Rekening</button>
            </div>
        </div>

        <div class="px-4">
            <h4 class="font-semibold text-gray-700 mb-2">Filter Berdasarkan Tanggal Posting</h4>
            <div class="relative">
                <input type="text" id="rekon-date-range" class="block w-full p-2 pl-10 border border-gray-300 rounded-md text-sm" placeholder="Pilih rentang tanggal...">
                <i class="fas fa-calendar-alt absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                <button id="clear-date-filter" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-red-500 hidden">&times;</button>
            </div>
        </div>

        <div class="px-4">
            <h4 class="font-semibold text-gray-700 mb-2">Filter Berdasarkan SKPD</h4>
            <select id="rekon-skpd-filter" multiple placeholder="Pilih satu atau lebih SKPD..."></select>
        </div>


        <div class="p-4 bg-gray-50 rounded-b-lg flex justify-between items-center">
            <div class="text-sm text-gray-600">
                <p>Total Data: <strong id="rekon-total-records" class="font-mono">0</strong></p>
                <p>Total Kredit: <strong id="rekon-total-kredit" class="font-mono">Rp 0</strong></p>
            </div>
            <div id="rekon-pagination" class="flex items-center gap-2"></div>
        </div>
    </div>
</div>

<div id="importRCModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-gray-500 bg-opacity-75">
    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white rounded-lg shadow-xl sm:max-w-md sm:w-full mx-4">
            <form id="importRCForm" enctype="multipart/form-data">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl leading-6 font-medium text-gray-900">Impor Rekening Koran (RC)</h3>
                        <button type="button" id="closeImportRCModalBtn" class="text-gray-400 hover:text-gray-600 text-2xl">&times;</button>
                    </div>
                    <p class="text-sm text-gray-600 mb-4">Pilih file Excel. Sistem akan secara otomatis mencari header dan memproses data di bawahnya.</p>
                    <input type="file" id="import_rc_file" name="import_rc_file" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" accept=".xlsx, .csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                    <div id="importRCStatus" class="mt-4"></div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border px-4 py-2 bg-blue-600 text-base font-medium text-white sm:ml-3 sm:w-auto sm:text-sm">
                        <i class="fas fa-upload mr-2"></i> Unggah
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="splitModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-gray-500 bg-opacity-75">
    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white rounded-lg shadow-xl sm:max-w-3xl sm:w-full mx-4">
            <form id="splitForm">
                <input type="hidden" id="split-rekon-id" name="id_rekon_data">
                <div class="px-4 pt-5 pb-4 sm:p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl leading-6 font-medium text-gray-900">Input Transaksi</h3>
                        <button type="button" id="closeSplitModalBtn" class="text-gray-400 hover:text-gray-600 text-2xl">&times;</button>
                    </div>

                    <div class="bg-gray-50 p-4 rounded-lg mb-4 space-y-3">
                        <div>
                            <p class="text-sm text-gray-600">Keterangan Asli:</p>
                            <p class="font-semibold text-gray-800 cursor-pointer" id="split-original-keterangan" title="Klik untuk menyalin keterangan"></p>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Jumlah Asli:</span>
                            <span class="font-bold text-lg text-blue-600 cursor-pointer" id="split-original-amount" data-raw-amount="0" title="Klik untuk mengisi otomatis (jika 1 baris) atau menyalin (jika >1 baris)"></span>
                        </div>
                        <div>
                            <label for="split-skpd-selector" class="text-sm text-gray-600">Pilih SKPD:</label>
                            <select id="split-skpd-selector" placeholder="Cari kode atau nama SKPD..."></select>
                        </div>
                    </div>

                    <div class="space-y-3" id="split-rows-container">
                    </div>

                    <div class="mt-4">
                        <button type="button" id="addSplitRowBtn" class="w-full px-4 py-2 border-2 border-dashed border-gray-300 rounded-lg text-gray-500 hover:bg-gray-100 hover:border-gray-400">
                            <i class="fas fa-plus mr-2"></i> Tambah Baris Input
                        </button>
                    </div>

                    <div class="bg-blue-50 p-4 rounded-lg mt-4 text-right">
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-600">Total Diinput:</span>
                            <span class="font-bold text-lg text-gray-800" id="split-total">Rp 0</span>
                        </div>
                        <div class="flex justify-between items-center mt-1">
                            <span class="text-sm font-medium text-gray-600">Sisa:</span>
                            <span class="font-bold text-lg" id="split-remaining">Rp 0</span>
                        </div>
                    </div>
                </div>

                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" id="saveSplitBtn" class="w-full inline-flex justify-center rounded-md border px-4 py-2 bg-blue-600 text-base font-medium text-white sm:ml-3 sm:w-auto sm:text-sm" disabled>
                        Simpan Inputan
                    </button>
                    <button type="button" id="cancelSplitBtn" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 bg-white text-base font-medium text-gray-700 sm:mt-0 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="bulkSplitModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-gray-500 bg-opacity-75">
    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white rounded-lg shadow-xl sm:max-w-xl sm:w-full mx-4">
            <form id="bulkSplitForm">
                <input type="hidden" id="selectedIdsInput" name="selected_ids">
                <div class="px-4 pt-5 pb-4 sm:p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl leading-6 font-medium text-gray-900">Input Transaksi Masal</h3>
                        <button type="button" id="closeBulkSplitModalBtn" class="text-gray-400 hover:text-gray-600 text-2xl">&times;</button>
                    </div>

                    <div class="bg-gray-50 p-4 rounded-lg mb-4">
                        <p id="bulkSplitSummary" class="text-center text-gray-700">Anda akan menginput <strong class="text-xl">0</strong> transaksi terpilih.</p>
                        <p class="text-center text-sm text-gray-500 mt-1">Setiap transaksi akan diinput 100% ke rekening dan SKPD di bawah ini.</p>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="bulk-split-skpd-selector" class="block text-sm font-medium text-gray-700">Pilih SKPD (Wajib)</label>
                            <select id="bulk-split-skpd-selector" placeholder="Cari kode atau nama SKPD..." required></select>
                        </div>
                        <div>
                            <label for="bulk-split-rekening-selector" class="block text-sm font-medium text-gray-700">Pilih Rekening (Wajib)</label>
                            <select id="bulk-split-rekening-selector" placeholder="Cari kode atau nama rekening..." required></select>
                        </div>
                    </div>
                </div>

                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" id="saveBulkSplitBtn" class="w-full inline-flex justify-center rounded-md border px-4 py-2 bg-blue-600 text-base font-medium text-white sm:ml-3 sm:w-auto sm:text-sm">
                        Simpan Input Masal
                    </button>
                    <button type="button" id="cancelBulkSplitModalBtn" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 bg-white text-base font-medium text-gray-700 sm:mt-0 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>