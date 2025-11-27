<div class="bg-white p-6 rounded-lg shadow-md">
    <div class="flex flex-col sm:flex-row justify-between items-center mb-6 gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Manajemen Data SKPD</h2>
            <p class="text-gray-600">Tambah, ubah, atau hapus data SKPD.</p>
        </div>
        <div class="flex gap-2">
            <button id="addSkpdBtn" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center justify-center shadow-md">
                <i class="fas fa-plus mr-2"></i> Tambah SKPD
            </button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Kode SKPD</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Nama SKPD</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-white uppercase">Aksi</th>
                </tr>
            </thead>
            <tbody id="skpd-table-body" class="bg-white divide-y divide-gray-200"></tbody>
        </table>
    </div>
</div>

<div class="fixed bottom-5 right-5 z-40">
    <button id="skpd-fab" class="w-16 h-16 bg-blue-600 text-white rounded-full shadow-lg flex items-center justify-center transform transition-transform duration-300 hover:scale-110">
        <i id="skpd-fab-icon" class="fas fa-search fa-lg"></i>
    </button>

    <div id="skpd-controls-panel" class="absolute bottom-20 right-0 w-80 bg-white p-4 rounded-lg shadow-2xl border flex flex-col gap-4 transform transition-all duration-300 origin-bottom-right scale-95 opacity-0 pointer-events-none">
        <div class="relative flex-grow">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3"><i class="fas fa-search text-gray-400"></i></span>
            <input type="text" id="skpdSearchInput" placeholder="Cari SKPD..." class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
        </div>
    </div>
</div>


<div id="skpdModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-gray-500 bg-opacity-75">
    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white rounded-lg shadow-xl sm:max-w-lg sm:w-full mx-4">
            <form id="skpdForm">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6">
                    <h3 class="text-lg leading-6 font-medium text-gray-900" id="skpdModalTitle"></h3>
                    <div class="mt-4 grid grid-cols-1 gap-4">
                        <div>
                            <label for="kode_skpd" class="block text-sm font-medium text-gray-700">Kode SKPD</label>
                            <input type="text" id="kode_skpd" name="kode_skpd" required class="mt-1 block w-full border border-gray-300 rounded-md py-2 px-3">
                        </div>
                        <div>
                            <label for="nama_skpd" class="block text-sm font-medium text-gray-700">Nama SKPD</label>
                            <input type="text" id="nama_skpd" name="nama_skpd" required class="mt-1 block w-full border border-gray-300 rounded-md py-2 px-3">
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border px-4 py-2 bg-blue-600 text-base font-medium text-white sm:ml-3 sm:w-auto sm:text-sm">Simpan</button>
                    <button type="button" id="closeSkpdModalBtn" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 bg-white text-base font-medium text-gray-700 sm:mt-0 sm:w-auto sm:text-sm">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>