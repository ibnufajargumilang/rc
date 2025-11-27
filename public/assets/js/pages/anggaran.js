function initAnggaranPage() {
    const tableBody = document.getElementById('anggaran-table-body');
    const searchInput = document.getElementById('searchInputAnggaran');
    const saveBtn = document.getElementById('saveAnggaranBtn');
    const resetBtn = document.getElementById('resetAnggaranBtn');
    const exportBtn = document.getElementById('exportAnggaranBtn');
    const yearTitle = document.getElementById('currentYearTitle');
    const fab = document.getElementById('anggaran-fab');
    const fabIcon = document.getElementById('anggaran-fab-icon');
    const controlsPanel = document.getElementById('anggaran-controls-panel');
    let allAnggaran = [];
    if (!tableBody) return;
    if (fab) {
        fab.addEventListener('click', () => {
            const isHidden = controlsPanel.classList.contains('opacity-0');
            if (isHidden) {
                controlsPanel.classList.remove('opacity-0', 'scale-95', 'pointer-events-none');
                fabIcon.classList.remove('fa-search');
                fabIcon.classList.add('fa-times');
            } else {
                controlsPanel.classList.add('opacity-0', 'scale-95', 'pointer-events-none');
                fabIcon.classList.add('fa-search');
                fabIcon.classList.remove('fa-times');
            }
        });
    }
    const renderTable = (anggaranList) => {
        tableBody.innerHTML = '';
        if (anggaranList.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="3" class="text-center py-10 text-gray-500">Tidak ada rekening postable.</td></tr>`;
            return;
        }
        anggaranList.forEach(item => {
            const row = `
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 text-sm font-medium text-gray-900">${item.kode_rekening}</td>
                    <td class="px-6 py-4 text-sm text-gray-500">${item.nama_rekening}</td>
                    <td class="px-6 py-4 text-right">
                        <input type="text"
                               class="anggaran-input w-full p-2 border border-gray-300 rounded-md text-right font-mono focus:ring-blue-500 focus:border-blue-500"
                               data-kode="${item.kode_rekening}"
                               value="${formatCurrency(item.anggaran, 'decimal')}">
                    </td>
                </tr>`;
            tableBody.insertAdjacentHTML('beforeend', row);
        });
        tableBody.querySelectorAll('.anggaran-input').forEach(input => {
            input.addEventListener('keyup', () => {
                let value = input.value.replace(/[^0-9]/g, '');
                input.value = value ? new Intl.NumberFormat('id-ID').format(value) : '';
            });
        });
    };
    const filterAndRender = () => {
        const term = searchInput.value.toLowerCase();
        const filtered = allAnggaran.filter(a =>
            a.kode_rekening.toLowerCase().includes(term) ||
            a.nama_rekening.toLowerCase().includes(term)
        );
        renderTable(filtered);
    };
    const loadData = async () => {
        if (yearTitle) yearTitle.textContent = selectedYear;
        tableBody.innerHTML = `<tr><td colspan="3" class="text-center py-10"><i class="fas fa-spinner fa-spin"></i> Memuat...</td></tr>`;
        try {
            const response = await fetch(`api.php?module=anggaran`);
            allAnggaran = await response.json();
            filterAndRender();
        } catch (error) {
            tableBody.innerHTML = `<tr><td colspan="3" class="text-center py-10 text-red-500">Gagal memuat data.</td></tr>`;
        }
    };
    searchInput.addEventListener('input', filterAndRender);
    saveBtn.addEventListener('click', async () => {
        const payload = [];
        tableBody.querySelectorAll('.anggaran-input').forEach(input => {
            payload.push({
                kode_rekening: input.dataset.kode,
                anggaran: parseCurrency(input.value)
            });
        });
        if (payload.length === 0) return showToast('info', 'Tidak ada data untuk disimpan.');
        saveBtn.disabled = true;
        saveBtn.innerHTML = `<i class="fas fa-spinner fa-spin mr-2"></i> Menyimpan...`;
        try {
            const response = await fetch(`api.php?module=anggaran`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const result = await response.json();
            if (!result.success) throw new Error(result.message);
            showToast('success', result.message);
            loadData();
        } catch (error) {
            showToast('error', error.message);
        } finally {
            saveBtn.disabled = false;
            saveBtn.innerHTML = `<i class="fas fa-save mr-2"></i> Simpan`;
        }
    });
    resetBtn.addEventListener('click', async () => {
        const { isConfirmed } = await Swal.fire({
            title: 'Anda Yakin?',
            text: `Ini akan mengosongkan semua data anggaran untuk tahun ${selectedYear}. Tindakan ini tidak dapat dibatalkan.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, reset!',
            cancelButtonText: 'Batal'
        });
        if (isConfirmed) {
            try {
                const response = await fetch(`api.php?module=anggaran`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'reset' })
                });
                const result = await response.json();
                if (!result.success) throw new Error(result.message);
                showToast('success', result.message);
                loadData();
            } catch (error) {
                showToast('error', error.message);
            }
        }
    });
    if (exportBtn) {
        exportBtn.addEventListener('click', () => {
            if (!allAnggaran || allAnggaran.length === 0) {
                showToast('warning', 'Tidak ada data anggaran untuk diekspor.');
                return;
            }
            if (typeof XLSX === 'undefined') {
                showToast('error', 'Library SheetJS tidak dimuat. Silakan refresh halaman.');
                return;
            }
            const dataToExport = [
                [`Laporan Data Anggaran Tahun ${selectedYear}`],
                [],
                ["Kode Rekening", "Nama Rekening", "Jumlah Anggaran"]
            ];
            allAnggaran.forEach(item => {
                dataToExport.push([
                    item.kode_rekening,
                    item.nama_rekening,
                    item.anggaran
                ]);
            });
            const ws = XLSX.utils.aoa_to_sheet(dataToExport);
            ws['!cols'] = [
                { wch: 20 },
                { wch: 50 },
                { wch: 20 }
            ];
            const range = XLSX.utils.decode_range(ws['!ref']);
            for (let R = 3; R <= range.e.r; ++R) {
                const cellRef = XLSX.utils.encode_cell({ r: R, c: 2 });
                if (ws[cellRef]) {
                    ws[cellRef].t = 'n';
                    ws[cellRef].z = '#,##0';
                }
            }
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "Anggaran");
            XLSX.writeFile(wb, `Data_Anggaran_${selectedYear}.xlsx`);
            showToast('success', 'Data anggaran berhasil diekspor.');
        });
    }
    loadData();
}
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('anggaran-table-body')) {
        initAnggaranPage();
    }
});