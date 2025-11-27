document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('pbb-table-body')) {
        initDataPbbPage();
    }
});

function initDataPbbPage() {
    const tableBody = document.getElementById('pbb-table-body');

    const headerTotalPokokEl = document.getElementById('header-total-pokok');
    const headerTotalDendaEl = document.getElementById('header-total-denda');

    const importBtn = document.getElementById('importPbbBtn');
    const deleteBtn = document.getElementById('deletePbbBtn');

    const importModal = document.getElementById('importPbbModal');
    const importForm = document.getElementById('importPbbForm');
    const closeImportModalBtn = document.getElementById('closeImportPbbModalBtn');
    const importStatus = document.getElementById('importPbbStatus');
    const importFileInput = document.getElementById('import_pbb_file');

    const fab = document.getElementById('pbb-fab');
    const fabIcon = document.getElementById('pbb-fab-icon');
    const controlsPanel = document.getElementById('pbb-controls-panel');
    const paginationContainer = document.getElementById('pbb-pagination');

    const dateRangeInput = document.getElementById('pbb-date-range');
    const clearDateFilterBtn = document.getElementById('clear-pbb-date-filter');

    const timeFilterSelect = document.getElementById('pbb-time-filter');

    const adjustContainer = document.getElementById('pbb-adjust-container');
    const adjustPlusBtn = document.getElementById('pbb-adjust-plus');
    const adjustMinusBtn = document.getElementById('pbb-adjust-minus');
    const adjustInput = document.getElementById('pbb-adjust-input');
    const adjustStatus = document.getElementById('pbb-adjust-status');


    const bankFilterSelect = document.getElementById('pbb-bank-filter');
    const clearBankFilterBtn = document.getElementById('clear-bank-filter');

    const groupTemplateSelect = document.getElementById('pbb-group-template');

    const totalRecordsEl = document.getElementById('pbb-total-records');
    const totalPembayaranEl = document.getElementById('pbb-total-pembayaran');

    let currentPage = 1;
    let currentFilters = {
        startDate: '',
        endDate: '',
        bankFilters: [],
        timeFilter: 'semua',
        limitAdjustment: 0
    };
    let isSingleDaySelected = false;
    let fp;
    let bankTomSelect;

    const bankGroups = {
        'pbbu': [
            "Bank BJB - Lainnya",
            "Bank BJB - Mobile Banking",
            "Bank BJB - POS",
            "Bank BJB - Teller",
            "Bank BJB - Internet Banking",
            "Bank BJB - ATM"
        ],
        'epbb': [
            'Bank Mandiri - Internet Banking',
            'Bank Mandiri - Teller',
            'Bank Mandiri - POS',
            '__BLANK__'
        ]
    };

    const formatMoney = (val) => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(val || 0);

    const formatNum = (val) => new Intl.NumberFormat('id-ID').format(val || 0);

    if (fab) {
        fab.addEventListener('click', () => {
            const isHidden = controlsPanel.classList.contains('opacity-0');
            if (isHidden) {
                controlsPanel.classList.remove('opacity-0', 'scale-95', 'pointer-events-none');
                fabIcon.classList.remove('fa-filter');
                fabIcon.classList.add('fa-times');
            } else {
                controlsPanel.classList.add('opacity-0', 'scale-95', 'pointer-events-none');
                fabIcon.classList.add('fa-filter');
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

    const setAdjustmentMode = (isActive, message = '') => {
        isSingleDaySelected = isActive;
        if (isActive) {
            adjustContainer.classList.remove('opacity-50', 'pointer-events-none');
            adjustStatus.textContent = message || 'Gunakan +/- untuk menyesuaikan data.';
            paginationContainer.style.display = 'none';
            currentPage = 1;
            currentFilters.limitAdjustment = 0;
            adjustInput.value = 1;
        } else {
            adjustContainer.classList.add('opacity-50', 'pointer-events-none');
            adjustStatus.textContent = message || 'Hanya aktif jika 1 tanggal dipilih.';
            paginationContainer.style.display = 'flex';
            currentFilters.limitAdjustment = 0;
        }
    };

    const loadBankFilter = async () => {
        try {
            const query = new URLSearchParams({
                module: 'pbb_banks',
                startDate: currentFilters.startDate,
                endDate: currentFilters.endDate,
                timeFilter: currentFilters.timeFilter
            });

            const response = await fetch(`api.php?${query.toString()}`);
            if (!response.ok) throw new Error('Gagal memuat daftar bank');
            const banks = await response.json();

            if (bankFilterSelect) {
                if (bankTomSelect) {
                    const currentSelection = bankTomSelect.getValue();

                    bankTomSelect.clearOptions();
                    bankTomSelect.addOption(banks);
                    bankTomSelect.refreshOptions(false);

                } else {
                    bankTomSelect = new TomSelect(bankFilterSelect, {
                        valueField: 'value',
                        labelField: 'text',
                        searchField: ['text'],
                        options: banks,
                        plugins: ['remove_button'],
                        onChange: (value) => {
                            currentFilters.bankFilters = value;
                            currentPage = 1;
                            loadData();
                        }
                    });
                }
            }
        } catch (error) {
            console.error(error);
            if (bankFilterSelect) bankFilterSelect.disabled = true;
        }
    };

    const loadData = async () => {
        if (!tableBody) return;
        const loadingSpinner = `<i class="fas fa-spinner fa-spin text-gray-400"></i>`;
        tableBody.innerHTML = `<tr><td colspan="5" class="text-center py-10">${loadingSpinner} Memuat...</td></tr>`;

        if (headerTotalPokokEl) headerTotalPokokEl.innerHTML = loadingSpinner;
        if (headerTotalDendaEl) headerTotalDendaEl.innerHTML = loadingSpinner;

        const bankFiltersQuery = encodeURIComponent(JSON.stringify(currentFilters.bankFilters));

        let adjustmentQuery = '';
        if (isSingleDaySelected) {
            adjustmentQuery = `&limitAdjustment=${currentFilters.limitAdjustment}`;
            currentPage = 1;
            paginationContainer.style.display = 'none';
        } else {
            paginationContainer.style.display = 'flex';
        }

        const url = `api.php?module=data_pbb&page=${currentPage}&startDate=${currentFilters.startDate}&endDate=${currentFilters.endDate}&bankFilters=${bankFiltersQuery}&timeFilter=${currentFilters.timeFilter}${adjustmentQuery}`;

        try {
            const response = await fetch(url);
            if (!response.ok) {
                const err = await response.json();
                throw new Error(err.message || 'Gagal mengambil data PBB');
            }
            const result = await response.json();

            if (result.total_original_records !== undefined && result.total_original_records !== result.total_records) {
                const diff = result.total_records - result.total_original_records;
                const sign = diff > 0 ? '+' : '-';
                if (totalRecordsEl) {
                    totalRecordsEl.innerHTML = `${formatNum(result.total_records)} <span class="text-xs text-gray-500">(${formatNum(result.total_original_records)} ${sign} ${formatNum(Math.abs(diff))})</span>`;
                }
            } else {
                if (totalRecordsEl) totalRecordsEl.textContent = formatNum(result.total_records);
            }

            if (totalPembayaranEl) totalPembayaranEl.textContent = formatMoney(result.total_pembayaran);

            if (headerTotalPokokEl) {
                headerTotalPokokEl.textContent = formatMoney(result.total_pokok);
                headerTotalPokokEl.dataset.rawValue = result.total_pokok;
            }
            if (headerTotalDendaEl) {
                headerTotalDendaEl.textContent = formatMoney(result.total_denda);
                headerTotalDendaEl.dataset.rawValue = result.total_denda;
            }

            renderTable(result.data);

            if (!isSingleDaySelected) {
                renderPagination(result.total_pages, result.current_page);
            }

            if (isSingleDaySelected) {
                adjustPlusBtn.disabled = !result.canAdjustPlus;
                adjustMinusBtn.disabled = !result.canAdjustMinus;
                adjustStatus.textContent = result.adjustmentMessage || 'Gunakan +/- untuk menyesuaikan data.';
            } else {
                adjustPlusBtn.disabled = true;
                adjustMinusBtn.disabled = true;
            }

        } catch (error) {
            tableBody.innerHTML = `<tr><td colspan="5" class="text-center py-10 text-red-500">${error.message}</td></tr>`;
            if (headerTotalPokokEl) headerTotalPokokEl.textContent = 'Error';
            if (headerTotalDendaEl) headerTotalDendaEl.textContent = 'Error';
        }
    };

    const renderTable = (data) => {
        if (!tableBody) return;
        tableBody.innerHTML = '';
        if (data.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="5" class="text-center py-10 text-gray-500">Tidak ada data yang cocok.</td></tr>`;
            return;
        }
        data.forEach(item => {
            const row = `
                <tr data-id="${item.id}" class="hover:bg-gray-50">
                    <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">${item.tgl_pembayaran || '-'}</td>
                    <td class="px-4 py-3 text-sm text-gray-900 text-right font-mono">${formatMoney(item.pokok_pembayaran)}</td>
                    <td class="px-4 py-3 text-sm text-gray-500 text-right font-mono">${formatMoney(item.denda)}</td>
                    <td class="px-4 py-3 text-sm text-gray-900 text-right font-mono font-bold">${formatMoney(item.total_pembayaran)}</td>
                    <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">${item.bank || '(Blank)'}</td>
                </tr>`;
            tableBody.insertAdjacentHTML('beforeend', row);
        });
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

    const copyRawValueToClipboard = (element) => {
        const rawValue = element.dataset.rawValue;
        if (rawValue === undefined || rawValue === null) return;
        const cleanedValue = parseFloat(rawValue).toFixed(0);
        const tempTextArea = document.createElement('textarea');
        tempTextArea.value = cleanedValue;
        document.body.appendChild(tempTextArea);
        tempTextArea.select();
        try {
            document.execCommand('copy');
            if (typeof showToast === 'function') showToast('success', `Nilai ${cleanedValue} disalin ke clipboard.`, 2000);
        } catch (err) { }
        document.body.removeChild(tempTextArea);
    };

    if (headerTotalPokokEl) headerTotalPokokEl.addEventListener('click', () => copyRawValueToClipboard(headerTotalPokokEl));
    if (headerTotalDendaEl) headerTotalDendaEl.addEventListener('click', () => copyRawValueToClipboard(headerTotalDendaEl));

    if (dateRangeInput) {
        fp = flatpickr(dateRangeInput, {
            mode: "range",
            dateFormat: "Y-m-d",
            onClose: function (selectedDates) {
                if (selectedDates.length === 2) {
                    const start = formatDate(selectedDates[0]);
                    const end = formatDate(selectedDates[1]);
                    currentFilters.startDate = start;
                    currentFilters.endDate = end;

                    setAdjustmentMode(start === end);
                    if (clearDateFilterBtn) clearDateFilterBtn.classList.remove('hidden');

                    loadBankFilter();

                    currentPage = 1;
                    loadData();
                }
            }
        });
    }

    if (clearDateFilterBtn) {
        clearDateFilterBtn.addEventListener('click', () => {
            if (fp) fp.clear();
            currentFilters.startDate = '';
            currentFilters.endDate = '';
            setAdjustmentMode(false);
            currentPage = 1;
            clearDateFilterBtn.classList.add('hidden');

            loadBankFilter();

            loadData();
        });
    }

    if (timeFilterSelect) {
        timeFilterSelect.addEventListener('change', (e) => {
            currentFilters.timeFilter = e.target.value;
            if (isSingleDaySelected) currentFilters.limitAdjustment = 0;

            loadBankFilter();

            currentPage = 1;
            loadData();
        });
    }

    if (adjustPlusBtn) {
        adjustPlusBtn.addEventListener('click', () => {
            const amount = parseInt(adjustInput.value) || 1;
            currentFilters.limitAdjustment += amount;
            loadData();
        });
    }

    if (adjustMinusBtn) {
        adjustMinusBtn.addEventListener('click', () => {
            const amount = parseInt(adjustInput.value) || 1;
            currentFilters.limitAdjustment -= amount;
            loadData();
        });
    }

    if (importBtn) {
        importBtn.addEventListener('click', () => {
            if (importModal) {
                importForm.reset();
                importStatus.innerHTML = '';
                importModal.classList.remove('hidden');
            }
        });
    }
    if (closeImportModalBtn) {
        closeImportModalBtn.addEventListener('click', () => importModal.classList.add('hidden'));
    }

    if (importForm) {
        importForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!importFileInput.files || importFileInput.files.length === 0) {
                showToast('error', 'Silakan pilih file untuk diunggah.');
                return;
            }
            const formData = new FormData(importForm);
            const submitButton = importForm.querySelector('button[type="submit"]');

            submitButton.disabled = true;
            submitButton.innerHTML = `<i class="fas fa-spinner fa-spin mr-2"></i> Mengunggah...`;

            importStatus.innerHTML = `
                <div class="w-full bg-gray-200 rounded-full h-4 mb-2 overflow-hidden">
                    <div id="pbb-progress-bar" class="bg-blue-600 h-4 rounded-full transition-all duration-300" style="width: 0%"></div>
                </div>
                <div class="flex justify-between text-xs text-gray-600">
                    <span id="pbb-progress-text">Menyiapkan...</span>
                    <span id="pbb-progress-percent">0%</span>
                </div>
            `;

            const progressBar = document.getElementById('pbb-progress-bar');
            const progressText = document.getElementById('pbb-progress-text');
            const progressPercent = document.getElementById('pbb-progress-percent');
            let progressInterval;

            const startPolling = () => {
                progressInterval = setInterval(async () => {
                    try {
                        const res = await fetch('api.php?module=data_pbb&action=check_progress');
                        if (res.ok) {
                            const data = await res.json();
                            const percent = data.percent || 0;
                            const processed = data.processed || 0;
                            const total = data.total || 0;

                            if (total === 0) {
                                if (progressText) progressText.innerText = `Menganalisis struktur Excel...`;
                                if (progressBar) {
                                    progressBar.style.width = '100%';
                                    progressBar.classList.add('animate-pulse', 'bg-blue-400');
                                }
                            } else {
                                if (progressBar) {
                                    progressBar.classList.remove('animate-pulse', 'bg-blue-400');
                                    progressBar.style.width = `${percent}%`;
                                }
                                if (progressPercent) progressPercent.innerText = `${percent}%`;
                                if (progressText) progressText.innerText = `Memproses DB: ${formatNum(processed)} dari ${formatNum(total)}...`;
                            }
                        }
                    } catch (err) { }
                }, 1000);
            };

            const uploadFile = () => {
                return new Promise((resolve, reject) => {
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'api.php?module=data_pbb', true);
                    xhr.upload.onprogress = (e) => {
                        if (e.lengthComputable) {
                            const percentComplete = Math.round((e.loaded / e.total) * 100);
                            if (progressBar) progressBar.style.width = `${percentComplete}%`;
                            if (progressPercent) progressPercent.innerText = `${percentComplete}%`;
                            if (progressText) progressText.innerText = `Mengunggah ke server...`;
                        }
                    };
                    xhr.upload.onload = () => {
                        if (progressText) progressText.innerText = `Membaca Excel...`;
                        if (progressBar) progressBar.classList.add('animate-pulse');
                        startPolling();
                    };
                    xhr.onload = () => xhr.status >= 200 && xhr.status < 300 ? resolve(JSON.parse(xhr.responseText)) : reject(JSON.parse(xhr.responseText));
                    xhr.onerror = () => reject(new Error('Network Error'));
                    xhr.send(formData);
                });
            };

            try {
                const result = await uploadFile();
                clearInterval(progressInterval);
                if (progressBar) {
                    progressBar.style.width = `100%`;
                    progressBar.classList.remove('animate-pulse', 'bg-blue-400');
                }
                if (progressPercent) progressPercent.innerText = `100%`;
                if (progressText) progressText.innerText = `Selesai!`;
                showToast('success', result.message || 'Impor berhasil');
                setTimeout(() => {
                    if (importModal) importModal.classList.add('hidden');
                    importStatus.innerHTML = '';
                }, 2000);
                await loadBankFilter();
                loadData();
            } catch (error) {
                clearInterval(progressInterval);
                showToast('error', `Gagal Impor! ${error.message}`);
                importStatus.innerHTML = `<div class="p-3 text-sm text-red-700 bg-red-100 rounded-lg">${error.message}</div>`;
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
                text: `Ini akan menghapus semua data PBB untuk tahun ${SELECTED_YEAR}. Tindakan ini tidak dapat dibatalkan.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            });

            if (isConfirmed) {
                try {
                    const response = await fetch(`api.php?module=data_pbb`, { method: 'DELETE' });
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message);
                    showToast('success', result.message);

                    await loadBankFilter();
                    loadData();

                } catch (error) {
                    showToast('error', `Gagal Hapus! ${error.message}`);
                }
            }
        });
    }

    if (groupTemplateSelect) {
        groupTemplateSelect.addEventListener('change', (e) => {
            const selectedGroup = e.target.value;
            if (selectedGroup && bankGroups[selectedGroup] && bankTomSelect) {
                const banksToSelect = bankGroups[selectedGroup];
                bankTomSelect.setValue(banksToSelect, true);
                currentFilters.bankFilters = banksToSelect;
                currentPage = 1;
                loadData();
                e.target.value = '';
                showToast('info', `Filter diatur ke grup ${selectedGroup.toUpperCase()}.`, 2000);
            }
        });
    }

    if (clearBankFilterBtn) {
        clearBankFilterBtn.addEventListener('click', () => {
            if (bankTomSelect) {
                bankTomSelect.clear();
                showToast('info', 'Filter bank telah dibersihkan.', 1500);
            }
        });
    }

    loadData();
    loadBankFilter();
}