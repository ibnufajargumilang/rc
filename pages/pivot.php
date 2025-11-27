<div class="bg-white p-6 rounded-lg shadow-md">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Laporan Pivot Realisasi</h2>
        <p class="text-gray-600">Laporan ini mengambil data dari transaksi yang telah dipecah di halaman Rekonsiliasi. Klik pada nominal untuk melihat detail.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-6 gap-4 mb-4 p-4 rounded-lg bg-gray-50 border items-end">

        <div class="md:col-span-1">
            <label for="pivotJenis" class="block text-sm font-medium text-gray-700">Jenis Periode</label>
            <select id="pivotJenis" class="mt-1 block w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                <option value="tahunan" selected>Tahunan</option>
                <option value="semester">Semester</option>
                <option value="triwulan">Triwulan</option>
                <option value="bulanan">Bulanan</option>
                <option value="custom">Pilih Bulan</option>
            </select>
        </div>

        <div class="md:col-span-4">
            <div id="filter-tahunan">
                <label class="block text-sm font-medium text-gray-700">&nbsp;</label>
                <div class="h-[42px]"></div>
            </div>

            <div id="filter-bulanan" class="hidden">
                <label for="pivotBulan" class="block text-sm font-medium text-gray-700">Pilih Bulan</label>
                <select id="pivotBulan" class="mt-1 block w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    <option value="1">Januari</option>
                    <option value="2">Februari</option>
                    <option value="3">Maret</option>
                    <option value="4">April</option>
                    <option value="5">Mei</option>
                    <option value="6">Juni</option>
                    <option value="7">Juli</option>
                    <option value="8">Agustus</option>
                    <option value="9">September</option>
                    <option value="10">Oktober</option>
                    <option value="11">November</option>
                    <option value="12">Desember</option>
                </select>
            </div>

            <div id="filter-triwulan" class="hidden">
                <label for="pivotTriwulan" class="block text-sm font-medium text-gray-700">Pilih Triwulan</label>
                <select id="pivotTriwulan" class="mt-1 block w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    <option value="1">Triwulan I (Jan-Mar)</option>
                    <option value="2">Triwulan II (Apr-Jun)</option>
                    <option value="3">Triwulan III (Jul-Sep)</option>
                    <option value="4">Triwulan IV (Okt-Des)</option>
                </select>
            </div>

            <div id="filter-semester" class="hidden">
                <label for="pivotSemester" class="block text-sm font-medium text-gray-700">Pilih Semester</label>
                <select id="pivotSemester" class="mt-1 block w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    <option value="1">Semester I (Jan-Jun)</option>
                    <option value="2">Semester II (Jul-Des)</option>
                </select>
            </div>

            <div id="filter-custom" class="hidden">
                <label for="pivotCustom" class="block text-sm font-medium text-gray-700">Pilih Bulan (Custom)</label>
                <select id="pivotCustom" multiple placeholder="Pilih satu atau lebih bulan..."></select>
            </div>
        </div>

        <div class="md:col-span-1">
            <button id="terapkanFilterPivot" class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center justify-center shadow-md">
                <i class="fas fa-filter mr-2"></i> Terapkan
            </button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">SKPD / Rekening</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-white uppercase">Jumlah (Rp)</th>
                </tr>
            </thead>
            <tbody id="pivot-table-body" class="bg-white divide-y divide-gray-200">
                <tr>
                    <td colspan="2" class="p-8 text-center text-gray-500">
                        <i class="fas fa-spinner fa-spin text-4xl"></i>
                    </td>
                </tr>
            </tbody>
            <tfoot class="bg-gray-100">
                <tr>
                    <td class="px-6 py-3 text-right text-sm font-bold text-gray-900 uppercase">Grand Total</td>
                    <td id="pivot-grand-total" class="px-6 py-3 text-right text-sm font-bold text-gray-900 font-mono">Rp 0</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>