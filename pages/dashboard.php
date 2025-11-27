<div id="dashboard-container">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

        <div class="bg-white p-6 rounded-xl shadow-lg flex items-center gap-4">
            <div class="bg-blue-100 text-blue-600 rounded-full w-12 h-12 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-wallet fa-lg"></i>
            </div>
            <div>
                <span id="anggaran-title" class="text-sm font-medium text-gray-500">Total Anggaran</span>
                <p id="total-anggaran" class="text-xl font-bold text-gray-800">
                    <i class="fas fa-spinner fa-spin text-gray-400"></i>
                </p>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-lg flex items-center gap-4">
            <div class="bg-green-100 text-green-600 rounded-full w-12 h-12 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-coins fa-lg"></i>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">Total Realisasi</span>
                <p id="total-realisasi" class="text-xl font-bold text-gray-800">
                    <i class="fas fa-spinner fa-spin text-gray-400"></i>
                </p>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-lg flex items-center gap-4">
            <div class="bg-purple-100 text-purple-600 rounded-full w-12 h-12 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-book fa-lg"></i>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500">Jumlah Rekening</span>
                <p id="jumlah-rekening" class="text-xl font-bold text-gray-800">
                    <i class="fas fa-spinner fa-spin text-gray-400"></i>
                </p>
            </div>
        </div>

    </div>

    <div class="mt-8 bg-white p-8 rounded-lg shadow-lg">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">Selamat Datang, <?php echo e($_SESSION['nama_lengkap'] ?? 'Pengguna'); ?>!</h2>
        <p class="text-gray-600">
            Anda dapat menavigasi ke modul yang berbeda menggunakan menu di sidebar kiri.
        </p>
    </div>
</div>

<div class="fixed bottom-5 right-5 z-40">
    <button id="dashboard-fab" class="w-16 h-16 bg-blue-600 text-white rounded-full shadow-lg flex items-center justify-center transform transition-transform duration-300 hover:scale-110">
        <i id="dashboard-fab-icon" class="fas fa-filter fa-lg"></i>
    </button>

    <div id="dashboard-controls-panel" class="absolute bottom-20 right-0 w-80 bg-white p-4 rounded-lg shadow-2xl border flex flex-col gap-2 transform transition-all duration-300 origin-bottom-right scale-95 opacity-0 pointer-events-none">
        <label for="anggaran-rekening-selector" class="text-sm font-medium text-gray-700 whitespace-nowrap">Filter Anggaran:</label>
        <select id="anggaran-rekening-selector" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2">
            <option value="">Semua Anggaran</option>
            <option value="4">Pendapatan (4)</option>
            <option value="5">Belanja (5)</option>
            <option value="6">Pembiayaan (6)</option>
        </select>
    </div>
</div>