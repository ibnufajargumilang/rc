<div class="bg-white p-6 rounded-lg shadow-md">

    <div class="mb-6 flex flex-col md:flex-row justify-between items-center gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Analisis Pendapatan per Jenis Pajak</h2>
            <p class="text-gray-600">Visualisasi pendapatan berdasarkan jenis pajak (Contoh: Pajak Hotel).</p>
        </div>

        <div class="w-full md:w-64">
            <label for="analisis-pajak-filter" class="block text-sm font-medium text-gray-700">Filter Jenis Pajak</label>
            <select id="analisis-pajak-filter" placeholder="Pilih Jenis Pajak..."></select>
        </div>
    </div>

    <div class="mb-4 flex flex-col sm:flex-row justify-between items-center gap-4 p-4 bg-gray-50 rounded-lg border">

        <div id="groupByButtons" class="flex-shrink-0 flex gap-2 bg-gray-200 p-1 rounded-lg">
            <button data-group="bulanan" class="chart-group-btn px-4 py-2 text-sm font-medium text-gray-700 rounded-md hover:bg-white">Bulanan</button>
            <button data-group="mingguan" class="chart-group-btn px-4 py-2 text-sm font-medium text-gray-700 rounded-md hover:bg-white">Mingguan</button>
            <button data-group="harian" class="chart-group-btn px-4 py-2 text-sm font-medium text-gray-700 rounded-md hover:bg-white">Harian</button>
        </div>

        <div id="date-range-filter-container" class="hidden flex-grow flex flex-col sm:flex-row items-center gap-2 w-full sm:w-auto">
            <div class="relative w-full sm:w-72">
                <input type="text" id="analisis-date-range" class="block w-full p-2 pl-10 border border-gray-300 rounded-md text-sm" placeholder="Pilih rentang tanggal...">
                <i class="fas fa-calendar-alt absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
            </div>
            <button id="analisis-date-range-trigger" class="w-full sm:w-auto px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <i class="fas fa-filter mr-2"></i> Terapkan
            </button>
        </div>

    </div>

    <div class="relative w-full h-96">
        <div id="chart-loading-container" class="absolute inset-0 flex items-center justify-center bg-white/70 z-10">
            <div class="text-center">
                <i class="fas fa-spinner fa-spin text-4xl text-blue-500"></i>
                <p class="mt-2 text-gray-600">Memuat data grafik...</p>
            </div>
        </div>
        <div id="chart-container" class="relative w-full h-full hidden">
            <canvas id="pajakChart"></canvas>
        </div>
    </div>

</div>