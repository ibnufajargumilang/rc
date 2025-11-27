<?php
?>
<div class="bg-white p-6 rounded-lg shadow-md">
    <div class="mb-6 flex flex-col md:flex-row md:justify-between md:items-start gap-4">

        <div class="flex flex-col sm:flex-row gap-4">
            <div class="bg-blue-50 p-4 rounded-lg shadow-sm text-right min-w-[200px]">
                <span class="text-sm font-medium text-blue-700">Total Pokok (Filter)</span>
                <p id="header-total-pokok" class="text-2xl font-bold text-blue-900 cursor-pointer hover:opacity-75 transition-opacity" data-raw-value="0" title="Klik untuk menyalin angka">
                    <i class="fas fa-spinner fa-spin"></i>
                </p>
            </div>
            <div class="bg-yellow-50 p-4 rounded-lg shadow-sm text-right min-w-[200px]">
                <span class="text-sm font-medium text-yellow-700">Total Denda (Filter)</span>
                <p id="header-total-denda" class="text-2xl font-bold text-yellow-900 cursor-pointer hover:opacity-75 transition-opacity" data-raw-value="0" title="Klik untuk menyalin angka">
                    <i class="fas fa-spinner fa-spin"></i>
                </p>
            </div>
        </div>

        <div class="space-y-4 flex-shrink-0 md:text-right">

            <div>
                <h2 class="text-2xl font-bold text-gray-800">Data PJDL</h2>
                <p class="text-gray-600">Pengolahan data Pajak Daerah Lainnya.</p>
            </div>

            <div id="main-controls-pjdl" class="flex flex-col sm:flex-row gap-2 md:justify-end">
                <button id="importPjdlBtn" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center justify-center shadow-md">
                    <i class="fas fa-file-import mr-2"></i> Impor PJDL
                </button>
                <button id="deletePjdlBtn" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 flex items-center justify-center shadow-md">
                    <i class="fas fa-trash-alt mr-2"></i> Hapus Data PJDL (Tahun Ini)
                </button>
            </div>
        </div>

    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-700 text-white">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Tanggal Bayar</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Jenis Pajak</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Uraian Pajak</th>
                    <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider">Pokok (Rp)</th>
                    <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider">Denda (Rp)</th>
                    <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider">Jumlah Bayar (Rp)</th>
                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Tempat Bayar</th>
                </tr>
            </thead>
            <tbody id="pjdl-table-body" class="bg-white divide-y divide-gray-200">
                <tr>
                    <td colspan="7" class="p-8 text-center text-gray-500">
                        <i class="fas fa-spinner fa-spin text-4xl"></i>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="fixed bottom-6 right-6 z-40">
    <button id="pjdl-fab" class="w-16 h-16 bg-blue-600 text-white rounded-full shadow-xl flex items-center justify-center hover:bg-blue-700 hover:scale-105 transition-all transform">
        <i id="pjdl-fab-icon" class="fas fa-filter fa-lg"></i>
    </button>

    <div id="pjdl-controls-panel" class="absolute bottom-20 right-0 w-[500px] bg-white rounded-xl shadow-2xl border border-gray-100 flex flex-col gap-0 transform transition-all scale-95 opacity-0 pointer-events-none origin-bottom-right overflow-hidden">

        <div class="p-4 bg-gray-50 border-b">
            <p class="text-sm text-gray-600 mb-1">Total Data: <strong id="pjdl-total-records" class="text-blue-700">0</strong></p>
            <p class="text-sm text-gray-600">Total Pembayaran: <strong id="pjdl-total-pembayaran" class="text-green-700">Rp 0</strong></p>
        </div>

        <div class="max-h-[65vh] overflow-y-auto custom-scrollbar">

            <div class="grid grid-cols-2 gap-4 p-4 border-b border-gray-100">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tgl Pembayaran</label>
                    <div class="relative">
                        <input type="text" id="pjdl-date-range" class="block w-full p-2 pl-9 border border-gray-300 rounded-md text-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Pilih rentang...">
                        <i class="fas fa-calendar-alt absolute left-3 top-2.5 text-gray-400"></i>
                        <button id="clear-pjdl-date-filter" class="absolute right-2 top-2 text-gray-400 hover:text-red-500 hidden">&times;</button>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Waktu</label>
                    <select id="pjdl-time-filter" class="block w-full p-2 border border-gray-300 rounded-md text-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="semua">Semua Waktu</option>
                        <option value="akhir">Akhir (00-17)</option>
                        <option value="pelimpahan">Pelimpahan (17-23)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 border-b border-gray-100">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Penyesuaian Data</label>
                    <div id="pjdl-adjust-container" class="flex items-center opacity-50 pointer-events-none transition-opacity">
                        <button id="pjdl-adjust-minus" class="w-10 h-9 bg-red-100 text-red-600 rounded-l hover:bg-red-200 font-bold">-</button>
                        <input type="number" id="pjdl-adjust-input" value="1" class="w-full h-9 text-center text-sm border-y border-gray-200" readonly>
                        <button id="pjdl-adjust-plus" class="w-10 h-9 bg-green-100 text-green-600 rounded-r hover:bg-green-200 font-bold">+</button>
                    </div>
                    <p id="pjdl-adjust-status" class="text-[10px] text-gray-400 mt-1">Hanya aktif jika 1 tanggal dipilih.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Template Bank</label>
                    <select id="pjdl-group-template" class="block w-full p-2 border border-gray-300 rounded-md text-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Pilih Grup...</option>
                        <option value="pjdlu">Grup PJDLU</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 border-b border-gray-100">
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <label class="block text-sm font-medium text-gray-700">Filter Jenis Pajak</label>
                        <button id="clear-jenis-filter" class="text-xs text-blue-600 hover:text-blue-800">Bersihkan</button>
                    </div>
                    <select id="pjdl-jenis-filter" placeholder="Pilih Jenis..."></select>
                </div>

                <div>
                    <div class="flex justify-between items-center mb-1">
                        <label class="block text-sm font-medium text-gray-700">Filter Uraian Pajak</label>
                        <button id="clear-uraian-filter" class="text-xs text-blue-600 hover:text-blue-800">Bersihkan</button>
                    </div>
                    <select id="pjdl-uraian-filter" placeholder="Pilih Uraian..."></select>
                </div>
            </div>

            <div class="p-4 space-y-3">
                <div class="flex justify-between items-center mb-1">
                    <label class="block text-sm font-medium text-gray-700">Filter Berdasarkan Bank</label>
                    <button id="clear-bank-filter" class="text-xs text-blue-600 hover:text-blue-800">Bersihkan Pilihan</button>
                </div>
                <select id="pjdl-bank-filter" multiple placeholder="Pilih satu atau lebih bank..."></select>
            </div>

        </div>

        <div class="p-4 bg-gray-50 rounded-b-lg flex justify-end items-center border-t">
            <div id="pjdl-pagination" class="flex items-center gap-2"></div>
        </div>
    </div>
</div>

<div id="importPjdlModal" class="fixed inset-0 z-50 hidden overflow-y-auto bg-gray-500 bg-opacity-75">
    <div class="flex items-center justify-center min-h-screen">
        <div class="bg-white rounded-lg shadow-xl sm:max-w-md sm:w-full mx-4">
            <form id="importPjdlForm" enctype="multipart/form-data">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl leading-6 font-medium text-gray-900">Impor Data PJDL</h3>
                        <button type="button" id="closeImportPjdlModalBtn" class="text-gray-400 hover:text-gray-600 text-2xl">&times;</button>
                    </div>
                    <p class="text-sm text-gray-600 mb-4">Pilih file Excel (XLSX) atau CSV. Format harus sesuai (NPWPD, Nama WP, dll).</p>
                    <input type="file" id="import_pjdl_file" name="import_pjdl_file" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" accept=".xlsx, .csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                    <div id="importPjdlStatus" class="mt-4"></div>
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