function initRekonsiliasiPage() {
    const tableBody = document.getElementById('rekon-table-body');
    const tableHead = document.querySelector('thead');

    const importBtn = document.getElementById('importRCBtn');
    const deleteBtn = document.getElementById('deleteRCBtn');
    const bulkSplitBtn = document.getElementById('bulkSplitBtn');
    const cancelBulkSplitBtn = document.getElementById('cancelBulkSplitBtn');
    const processBulkSplitBtn = document.getElementById('processBulkSplitBtn');
    const bulkSplitCount = document.getElementById('bulkSplitCount');

    const importModal = document.getElementById('importRCModal');
    const importForm = document.getElementById('importRCForm');
    const closeImportModalBtn = document.getElementById('closeImportRCModalBtn');
    const importStatus = document.getElementById('importRCStatus');

    const fab = document.getElementById('rekon-fab');
    const paginationContainer = document.getElementById('rekon-pagination');
    const searchInput = document.getElementById('rekonSearchInput');
    const totalRecordsEl = document.getElementById('rekon-total-records');
    const totalKreditEl = document.getElementById('rekon-total-kredit');
    const quickFiltersContainer = document.getElementById('rekon-quick-filters');
    const skpdFilterSelect = document.getElementById('rekon-skpd-filter');
    const dateRangeInput = document.getElementById('rekon-date-range');
    const clearDateFilterBtn = document.getElementById('clear-date-filter');

    const splitModal = document.getElementById('splitModal');
    const splitForm = document.getElementById('splitForm');
    const closeSplitModalBtn = document.getElementById('closeSplitModalBtn');
    const cancelSplitBtn = document.getElementById('cancelSplitBtn');
    const addSplitRowBtn = document.getElementById('addSplitRowBtn');
    const splitRowsContainer = document.getElementById('split-rows-container');

    const bulkSplitModal = document.getElementById('bulkSplitModal');
    const bulkSplitForm = document.getElementById('bulkSplitForm');
    const closeBulkSplitModalBtn = document.getElementById('closeBulkSplitModalBtn');
    const cancelBulkSplitModalBtn = document.getElementById('cancelBulkSplitModalBtn');
    const bulkSplitSummary = document.getElementById('bulkSplitSummary');
    const selectedIdsInput = document.getElementById('selectedIdsInput');

    let currentPage = 1;
    let currentSearch = '';
    let currentFilters = {
        no_skpd: false,
        not_split: false,
        no_rekening: false,
        skpd_ids: [],
        startDate: '',
        endDate: ''
    };
    let debounceTimer;
    let allPostableRekening = [];
    let allSkpd = [];

    let isBulkSplitMode = false;

    let filterTomSelects = [];
    let singleSplitModalTomSelects = [];
    let bulkSplitModalTomSelects = [];

    if (fab) {
        fab.addEventListener('click', () => {
            const controlsPanel = document.getElementById('rekon-controls-panel');
            const fabIcon = document.getElementById('rekon-fab-icon');
            if (!controlsPanel || !fabIcon) return;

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

    const formatDate = (date) => {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    };

    const loadInitialData = async () => {
        try {
            const [rekeningRes, skpdRes] = await Promise.all([
                fetch('api.php?module=postable_rekening'),
                fetch('api.php?module=skpd')
            ]);
            allPostableRekening = await rekeningRes.json();
            allSkpd = await skpdRes.json();

            if (skpdFilterSelect) {
                const skpdFilterTomSelect = new TomSelect(skpdFilterSelect, {
                    valueField: 'id',
                    labelField: 'nama_skpd',
                    searchField: ['kode_skpd', 'nama_skpd'],
                    options: allSkpd,
                    plugins: ['remove_button'],
                    onChange: (value) => {
                        currentFilters.skpd_ids = value;
                        currentPage = 1;
                        loadData();
                    }
                });
                filterTomSelects.push(skpdFilterTomSelect);
            }

            if (dateRangeInput) {
                const fp = flatpickr(dateRangeInput, {
                    mode: "range",
                    dateFormat: "Y-m-d",
                    onClose: function (selectedDates) {
                        if (selectedDates.length === 2) {
                            currentFilters.startDate = formatDate(selectedDates[0]);
                            currentFilters.endDate = formatDate(selectedDates[1]);
                            currentPage = 1;
                            loadData();
                            if (clearDateFilterBtn) clearDateFilterBtn.classList.remove('hidden');
                        }
                    }
                });
                if (clearDateFilterBtn) {
                    clearDateFilterBtn.addEventListener('click', () => {
                        fp.clear();
                        currentFilters.startDate = '';
                        currentFilters.endDate = '';
                        currentPage = 1;
                        loadData();
                        clearDateFilterBtn.classList.add('hidden');
                    });
                }
            }


            if (document.getElementById('bulk-split-skpd-selector')) {
                const bulkSkpdSelector = new TomSelect('#bulk-split-skpd-selector', {
                    valueField: 'id',
                    labelField: 'nama_skpd',
                    searchField: ['kode_skpd', 'nama_skpd'],
                    options: allSkpd,
                    render: {
                        option: (data, escape) => `<div><div class="font-bold">${escape(data.kode_skpd)}</div><div class="text-sm text-gray-500">${escape(data.nama_skpd)}</div></div>`,
                        item: (item, escape) => `<div>${escape(item.nama_skpd)}</div>`
                    }
                });
                bulkSplitModalTomSelects.push(bulkSkpdSelector);
            }
            if (document.getElementById('bulk-split-rekening-selector')) {
                const bulkRekeningSelector = new TomSelect('#bulk-split-rekening-selector', {
                    valueField: 'kode_rekening',
                    labelField: 'nama_rekening',
                    searchField: ['kode_rekening', 'nama_rekening'],
                    options: allPostableRekening,
                    render: {
                        option: (data, escape) => `<div><div class="font-bold">${escape(data.kode_rekening)}</div><div class="text-sm text-gray-500">${escape(data.nama_rekening)}</div></div>`,
                        item: (item, escape) => `<div>${escape(item.kode_rekening)}</div>`
                    }
                });
                bulkSplitModalTomSelects.push(bulkRekeningSelector);
            }

            loadData();
        } catch (error) {
            console.error('Gagal memuat data awal:', error);
            if (tableBody) tableBody.innerHTML = `<tr><td colspan="6" class="text-center py-10 text-red-500">Gagal memuat data pendukung. Coba muat ulang halaman.</td></tr>`;
        }
    };

    const loadData = async () => {
        if (!tableBody) return;
        tableBody.innerHTML = `<tr><td colspan="6" class="text-center py-10"><i class="fas fa-spinner fa-spin"></i> Memuat data RC...</td></tr>`;

        if (isBulkSplitMode) {
            toggleBulkSplitMode(false);
        }

        const filtersQuery = encodeURIComponent(JSON.stringify(currentFilters));
        const url = `api.php?module=rekon&page=${currentPage}&search=${currentSearch}&filters=${filtersQuery}`;

        try {
            const response = await fetch(url);
            const result = await response.json();

            if (totalRecordsEl) totalRecordsEl.textContent = new Intl.NumberFormat('id-ID').format(result.total_records);
            if (totalKreditEl) totalKreditEl.textContent = formatCurrency(result.total_kredit);

            renderTable(result.data);
            renderPagination(result.total_pages, result.current_page);
        } catch (error) {
            tableBody.innerHTML = `<tr><td colspan="6" class="text-center py-10 text-red-500">Gagal memuat data.</td></tr>`;
        }
    };

    if (quickFiltersContainer) {
        quickFiltersContainer.addEventListener('click', (e) => {
            const button = e.target.closest('.filter-btn');
            if (!button) return;

            const filterName = button.dataset.filter;
            currentFilters[filterName] = !currentFilters[filterName];

            button.classList.toggle('bg-blue-600', currentFilters[filterName]);
            button.classList.toggle('text-white', currentFilters[filterName]);
            button.classList.toggle('bg-gray-200', !currentFilters[filterName]);

            currentPage = 1;
            loadData();
        });
    }

    const renderTable = (data) => {
        if (!tableBody) return;
        tableBody.innerHTML = '';
        if (data.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="6" class="text-center py-10 text-gray-500">Tidak ada data yang cocok.</td></tr>`;
            return;
        }
        data.forEach(item => {
            const isSplit = item.status_pemecahan === 'Pecah';
            const rowClass = isSplit ? 'bg-green-50 hover:bg-green-100' : 'hover:bg-gray-50';
            const skpdInfo = item.nama_skpd ? `<div class="text-xs text-gray-500 font-semibold">${item.nama_skpd}</div>` : '';
            const statusBadge = isSplit
                ? `<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Input</span>`
                : `<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Mentah</span>`;

            const itemJson = JSON.stringify(item).replace(/'/g, "&apos;");

            const row = `
                <tr data-id="${item.id}" class="${rowClass}">
                    <td class="px-4 py-4 rekon-checkbox-cell hidden">
                        <input type="checkbox" class="rekon-checkbox h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500" data-id="${item.id}">
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-500 whitespace-nowrap">${item.tgl_posting}</td>
                    <td class="px-6 py-4 text-sm text-gray-500 whitespace-nowrap">${item.tgl_valuta}</td>
                    <td class="px-6 py-4 text-sm text-gray-900">${item.keterangan}${skpdInfo}</td>
                    <td class="px-6 py-4 text-sm text-right font-mono whitespace-nowrap">${formatCurrency(item.mutasi_kredit)}</td>
                    <td class="px-6 py-4 text-center text-sm font-medium rekon-action-cell w-48">
                         ${statusBadge}
                        <button class="btn-split ml-2 text-blue-600 hover:text-blue-900" data-item='${itemJson}' title="Input Transaksi"><i class="fas fa-sitemap"></i> Input</button>
                    </td>
                </tr>`;
            tableBody.insertAdjacentHTML('beforeend', row);
        });

        toggleBulkSplitMode(isBulkSplitMode, false);
    };

    const renderPagination = (totalPages, page) => {
        if (!paginationContainer) return;
        paginationContainer.innerHTML = '';
        if (totalPages <= 1) return;

        const createButton = (text, pageNum, isDisabled = false, isActive = false) => {
            const btn = document.createElement('button');
            btn.innerHTML = text;
            btn.dataset.page = pageNum;
            btn.disabled = isDisabled;
            btn.className = `px-3 py-1 text-sm rounded-md ${isActive ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'} ${isDisabled ? 'opacity-50 cursor-not-allowed' : ''}`;
            return btn;
        };

        paginationContainer.appendChild(createButton('<i class="fas fa-angle-left"></i>', page - 1, page === 1));
        paginationContainer.appendChild(createButton(`${page} / ${totalPages}`, page, true, true));
        paginationContainer.appendChild(createButton('<i class="fas fa-angle-right"></i>', page + 1, page === totalPages));

        paginationContainer.querySelectorAll('button:not([disabled])').forEach(btn => {
            btn.addEventListener('click', (e) => {
                currentPage = parseInt(e.currentTarget.dataset.page);
                loadData();
            });
        });
    };

    if (searchInput) {
        searchInput.addEventListener('keyup', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                currentPage = 1;
                currentSearch = searchInput.value;
                loadData();
            }, 500);
        });
    }

    if (importBtn) importBtn.addEventListener('click', () => importModal.classList.remove('hidden'));
    if (closeImportModalBtn) closeImportModalBtn.addEventListener('click', () => importModal.classList.add('hidden'));
    if (importForm) {
        importForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(importForm);
            if (!formData.get('import_rc_file') || !formData.get('import_rc_file').name) return;

            const submitButton = importForm.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            submitButton.innerHTML = `<i class="fas fa-spinner fa-spin mr-2"></i> Mengunggah...`;
            if (importStatus) importStatus.innerHTML = `<div class="p-2 mt-2 text-sm text-blue-700 bg-blue-100 rounded-lg">Memproses file...</div>`;

            try {
                const response = await fetch('api.php?module=rekon', { method: 'POST', body: formData });
                const result = await response.json();
                if (!result.success) throw new Error(result.message);
                showToast('success', result.message);
                if (importModal) importModal.classList.add('hidden');
                loadData();
            } catch (error) {
                showToast('error', `Gagal Impor! ${error.message}`);
                if (importStatus) importStatus.innerHTML = `<div class="p-2 mt-2 text-sm text-red-700 bg-red-100 rounded-lg">${error.message}</div>`;
            } finally {
                submitButton.disabled = false;
                submitButton.innerHTML = `<i class="fas fa-upload mr-2"></i> Unggah`;
                importForm.reset();
            }
        });
    }

    if (deleteBtn) {
        deleteBtn.addEventListener('click', async () => {
            const { isConfirmed } = await Swal.fire({
                title: 'Anda Yakin?',
                text: `Ini akan menghapus semua data RC untuk tahun ini (${selectedYear}). Data pemecahan juga akan terhapus.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            });

            if (isConfirmed) {
                try {
                    const response = await fetch(`api.php?module=rekon&action=delete`, {
                        method: 'GET'
                    });
                    const result = await response.json();
                    if (!result.success) throw new Error(result.message);
                    showToast('success', result.message);
                    loadData();
                } catch (error) {
                    showToast('error', `Gagal Hapus! ${error.message}`);
                }
            }
        });
    }

    const createSplitRow = (detail = { kode_rekening: '', jumlah: 0 }) => {
        const rowDiv = document.createElement('div');
        rowDiv.className = 'grid grid-cols-1 md:grid-cols-3 gap-3 items-center split-row';
        const uniqueId = `split-kode-rekening-${Date.now()}-${Math.floor(Math.random() * 1000000)}`;
        rowDiv.innerHTML = `
            <div class="md:col-span-1">
                <select id="${uniqueId}" placeholder="Cari kode atau nama rekening..."></select>
            </div>
            <input type="text" placeholder="Jumlah" class="split-jumlah md:col-span-1 p-2 border rounded-md text-right" value="${formatCurrency(detail.jumlah, 'decimal')}" required>
            <button type="button" class="remove-split-row text-red-500 hover:text-red-700 justify-self-center" title="Hapus Baris"><i class="fas fa-trash-alt"></i></button>
        `;
        if (splitRowsContainer) splitRowsContainer.appendChild(rowDiv);

        const tomSelect = new TomSelect(`#${uniqueId}`, {
            valueField: 'kode_rekening',
            labelField: 'nama_rekening',
            searchField: ['kode_rekening', 'nama_rekening'],
            options: allPostableRekening,
            create: false,
            render: {
                option: (data, escape) => `<div><div class="font-bold">${escape(data.kode_rekening)}</div><div class="text-sm text-gray-500">${escape(data.nama_rekening)}</div></div>`,
                item: (item, escape) => `<div>${escape(item.kode_rekening)}</div>`
            }
        });
        tomSelect.setValue(detail.kode_rekening);
        singleSplitModalTomSelects.push(tomSelect);
    };

    const updateSplitTotals = () => {
        const originalAmountEl = document.getElementById('split-original-amount');
        if (!originalAmountEl) return;

        const originalAmount = parseFloat(originalAmountEl.dataset.rawAmount || 0);
        let totalSplit = 0;
        if (splitRowsContainer) {
            splitRowsContainer.querySelectorAll('.split-jumlah').forEach(input => {
                totalSplit += parseCurrency(input.value);
            });
        }

        const remaining = originalAmount - totalSplit;

        const splitTotalEl = document.getElementById('split-total');
        const splitRemainingEl = document.getElementById('split-remaining');
        if (splitTotalEl) splitTotalEl.textContent = formatCurrency(totalSplit);
        if (splitRemainingEl) splitRemainingEl.textContent = formatCurrency(remaining);

        const saveBtn = document.getElementById('saveSplitBtn');
        if (!saveBtn || !splitRemainingEl) return;

        if (Math.abs(remaining) < 0.01) {
            saveBtn.disabled = false;
            splitRemainingEl.classList.remove('text-red-600');
            splitRemainingEl.classList.add('text-green-600');
        } else {
            saveBtn.disabled = true;
            splitRemainingEl.classList.add('text-red-600');
            splitRemainingEl.classList.remove('text-green-600');
        }
    };

    const openSplitModal = async (item) => {
        singleSplitModalTomSelects = [];

        if (splitForm) splitForm.reset();
        if (splitRowsContainer) splitRowsContainer.innerHTML = '';

        const splitRekonIdEl = document.getElementById('split-rekon-id');
        const splitKeteranganEl = document.getElementById('split-original-keterangan');
        const originalAmountEl = document.getElementById('split-original-amount');

        if (splitRekonIdEl) splitRekonIdEl.value = item.id;

        if (splitKeteranganEl) {
            splitKeteranganEl.textContent = item.keterangan;
            splitKeteranganEl.onclick = async function (e) {
                const textToCopy = this.textContent || '';
                if (!textToCopy) return;

                try {
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        await navigator.clipboard.writeText(textToCopy);
                    } else {
                        const ta = document.createElement('textarea');
                        ta.value = textToCopy;
                        ta.style.position = 'fixed';
                        ta.style.opacity = '0';
                        document.body.appendChild(ta);
                        ta.select();
                        document.execCommand('copy');
                        ta.remove();
                    }
                    showToast('success', 'Keterangan Asli disalin!', 1200);
                } catch (err) {
                    console.error('Gagal menyalin keterangan:', err);
                    showToast('error', 'Gagal menyalin ke clipboard');
                }
            }
        }

        if (originalAmountEl) {
            originalAmountEl.textContent = formatCurrency(item.mutasi_kredit);
            originalAmountEl.dataset.rawAmount = item.mutasi_kredit;

            originalAmountEl.onclick = async function (ev) {
                if (!splitRowsContainer) return;

                const splitRows = splitRowsContainer.querySelectorAll('.split-row');
                const rawAmount = this.dataset.rawAmount || 0;

                if (splitRows.length === 1) {
                    const firstAmountInput = splitRows[0].querySelector('.split-jumlah');
                    if (firstAmountInput) {
                        firstAmountInput.value = new Intl.NumberFormat('id-ID').format(rawAmount);
                        showToast('success', 'Jumlah telah diisi otomatis', 1200);
                        updateSplitTotals();
                    }
                }
                else {
                    const plain = String(Math.round(rawAmount));
                    try {
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            await navigator.clipboard.writeText(plain);
                        } else {
                            const ta = document.createElement('textarea');
                            ta.value = plain;
                            ta.style.position = 'fixed';
                            ta.style.opacity = '0';
                            document.body.appendChild(ta);
                            ta.select();
                            document.execCommand('copy');
                            ta.remove();
                        }
                        showToast('success', 'Tersalin: ' + plain, 1200);
                    } catch (err) {
                        console.error('Gagal menyalin:', err);
                        showToast('error', 'Gagal menyalin ke clipboard');
                    }
                }
            };
        }


        if (document.getElementById('split-skpd-selector')) {
            const skpdTomSelect = new TomSelect('#split-skpd-selector', {
                valueField: 'id',
                labelField: 'nama_skpd',
                searchField: ['kode_skpd', 'nama_skpd'],
                options: allSkpd,
                create: false,
                render: {
                    option: (data, escape) => `<div><div class="font-bold">${escape(data.kode_skpd)}</div><div class="text-sm text-gray-500">${escape(data.nama_skpd)}</div></div>`,
                    item: (item, escape) => `<div>${escape(item.nama_skpd)}</div>`
                }
            });
            singleSplitModalTomSelects.push(skpdTomSelect);

            try {
                const response = await fetch(`api.php?module=rekon_split&id_rekon_data=${item.id}`);
                const result = await response.json();

                if (result.id_skpd) {
                    skpdTomSelect.setValue(result.id_skpd);
                }

                if (result.splits.length > 0) {
                    result.splits.forEach(detail => createSplitRow(detail));
                } else {
                    createSplitRow();
                }
            } catch (error) {
                console.error('Gagal mengambil detail pemecahan:', error);
                createSplitRow();
            }
        } else {
            createSplitRow();
        }

        updateSplitTotals();
        if (splitModal) splitModal.classList.remove('hidden');
    };

    const closeSplitModal = () => {
        singleSplitModalTomSelects.forEach(ts => ts.destroy());
        singleSplitModalTomSelects = [];
        if (splitModal) splitModal.classList.add('hidden');
    };

    if (tableBody) {
        tableBody.addEventListener('click', (e) => {

            const checkboxClick = e.target.closest('.rekon-checkbox');
            if (checkboxClick) {
                updateBulkSplitCount();
                return;
            }

            if (isBulkSplitMode) {
                const clickedRow = e.target.closest('tr');
                if (clickedRow) {
                    const checkbox = clickedRow.querySelector('.rekon-checkbox');
                    if (checkbox) {
                        checkbox.checked = !checkbox.checked;
                        updateBulkSplitCount();
                    }
                }
                return;
            }

            const splitButton = e.target.closest('.btn-split');
            if (splitButton) {
                try {
                    const itemData = JSON.parse(splitButton.dataset.item);
                    openSplitModal(itemData);
                } catch (err) {
                    console.error('Error parsing item data for split:', err);
                    showToast('error', 'Gagal membuka modal pemecahan.');
                }
            }
        });
    }

    if (addSplitRowBtn) addSplitRowBtn.addEventListener('click', () => createSplitRow());
    if (closeSplitModalBtn) closeSplitModalBtn.addEventListener('click', closeSplitModal);
    if (cancelSplitBtn) cancelSplitBtn.addEventListener('click', closeSplitModal);

    if (splitRowsContainer) {
        splitRowsContainer.addEventListener('click', (e) => {
            if (e.target.closest('.remove-split-row')) {
                const rowToRemove = e.target.closest('.split-row');
                const selectEl = rowToRemove.querySelector('select');
                if (selectEl) {
                    const selectId = selectEl.id;
                    const indexToRemove = singleSplitModalTomSelects.findIndex(ts => ts.input.id === selectId);
                    if (indexToRemove > -1) {
                        singleSplitModalTomSelects[indexToRemove].destroy();
                        singleSplitModalTomSelects.splice(indexToRemove, 1);
                    }
                }
                rowToRemove.remove();
                updateSplitTotals();
            }
        });
        splitRowsContainer.addEventListener('input', (e) => {
            if (e.target.classList.contains('split-jumlah')) {
                const input = e.target;
                let value = input.value.replace(/[^0-9]/g, '');
                input.value = value ? new Intl.NumberFormat('id-ID').format(value) : '';
                updateSplitTotals();
            }
        });
    }

    if (splitForm) {
        splitForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const saveBtn = document.getElementById('saveSplitBtn');
            saveBtn.disabled = true;
            saveBtn.innerHTML = `<i class="fas fa-spinner fa-spin mr-2"></i> Menyimpan...`;

            const skpdTomSelect = singleSplitModalTomSelects.find(ts => ts.input.id === 'split-skpd-selector');
            const splitRekonIdEl = document.getElementById('split-rekon-id');
            const payload = {
                id_rekon_data: splitRekonIdEl ? splitRekonIdEl.value : null,
                id_skpd: skpdTomSelect ? skpdTomSelect.getValue() : null,
                splits: []
            };

            const rekeningTomSelects = singleSplitModalTomSelects.filter(ts => ts.input.id.startsWith('split-kode-rekening-'));
            rekeningTomSelects.forEach(ts => {
                const row = ts.wrapper.closest('.split-row');
                if (row) {
                    payload.splits.push({
                        kode_rekening: ts.getValue(),
                        jumlah: parseCurrency(row.querySelector('.split-jumlah').value)
                    });
                }
            });

            try {
                const response = await fetch('api.php?module=rekon_split', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const result = await response.json();
                if (!result.success) throw new Error(result.message);
                showToast('success', result.message);
                closeSplitModal();
                loadData();
            } catch (error) {
                showToast('error', `Gagal! ${error.message}`);
            } finally {
                saveBtn.disabled = false;
                saveBtn.innerHTML = `Simpan Pemecahan`;
            }
        });
    }


    const updateBulkSplitCount = () => {
        if (!tableBody || !bulkSplitCount || !processBulkSplitBtn) return;
        const count = tableBody.querySelectorAll('.rekon-checkbox:checked').length;
        bulkSplitCount.textContent = count;
        processBulkSplitBtn.disabled = count === 0;
    };

    const toggleBulkSplitMode = (enable, resetChecks = true) => {
        isBulkSplitMode = enable;

        if (tableBody) tableBody.classList.toggle('bulk-split-active', enable);

        document.querySelectorAll('.rekon-checkbox-cell').forEach(cell => cell.classList.toggle('hidden', !enable));
        document.querySelectorAll('.rekon-action-cell').forEach(cell => cell.classList.toggle('hidden', enable));
        if (tableHead) {
            const checkAllCell = tableHead.querySelector('.rekon-checkbox-cell');
            if (checkAllCell) checkAllCell.classList.toggle('hidden', !enable);
        }

        const mainControls = document.getElementById('main-controls');
        const bulkControls = document.getElementById('bulk-split-controls');

        if (mainControls) mainControls.classList.toggle('hidden', enable);
        if (bulkControls) bulkControls.classList.toggle('hidden', !enable);

        if (fab) {
            fab.disabled = enable;
            fab.classList.toggle('opacity-50', enable);
            fab.classList.toggle('cursor-not-allowed', enable);
        }

        if (resetChecks) {
            const checkAllEl = document.getElementById('rekon-check-all');
            if (checkAllEl) checkAllEl.checked = false;
            if (tableBody) tableBody.querySelectorAll('.rekon-checkbox').forEach(chk => chk.checked = false);
            updateBulkSplitCount();
        }
    };

    const checkAllEl = document.getElementById('rekon-check-all');
    if (checkAllEl) {
        checkAllEl.addEventListener('click', (e) => {
            const isChecked = e.target.checked;
            if (tableBody) {
                tableBody.querySelectorAll('.rekon-checkbox').forEach(chk => {
                    chk.checked = isChecked;
                });
            }
            updateBulkSplitCount();
        });
    }


    if (bulkSplitBtn) {
        bulkSplitBtn.addEventListener('click', () => {
            toggleBulkSplitMode(true);
        });
    }

    if (cancelBulkSplitBtn) {
        cancelBulkSplitBtn.addEventListener('click', () => {
            toggleBulkSplitMode(false);
        });
    }

    if (processBulkSplitBtn) {
        processBulkSplitBtn.addEventListener('click', () => {
            if (!tableBody) return;
            const selectedCheckboxes = tableBody.querySelectorAll('.rekon-checkbox:checked');
            const selectedIds = Array.from(selectedCheckboxes).map(chk => chk.dataset.id);

            if (selectedIds.length === 0) {
                showToast('error', 'Tidak ada transaksi yang dipilih.');
                return;
            }

            if (selectedIdsInput) selectedIdsInput.value = JSON.stringify(selectedIds);
            if (bulkSplitSummary) bulkSplitSummary.innerHTML = `Anda akan memecah <strong class="text-xl">${selectedIds.length}</strong> transaksi terpilih.`;

            if (bulkSplitForm) bulkSplitForm.reset();
            bulkSplitModalTomSelects.forEach(ts => ts.clear());

            if (bulkSplitModal) bulkSplitModal.classList.remove('hidden');
        });
    }

    const closeBulkSplitModal = () => {
        if (bulkSplitModal) bulkSplitModal.classList.add('hidden');
    }
    if (closeBulkSplitModalBtn) closeBulkSplitModalBtn.addEventListener('click', closeBulkSplitModal);
    if (cancelBulkSplitModalBtn) cancelBulkSplitModalBtn.addEventListener('click', closeBulkSplitModal);

    if (bulkSplitForm) {
        bulkSplitForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const skpdSelector = bulkSplitModalTomSelects.find(ts => ts.input.id === 'bulk-split-skpd-selector');
            const rekeningSelector = bulkSplitModalTomSelects.find(ts => ts.input.id === 'bulk-split-rekening-selector');

            const payload = {
                ids: selectedIdsInput ? JSON.parse(selectedIdsInput.value) : [],
                id_skpd: skpdSelector ? skpdSelector.getValue() : null,
                kode_rekening: rekeningSelector ? rekeningSelector.getValue() : null
            };

            if (!payload.id_skpd || !payload.kode_rekening) {
                showToast('error', 'SKPD dan Rekening wajib diisi.');
                return;
            }

            const saveBtn = document.getElementById('saveBulkSplitBtn');
            saveBtn.disabled = true;
            saveBtn.innerHTML = `<i class="fas fa-spinner fa-spin mr-2"></i> Menyimpan...`;

            try {
                const response = await fetch('api.php?module=rekon_bulk_split', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const result = await response.json();
                if (!result.success) throw new Error(result.message);

                showToast('success', result.message);
                closeBulkSplitModal();
                toggleBulkSplitMode(false);
                loadData();
            } catch (error) {
                showToast('error', `Gagal! ${error.message}`);
            } finally {
                saveBtn.disabled = false;
                saveBtn.innerHTML = `Simpan Pemecahan Masal`;
            }
        });
    }

    loadInitialData();
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('rekon-table-body')) {
        initRekonsiliasiPage();
    }
});