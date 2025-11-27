function initRekeningPage() {
    const tableBody = document.getElementById('rekening-table-body');
    const rekeningModal = document.getElementById('rekeningModal');
    const rekeningForm = document.getElementById('rekeningForm');
    const modalTitle = document.getElementById('modalTitle');
    const addBtn = document.getElementById('addRekeningBtn');
    const closeModalBtn = document.getElementById('closeModalBtn');

    const searchInput = document.getElementById('searchInput');
    const sortBtn = document.getElementById('sortBtn');
    const sortOrderText = document.getElementById('sortOrderText');
    const countDisplayEl = document.getElementById('rekening-count-display');
    const countTotalEl = document.getElementById('rekening-count-total');

    const importModal = document.getElementById('importModal');
    const importBtn = document.getElementById('importBtn');
    const closeImportModalBtn = document.getElementById('closeImportModalBtn');
    const importForm = document.getElementById('importForm');
    const importStatus = document.getElementById('importStatus');
    const historyBody = document.getElementById('importHistoryBody');
    const refreshHistoryBtn = document.getElementById('refreshHistoryBtn');

    const fab = document.getElementById('rekening-fab');
    const fabIcon = document.getElementById('rekening-fab-icon');
    const controlsPanel = document.getElementById('rekening-controls-panel');

    let allRekening = [];
    let sortOrder = 'asc';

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

    const showRekeningModal = (isEdit = false, rekening = null) => {
        rekeningForm.reset();
        modalTitle.textContent = isEdit ? 'Edit Rekening' : 'Tambah Rekening Baru';
        rekeningForm.original_kode_rekening.value = isEdit ? rekening.kode_rekening : '';
        if (isEdit) {
            rekeningForm.kode_rekening.value = rekening.kode_rekening;
            rekeningForm.nama_rekening.value = rekening.nama_rekening;
            rekeningForm.parent_rekening.value = rekening.parent_rekening || '';
            rekeningForm.is_postable.value = rekening.is_postable;
        }
        rekeningModal.classList.remove('hidden');
    };
    const hideRekeningModal = () => rekeningModal.classList.add('hidden');

    const renderTable = (rekeningList) => {
        tableBody.innerHTML = '';
        if (rekeningList.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="5" class="text-center py-10 text-gray-500">Tidak ada data.</td></tr>`;
            return;
        }
        rekeningList.forEach(rek => {
            const postableIcon = rek.is_postable == 1 ? `<i class="fas fa-check-circle text-green-500" title="Postable"></i>` : `<i class="fas fa-times-circle text-gray-300" title="Not Postable"></i>`;
            const row = `
                <tr>
                    <td class="px-6 py-4 text-sm font-medium text-gray-900">${rek.kode_rekening}</td>
                    <td class="px-6 py-4 text-sm text-gray-500">${rek.nama_rekening}</td>
                    <td class="px-6 py-4 text-sm text-gray-800 text-right font-mono">${formatCurrency(rek.anggaran)}</td>
                    <td class="px-3 py-4 text-center">${postableIcon}</td>
                    <td class="px-6 py-4 text-center text-sm font-medium">
                        <button class="btn-edit text-indigo-600 hover:text-indigo-900" data-rekening='${JSON.stringify(rek)}'><i class="fas fa-edit"></i> Edit</button>
                    </td>
                </tr>`;
            tableBody.insertAdjacentHTML('beforeend', row);
        });
    };

    const sortAndRender = () => {
        const term = searchInput.value.toLowerCase();
        let filtered = allRekening.filter(r => r.kode_rekening.toLowerCase().includes(term) || r.nama_rekening.toLowerCase().includes(term));

        filtered.sort((a, b) => sortOrder === 'asc' ? a.kode_rekening.localeCompare(b.kode_rekening) : b.kode_rekening.localeCompare(a.kode_rekening));

        if (countDisplayEl && countTotalEl) {
            countDisplayEl.textContent = new Intl.NumberFormat('id-ID').format(filtered.length);
            countTotalEl.textContent = new Intl.NumberFormat('id-ID').format(allRekening.length);
        }

        renderTable(filtered);
    };

    const loadRekeningData = async () => {
        tableBody.innerHTML = `<tr><td colspan="5" class="text-center py-10"><i class="fas fa-spinner fa-spin"></i> Memuat...</td></tr>`;
        try {
            const response = await fetch(`api.php?module=rekening`);
            if (!response.ok) throw new Error('Gagal mengambil data rekening');
            allRekening = await response.json();
            sortAndRender();
        } catch (error) {
            console.error('Error loadRekeningData:', error);
            tableBody.innerHTML = `<tr><td colspan="5" class="text-center py-10 text-red-500">Gagal memuat data.</td></tr>`;
        }
    };

    sortBtn.addEventListener('click', () => {
        sortOrder = sortOrder === 'asc' ? 'desc' : 'asc';
        sortOrderText.textContent = sortOrder.toUpperCase();
        sortBtn.querySelector('i').className = `fas fa-sort-amount-${sortOrder === 'asc' ? 'down' : 'up'} mr-2`;
        sortAndRender();
    });

    rekeningForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = Object.fromEntries(new FormData(rekeningForm));
        try {
            const response = await fetch('api.php?module=rekening', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
            const result = await response.json();
            if (!result.success) throw new Error(result.message);
            showToast('success', result.message);
            hideRekeningModal();
            loadRekeningData();
        } catch (error) {
            showToast('error', error.message);
        }
    });

    tableBody.addEventListener('click', (e) => {
        const editButton = e.target.closest('.btn-edit');
        if (editButton) {
            try {
                const rekeningData = JSON.parse(editButton.dataset.rekening);
                showRekeningModal(true, rekeningData);
            } catch (err) {
                console.error('Error parsing rekening data:', err);
                showToast('error', 'Gagal memuat data untuk diedit.');
            }
        }
    });

    addBtn.addEventListener('click', () => showRekeningModal());
    closeModalBtn.addEventListener('click', hideRekeningModal);

    const showImportModal = () => {
        importModal.classList.remove('hidden');
        loadHistory();
    };
    const hideImportModal = () => importModal.classList.add('hidden');

    const renderHistory = (history) => {
        historyBody.innerHTML = '';
        if (history.length === 0) {
            historyBody.innerHTML = `<tr><td colspan="2" class="text-center py-4 text-gray-500">Belum ada riwayat.</td></tr>`;
            return;
        }
        history.forEach(item => {
            const statusClass = item.status === 'Sukses' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
            const tgl = new Date(item.tgl_import).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' });
            const detail = item.status === 'Sukses' ? `${item.jumlah_baris} baris` : (item.keterangan || 'Gagal');

            const row = `<tr>
                            <td class="px-4 py-2 text-sm text-gray-800">
                                ${item.nama_file}
                                <div class="text-xs text-gray-500">${tgl}</div>
                            </td>
                            <td class="px-4 py-2 text-left">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${statusClass}">${item.status}</span>
                                <div class="text-xs text-gray-500" title="${detail}">${detail}</div>
                            </td>
                        </tr>`;
            historyBody.insertAdjacentHTML('beforeend', row);
        });
    };

    const loadHistory = async () => {
        historyBody.innerHTML = `<tr><td colspan="2" class="text-center py-4"><i class="fas fa-spinner fa-spin"></i></td></tr>`;
        try {
            const response = await fetch('api.php?module=impor');
            if (!response.ok) throw new Error('Gagal memuat riwayat');
            renderHistory(await response.json());
        } catch (error) {
            console.error('Error loadHistory:', error);
            historyBody.innerHTML = `<tr><td colspan="2" class="text-center py-4 text-red-500">Gagal memuat.</td></tr>`;
        }
    };

    importForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(importForm);
        if (!formData.get('import_file') || !formData.get('import_file').name) {
            showToast('error', 'Silakan pilih file terlebih dahulu.');
            return;
        }

        const submitButton = importForm.querySelector('button[type="submit"]');
        submitButton.disabled = true;
        submitButton.innerHTML = `<i class="fas fa-spinner fa-spin mr-2"></i> Memproses...`;
        importStatus.innerHTML = `<div class="p-2 mt-2 text-sm text-blue-700 bg-blue-100 rounded-lg">Memproses file... mohon tunggu.</div>`;

        try {
            const response = await fetch('api.php?module=impor', { method: 'POST', body: formData });
            const result = await response.json();
            if (!result.success) throw new Error(result.message);

            showToast('success', result.message);
            importStatus.innerHTML = '';
            loadHistory();
            loadRekeningData();
            hideImportModal();
        } catch (error) {
            showToast('error', error.message);
            importStatus.innerHTML = `<div class="p-2 mt-2 text-sm text-red-700 bg-red-100 rounded-lg">${error.message}</div>`;
        } finally {
            submitButton.disabled = false;
            submitButton.innerHTML = `<i class="fas fa-upload mr-2"></i> Unggah dan Proses`;
            importForm.reset();
        }
    });

    importBtn.addEventListener('click', showImportModal);
    closeImportModalBtn.addEventListener('click', hideImportModal);
    refreshHistoryBtn.addEventListener('click', loadHistory);

    let debounceTimer;
    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            sortAndRender();
        }, 300);
    });

    loadRekeningData();
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('rekening-table-body')) {
        initRekeningPage();
    }
});