document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('pjdl-table-body')) initDataPjdlPage();
});

function initDataPjdlPage() {
    const tableBody = document.getElementById('pjdl-table-body');
    const els = {
        totalPokok: document.getElementById('header-total-pokok'),
        totalDenda: document.getElementById('header-total-denda'),
        totalRecords: document.getElementById('pjdl-total-records'),
        totalPembayaran: document.getElementById('pjdl-total-pembayaran'),
        importBtn: document.getElementById('importPjdlBtn'),
        deleteBtn: document.getElementById('deletePjdlBtn'),
        importModal: document.getElementById('importPjdlModal'),
        importForm: document.getElementById('importPjdlForm'),
        closeImportBtn: document.getElementById('closeImportPjdlModalBtn'),
        importStatus: document.getElementById('importPjdlStatus'),
        importFile: document.getElementById('import_pjdl_file'),
        fab: document.getElementById('pjdl-fab'),
        panel: document.getElementById('pjdl-controls-panel'),
        dateInput: document.getElementById('pjdl-date-range'),
        clearDateBtn: document.getElementById('clear-pjdl-date-filter'),
        timeSelect: document.getElementById('pjdl-time-filter'),
        bankSelect: document.getElementById('pjdl-bank-filter'),
        clearBankBtn: document.getElementById('clear-bank-filter'),
        uraianSelect: document.getElementById('pjdl-uraian-filter'),
        clearUraianBtn: document.getElementById('clear-uraian-filter'),
        jenisSelect: document.getElementById('pjdl-jenis-filter'),
        clearJenisBtn: document.getElementById('clear-jenis-filter'),
        adjContainer: document.getElementById('pjdl-adjust-container'),
        adjInput: document.getElementById('pjdl-adjust-input'),
        adjPlus: document.getElementById('pjdl-adjust-plus'),
        adjMinus: document.getElementById('pjdl-adjust-minus'),
        adjStatus: document.getElementById('pjdl-adjust-status'),
        groupTemplateSelect: document.getElementById('pjdl-group-template'),
        pagination: document.getElementById('pjdl-pagination')
    };

    let state = {
        page: 1,
        filters: {
            startDate: '',
            endDate: '',
            bankFilters: [],
            jenisFilter: '',
            uraianFilter: '',
            timeFilter: 'semua',
            limitAdjustment: 0
        },
        isSingleDay: false,
        bankTomSelect: null,
        uraianTomSelect: null,
        jenisTomSelect: null
    };

    const bankGroups = {
        'pjdlu': [
            'Bank BJB - Internet Banking',
            'Bank BJB - Mobile Banking',
            'Bank BJB - TELER',
            'Bank BJB - Lainnya',
            'Bank BJB - POS'
        ]
    };

    const formatMoney = (val) => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(val || 0);

    const formatNum = (val) => new Intl.NumberFormat('id-ID').format(val || 0);

    const formatDateLocal = (date) => {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    };

    const loadData = async () => {
        const spinner = `<i class="fas fa-spinner fa-spin"></i>`;
        tableBody.innerHTML = `<tr><td colspan="7" class="text-center py-10"><i class="fas fa-spinner fa-spin text-gray-400 text-2xl"></i></td></tr>`;
        if (els.totalPokok) els.totalPokok.innerHTML = spinner;
        if (els.totalDenda) els.totalDenda.innerHTML = spinner;

        const query = new URLSearchParams({
            module: 'data_pjdl',
            page: state.page,
            startDate: state.filters.startDate,
            endDate: state.filters.endDate,
            bankFilters: JSON.stringify(state.filters.bankFilters),
            jenisFilter: state.filters.jenisFilter,
            uraianFilter: state.filters.uraianFilter,
            timeFilter: state.filters.timeFilter,
            limitAdjustment: state.isSingleDay ? state.filters.limitAdjustment : 0
        });

        try {
            const res = await fetch(`api.php?${query}`);
            const data = await res.json();

            if (!res.ok) throw new Error(data.message || 'Gagal memuat data');

            if (data.total_original_records !== undefined && data.total_original_records !== data.total_records) {
                const diff = data.total_records - data.total_original_records;
                const sign = diff > 0 ? '+' : '-';
                els.totalRecords.innerHTML = `${formatNum(data.total_records)} <span class="text-xs text-gray-500">(${formatNum(data.total_original_records)} ${sign} ${formatNum(Math.abs(diff))})</span>`;
            } else {
                els.totalRecords.textContent = formatNum(data.total_records);
            }

            els.totalPembayaran.textContent = formatMoney(data.total_pembayaran);

            if (els.totalPokok) {
                els.totalPokok.textContent = formatMoney(data.total_pokok);
                els.totalPokok.dataset.rawValue = data.total_pokok;
            }
            if (els.totalDenda) {
                els.totalDenda.textContent = formatMoney(data.total_denda);
                els.totalDenda.dataset.rawValue = data.total_denda;
            }

            if (!data.data || data.data.length === 0) {
                tableBody.innerHTML = `<tr><td colspan="7" class="text-center py-10 text-gray-500">Tidak ada data yang ditemukan.</td></tr>`;
            } else {
                tableBody.innerHTML = data.data.map(row => `
                    <tr class="hover:bg-gray-50 text-sm text-gray-700 border-b">
                        <td class="px-4 py-3 whitespace-nowrap">${row.tgl_pembayaran || '-'}</td>
                        <td class="px-4 py-3">${row.jenis_pajak || '-'}</td>
                        <td class="px-4 py-3 cursor-pointer hover:text-blue-600 hover:bg-blue-50 transition-colors" 
                            onclick="copyText('${row.uraian_pajak}')" 
                            title="Klik untuk menyalin">
                            ${row.uraian_pajak || '-'}
                        </td>
                        <td class="px-4 py-3 text-right font-mono">${formatMoney(row.pokok)}</td>
                        <td class="px-4 py-3 text-right font-mono text-red-600">${formatMoney(row.denda)}</td>
                        <td class="px-4 py-3 text-right font-bold font-mono">${formatMoney(row.total_pembayaran)}</td>
                        <td class="px-4 py-3">${row.bank || '-'}</td>
                    </tr>
                `).join('');
            }

            if (state.isSingleDay) {
                if (els.adjStatus) {
                    els.adjStatus.textContent = data.adjustmentMessage || 'Gunakan +/- untuk menyesuaikan data.';
                }
                els.pagination.innerHTML = '';
                els.adjPlus.disabled = !data.canAdjustPlus;
                els.adjMinus.disabled = !data.canAdjustMinus;
            } else {
                if (els.adjStatus) {
                    els.adjStatus.textContent = 'Hanya aktif jika 1 tanggal dipilih.';
                }
                renderPagination(data.total_pages, data.current_page);
            }

        } catch (err) {
            if (els.totalPokok) els.totalPokok.textContent = 'Rp 0';
            if (els.totalDenda) els.totalDenda.textContent = 'Rp 0';
            if (els.totalRecords) els.totalRecords.textContent = '0';
            if (els.totalPembayaran) els.totalPembayaran.textContent = 'Rp 0';

            let msg = err.message;
            if (msg.includes('SQL')) msg = "Data belum tersedia (Tabel Database belum dibuat).";

            tableBody.innerHTML = `<tr><td colspan="7" class="text-center py-10 text-red-500">${msg}</td></tr>`;
        }
    };

    const renderPagination = (totalPages, page) => {
        if (!els.pagination) return;
        els.pagination.innerHTML = '';
        if (totalPages <= 1) return;

        const createButton = (text, pageNum, isDisabled = false, isActive = false) => {
            const btn = document.createElement('button');
            btn.innerHTML = text;
            btn.dataset.page = pageNum;
            btn.disabled = isDisabled;
            btn.className = `px-3 py-1 text-sm rounded-md ${isActive ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'} ${isDisabled ? 'opacity-50 cursor-not-allowed' : ''}`;

            if (!isDisabled) {
                btn.addEventListener('click', () => {
                    state.page = parseInt(pageNum);
                    loadData();
                });
            }
            return btn;
        };

        els.pagination.appendChild(createButton('<i class="fas fa-angle-left"></i>', page - 1, page === 1));
        els.pagination.appendChild(createButton(`${page} / ${totalPages}`, page, true, true));
        els.pagination.appendChild(createButton('<i class="fas fa-angle-right"></i>', page + 1, page === totalPages));
    };

    const initBanks = async () => {
        try {
            const q = new URLSearchParams({
                module: 'pjdl_banks',
                startDate: state.filters.startDate,
                endDate: state.filters.endDate,
                timeFilter: state.filters.timeFilter
            });
            const res = await fetch(`api.php?${q}`);
            if (!res.ok) return;
            const banks = await res.json();

            if (state.bankTomSelect) {
                const currentVal = state.bankTomSelect.getValue();

                state.bankTomSelect.clearOptions();
                state.bankTomSelect.addOption(banks);
                state.bankTomSelect.refreshOptions(false);

            } else {
                state.bankTomSelect = new TomSelect(els.bankSelect, {
                    valueField: 'value', labelField: 'text', searchField: ['text'], options: banks, plugins: ['remove_button'],
                    onChange: (val) => {
                        state.filters.bankFilters = val;
                        state.page = 1;
                        initJenis();
                        initUraian();
                        loadData();
                    }
                });
            }
        } catch (e) { console.error(e); }
    };

    const initJenis = async () => {
        try {
            const q = new URLSearchParams({
                startDate: state.filters.startDate,
                endDate: state.filters.endDate,
                bankFilters: JSON.stringify(state.filters.bankFilters)
            });
            const res = await fetch(`api.php?module=pjdl_jenis&${q}`);
            if (!res.ok) return;
            const items = await res.json();

            if (state.jenisTomSelect) state.jenisTomSelect.destroy();

            state.jenisTomSelect = new TomSelect(els.jenisSelect, {
                valueField: 'value', labelField: 'text', searchField: ['text'], options: items,
                placeholder: 'Pilih Jenis Pajak...',
                onChange: (val) => {
                    state.filters.jenisFilter = val;
                    state.filters.uraianFilter = '';

                    if (state.uraianTomSelect) state.uraianTomSelect.clear();

                    initUraian();
                    state.page = 1;
                    loadData();
                }
            });
        } catch (e) { console.error(e); }
    };

    const initUraian = async () => {
        try {
            const q = new URLSearchParams({
                startDate: state.filters.startDate,
                endDate: state.filters.endDate,
                jenisFilter: state.filters.jenisFilter,
                bankFilters: JSON.stringify(state.filters.bankFilters)
            });
            const res = await fetch(`api.php?module=pjdl_uraian&${q}`);
            if (!res.ok) return;
            const items = await res.json();

            if (state.uraianTomSelect) {
                state.uraianTomSelect.clearOptions();
                state.uraianTomSelect.addOption(items);
                state.uraianTomSelect.refreshOptions(false);
            } else {
                state.uraianTomSelect = new TomSelect(els.uraianSelect, {
                    valueField: 'value', labelField: 'text', searchField: ['text'], options: items,
                    placeholder: 'Pilih Uraian Pajak...',
                    onChange: (val) => { state.filters.uraianFilter = val; state.page = 1; loadData(); }
                });
            }
        } catch (e) { console.error(e); }
    };

    window.copyText = (text) => {
        if (!text) return;
        const temp = document.createElement('textarea');
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        try {
            document.execCommand('copy');
            if (typeof showToast === 'function') showToast('success', `Disalin: ${text}`);
        } catch (e) { }
        document.body.removeChild(temp);
    };

    if (els.fab) {
        els.fab.onclick = () => {
            const isHidden = els.panel.classList.contains('opacity-0');
            els.panel.classList.toggle('opacity-0', !isHidden);
            els.panel.classList.toggle('scale-95', !isHidden);
            els.panel.classList.toggle('pointer-events-none', !isHidden);
        };
    }

    if (els.dateInput) {
        flatpickr(els.dateInput, {
            mode: "range", dateFormat: "Y-m-d",
            onClose: (dates) => {
                if (dates.length === 2) {
                    const start = formatDateLocal(dates[0]);
                    const end = formatDateLocal(dates[1]);

                    state.filters.startDate = start;
                    state.filters.endDate = end;
                    state.isSingleDay = (start === end);

                    els.adjContainer.classList.toggle('opacity-50', !state.isSingleDay);
                    els.adjContainer.classList.toggle('pointer-events-none', !state.isSingleDay);
                    els.clearDateBtn.classList.remove('hidden');

                    initJenis();
                    initUraian();
                    initBanks();

                    state.page = 1; loadData();
                }
            }
        });
    }

    if (els.clearDateBtn) {
        els.clearDateBtn.onclick = () => {
            els.dateInput._flatpickr.clear();
            state.filters.startDate = ''; state.filters.endDate = '';
            state.isSingleDay = false;
            els.adjContainer.classList.add('opacity-50', 'pointer-events-none');
            els.clearDateBtn.classList.add('hidden');

            initJenis();
            initUraian();
            initBanks();

            loadData();
        };
    }

    if (els.timeSelect) els.timeSelect.onchange = (e) => {
        state.filters.timeFilter = e.target.value;
        state.filters.limitAdjustment = 0;
        initBanks();
        loadData();
    };

    if (els.adjPlus) els.adjPlus.onclick = () => { state.filters.limitAdjustment += parseInt(els.adjInput.value); loadData(); };
    if (els.adjMinus) els.adjMinus.onclick = () => { state.filters.limitAdjustment -= parseInt(els.adjInput.value); loadData(); };
    if (els.clearBankBtn) els.clearBankBtn.onclick = () => state.bankTomSelect?.clear();
    if (els.clearUraianBtn) els.clearUraianBtn.onclick = () => state.uraianTomSelect?.clear();
    if (els.clearJenisBtn) els.clearJenisBtn.onclick = () => state.jenisTomSelect?.clear();

    if (els.groupTemplateSelect) {
        els.groupTemplateSelect.addEventListener('change', (e) => {
            const selectedGroup = e.target.value;
            if (selectedGroup && bankGroups[selectedGroup] && state.bankTomSelect) {
                const banksToSelect = bankGroups[selectedGroup];
                state.bankTomSelect.setValue(banksToSelect, true);
                state.filters.bankFilters = banksToSelect;
                state.page = 1;

                initJenis();
                initUraian();

                loadData();
                e.target.value = '';
                showToast('info', `Filter diatur ke template ${selectedGroup.toUpperCase()}.`, 2000);
            }
        });
    }

    if (els.importBtn) els.importBtn.onclick = () => { els.importForm.reset(); els.importStatus.innerHTML = ''; els.importModal.classList.remove('hidden'); };
    if (els.closeImportBtn) els.closeImportBtn.onclick = () => els.importModal.classList.add('hidden');

    if (els.importForm) {
        els.importForm.onsubmit = async (e) => {
            e.preventDefault();
            if (!els.importFile.files.length) return alert('Pilih file!');

            const formData = new FormData(els.importForm);
            const btn = els.importForm.querySelector('button[type="submit"]');

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Mengunggah...';

            els.importStatus.innerHTML = `
                <div class="w-full bg-gray-200 rounded-full h-4 mb-1 overflow-hidden"><div id="pb-bar" class="bg-blue-600 h-4 w-0 transition-all"></div></div>
                <div class="flex justify-between text-xs text-gray-600"><span id="pb-text">Memulai...</span><span id="pb-pct">0%</span></div>
            `;
            const bar = document.getElementById('pb-bar'), txt = document.getElementById('pb-text'), pct = document.getElementById('pb-pct');

            let poller = setInterval(async () => {
                try {
                    const res = await fetch('api.php?module=data_pjdl&action=check_progress');
                    const p = await res.json();
                    if (p.total > 0) {
                        bar.style.width = `${p.percent}%`; pct.innerText = `${p.percent}%`;
                        txt.innerText = `Memproses DB: ${formatNum(p.processed)} / ${formatNum(p.total)}`;
                    } else {
                        txt.innerText = 'Menganalisis Excel...'; bar.classList.add('animate-pulse');
                    }
                } catch (e) { }
            }, 1000);

            try {
                await new Promise((resolve, reject) => {
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'api.php?module=data_pjdl', true);
                    xhr.upload.onprogress = (e) => {
                        if (e.lengthComputable) {
                            const p = Math.round((e.loaded / e.total) * 100);
                            bar.style.width = `${p}%`; pct.innerText = `${p}%`; txt.innerText = 'Mengunggah...';
                        }
                    };
                    xhr.onload = () => xhr.status === 200 ? resolve(JSON.parse(xhr.responseText)) : reject(JSON.parse(xhr.responseText));
                    xhr.onerror = () => reject({ message: 'Network Error' });
                    xhr.send(formData);
                });

                clearInterval(poller);
                bar.style.width = '100%'; bar.classList.remove('animate-pulse'); pct.innerText = '100%'; txt.innerText = 'Selesai!';

                if (typeof showToast === 'function') {
                    showToast('success', 'Data PJDL berhasil diimpor.');
                } else {
                    Swal.fire('Sukses', 'Data PJDL berhasil diimpor.', 'success');
                }

                setTimeout(() => els.importModal.classList.add('hidden'), 1500);
                initBanks(); initUraian(); initJenis(); loadData();

            } catch (err) {
                clearInterval(poller);
                els.importStatus.innerHTML = `<div class="text-red-600 bg-red-50 p-2 rounded text-sm">${err.message || 'Gagal impor'}</div>`;
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-upload mr-2"></i> Unggah';
            }
        };
    }

    if (els.deleteBtn) {
        els.deleteBtn.onclick = async () => {
            const res = await Swal.fire({ title: 'Hapus Data?', text: 'Semua data PJDL tahun ini akan dihapus permanen.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33' });
            if (res.isConfirmed) {
                await fetch('api.php?module=data_pjdl', { method: 'DELETE' });

                if (typeof showToast === 'function') {
                    showToast('success', 'Data berhasil dihapus.');
                } else {
                    Swal.fire('Terhapus!', 'Data berhasil dihapus.', 'success');
                }

                initBanks(); initUraian(); initJenis(); loadData();
            }
        };
    }

    const copyRawValueToClipboard = (element) => {
        const rawValue = element.dataset.rawValue;
        if (rawValue === undefined || rawValue === null) return;
        const cleanedValue = parseFloat(rawValue).toFixed(0);
        const tempTextArea = document.createElement('textarea');
        tempTextArea.value = cleanedValue;
        tempTextArea.style.position = 'fixed';
        tempTextArea.style.left = '-9999px';
        document.body.appendChild(tempTextArea);
        tempTextArea.select();
        try {
            document.execCommand('copy');
            if (typeof showToast === 'function') showToast('success', 'Nilai disalin ke clipboard.');
        } catch (err) { }
        document.body.removeChild(tempTextArea);
    };

    if (els.totalPokok) els.totalPokok.addEventListener('click', () => copyRawValueToClipboard(els.totalPokok));
    if (els.totalDenda) els.totalDenda.addEventListener('click', () => copyRawValueToClipboard(els.totalDenda));

    initBanks();
    initUraian();
    initJenis();
    loadData();
}