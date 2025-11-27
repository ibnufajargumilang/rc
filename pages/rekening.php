<div class="flex flex-col sm:flex-row justify-between items-center mb-6 gap-4">
    <div class="flex gap-2">
        <button id="addRekeningBtn" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center justify-center shadow-md">
            <i class="fas fa-plus mr-2"></i> Tambah Rekening
        </button>
        <button id="importBtn" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 flex items-center justify-center shadow-md">
            <i class="fas fa-file-import mr-2"></i> Impor Rekening
        </button>
    </div>
</div>

<div class="overflow-x-auto bg-white rounded-lg shadow">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-700">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Kode Rekening</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Nama Rekening</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase">Anggaran</th>
                <th class="px-3 py-3 text-center text-xs font-medium text-white uppercase">Postable</th>
                <th class="px-6 py-3 text-center text-xs font-medium text-white uppercase">Aksi</th>
            </tr>
        </thead>
        <tbody id="rekening-table-body" class="bg-white divide-y divide-gray-200"></tbody>
    </table>
</div>

<div class="fixed bottom-5 right-5 z-40">
    <button id="rekening-fab" class="w-16 h-16 bg-blue-600 text-white rounded-full shadow-lg flex items-center justify-center transform transition-transform duration-300 hover:scale-110">
        <i id="rekening-fab-icon" class="fas fa-search fa-lg"></i>
    </button>

    <div id="rekening-controls-panel" class="absolute bottom-20 right-0 w-80 bg-white p-4 rounded-lg shadow-2xl border flex flex-col gap-4 transform transition-all duration-300 origin-bottom-right scale-95 opacity-0 pointer-events-none">
        <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3"><i class="fas fa-search text-gray-400"></i></span>
            <input type="text" id="searchInput" placeholder="Cari rekening..." class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
        </div>

        <div id="rekening-count-info" class="px-1 py-2 text-sm text-gray-600 text-center">
            Menampilkan <strong id="rekening-count-display" class="text-gray-900">0</strong> dari
            <strong id="rekening-count-total" class="text-gray-900">0</strong> total rekening.
        </div>

        <button id="sortBtn" class="w-full px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 flex items-center justify-center" title="Ubah Urutan">
            <i class="fas fa-sort-amount-down mr-2"></i>
            <span id="sortOrderText">ASC</span>
        </button>
    </div>
</div>

<div id="rekeningModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-gray-500 bg-opacity-75">
    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white rounded-lg shadow-xl sm:max-w-lg sm:w-full mx-4">
            <form id="rekeningForm">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6">
                    <h3 class="text-lg leading-6 font-medium text-gray-900" id="modalTitle"></h3>
                    <input type="hidden" id="original_kode_rekening" name="original_kode_rekening">
                    <div class="mt-4 grid grid-cols-1 gap-4">
                        <div>
                            <label for="kode_rekening" class="block text-sm font-medium text-gray-700">Kode Rekening</label>
                            <input type="text" id="kode_rekening" name="kode_rekening" required class="mt-1 block w-full border border-gray-300 rounded-md py-2 px-3">
                        </div>
                        <div>
                            <label for="nama_rekening" class="block text-sm font-medium text-gray-700">Nama Rekening</label>
                            <input type="text" id="nama_rekening" name="nama_rekening" required class="mt-1 block w-full border border-gray-300 rounded-md py-2 px-3">
                        </div>
                        <div>
                            <label for="parent_rekening" class="block text-sm font-medium text-gray-700">Rekening Induk (Parent)</label>
                            <input type="text" id="parent_rekening" name="parent_rekening" class="mt-1 block w-full border border-gray-300 rounded-md py-2 px-3">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Bisa di-transaksi? (Postable)</label>
                            <select id="is_postable" name="is_postable" class="mt-1 block w-full border border-gray-300 rounded-md py-2 px-3">
                                <option value="0">Tidak</option>
                                <option value="1">Ya</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border px-4 py-2 bg-blue-600 text-base font-medium text-white sm:ml-3 sm:w-auto sm:text-sm">Simpan</button>
                    <button type="button" id="closeModalBtn" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 bg-white text-base font-medium text-gray-700 sm:mt-0 sm:w-auto sm:text-sm">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="importModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-gray-500 bg-opacity-75">
    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white rounded-lg shadow-xl sm:max-w-4xl sm:w-full mx-4">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl leading-6 font-medium text-gray-900">Impor Rekening & Anggaran</h3>
                    <button type="button" id="closeImportModalBtn" class="text-gray-400 hover:text-gray-600 text-2xl">&times;</button>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div>
                        <form id="importForm" enctype="multipart/form-data">
                            <label for="import_file" class="block text-sm font-medium text-gray-700 mb-2">Pilih File (.xlsx, .csv)</label>
                            <input type="file" id="import_file" name="import_file" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel">
                            <button type="submit" class="w-full mt-4 py-2 px-4 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center justify-center">
                                <i class="fas fa-upload mr-2"></i> Unggah dan Proses
                            </button>
                        </form>
                        <div id="importStatus" class="mt-4"></div>
                    </div>
                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <h4 class="text-lg font-medium text-gray-800">Riwayat Impor</h4>
                            <button id="refreshHistoryBtn" class="text-gray-500 hover:text-blue-600" title="Segarkan Riwayat"><i class="fas fa-sync-alt"></i></button>
                        </div>
                        <div class="overflow-y-auto h-64 border rounded-lg">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50 sticky top-0">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">File & Tanggal</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="importHistoryBody" class="bg-white divide-y divide-gray-200"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>