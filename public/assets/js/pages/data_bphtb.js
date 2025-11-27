document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('bphtb-table-body')) initDataBphtbPage();
});

function initDataBphtbPage() {
    const tableBody = document.getElementById('bphtb-table-body');
    const els = {
        totalPokok: document.getElementById('header-total-pokok'),
        totalDenda: document.getElementById('header-total-denda'),
        totalRecords: document.getElementById('bphtb-total-records'),
        totalPembayaran: document.getElementById('bphtb-total-pembayaran'),
        importBtn: document.getElementById('importBphtbBtn'),
        deleteBtn: document.getElementById('deleteBphtbBtn'),
        importModal: document.getElementById('importBphtbModal'),
        importForm: document.getElementById('importBphtbForm'),
        closeImportBtn: document.getElementById('closeImportBphtbModalBtn'),
        importStatus: document.getElementById('importBphtbStatus'),
        importFile: document.getElementById('import_bphtb_file'),
        fab: document.getElementById('bphtb-fab'),
        panel: document.getElementById('bphtb-controls-panel'),
        dateInput: document.getElementById('bphtb-date-range'),
        clearDateBtn: document.getElementById('clear-bphtb-date-filter'),
        timeSelect: document.getElementById('bphtb-time-filter'),
        ketSelect: document.getElementById('bphtb-ket-filter'),
        clearKetBtn: document.getElementById('clear-ket-filter'),
        adjContainer: document.getElementById('bphtb-adjust-container'),
        adjInput: document.getElementById('bphtb-adjust-input'),
        adjPlus: document.getElementById('bphtb-adjust-plus'),
        adjMinus: document.getElementById('bphtb-adjust-minus'),
        adjStatus: document.getElementById('bphtb-adjust-status'),
        templateSelect: document.getElementById('bphtb-group-template'),
        pagination: document.getElementById('bphtb-pagination')
    };

    let state = {
        page: 1,
        filters: {
            startDate: '',
            endDate: '',
            ketFilters: [],
            timeFilter: 'semua',
            limitAdjustment: 0
        },
        isSingleDay: false,
        ketTomSelect: null
    };

    const formatMoney = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(val || 0);
    const formatNum = (val) => new Intl.NumberFormat('id-ID').format(val || 0);
    const formatDateLocal = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;

    const loadData = async () => {
        const spinner = `<i class="fas fa-spinner fa-spin"></i>`;
        tableBody.innerHTML = `<tr><td colspan="6" class="text-center py-10"><i class="fas fa-spinner fa-spin text-gray-400 text-2xl"></i></td></tr>`;
        if (els.totalPokok) els.totalPokok.innerHTML = spinner;
        if (els.totalDenda) els.totalDenda.innerHTML = spinner;

        const query = new URLSearchParams({
            module: 'data_bphtb',
            page: state.page,
            startDate: state.filters.startDate,
            endDate: state.filters.endDate,
            ketFilters: JSON.stringify(state.filters.ketFilters),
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
            if (els.totalPokok) { els.totalPokok.textContent = formatMoney(data.total_pokok); els.totalPokok.dataset.rawValue = data.total_pokok; }
            if (els.totalDenda) { els.totalDenda.textContent = formatMoney(data.total_denda); els.totalDenda.dataset.rawValue = data.total_denda; }

            if (!data.data || data.data.length === 0) {
                tableBody.innerHTML = `<tr><td colspan="6" class="text-center py-10 text-gray-500">Tidak ada data yang ditemukan.</td></tr>`;
            } else {
                tableBody.innerHTML = data.data.map(row => `
                    <tr class="hover:bg-gray-50 text-sm text-gray-700 border-b">
                        <td class="px-4 py-3 whitespace-nowrap">${row.tgl_pembayaran || '-'}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">${row.nama_wp || '-'}</td>
                        <td class="px-4 py-3"><span class="px-2 py-1 bg-blue-50 text-blue-700 rounded-md text-xs font-semibold">${row.keterangan || '-'}</span></td>
                        <td class="px-4 py-3 text-right font-mono">${formatMoney(row.pokok)}</td>
                        <td class="px-4 py-3 text-right font-mono text-red-600">${formatMoney(row.denda)}</td>
                        <td class="px-4 py-3 text-right font-bold font-mono">${formatMoney(row.total_bayar)}</td>
                    </tr>
                `).join('');
            }

            if (state.isSingleDay) {
                if (els.adjStatus) els.adjStatus.textContent = data.adjustmentMessage || 'Gunakan +/- untuk menyesuaikan data.';
                els.pagination.innerHTML = '';
                els.adjPlus.disabled = !data.canAdjustPlus;
                els.adjMinus.disabled = !data.canAdjustMinus;
            } else {
                if (els.adjStatus) els.adjStatus.textContent = 'Hanya aktif jika 1 tanggal dipilih.';
                renderPagination(data.total_pages, data.current_page);
            }
        } catch (err) {
            console.error(err);
            if (els.totalPokok) els.totalPokok.textContent = 'Rp 0';
            tableBody.innerHTML = `<tr><td colspan="6" class="text-center py-10 text-red-500">${err.message}</td></tr>`;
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
            if (!isDisabled) btn.addEventListener('click', () => { state.page = parseInt(pageNum); loadData(); });
            return btn;
        };
        els.pagination.appendChild(createButton('<i class="fas fa-angle-left"></i>', page - 1, page === 1));
        els.pagination.appendChild(createButton(`${page} / ${totalPages}`, page, true, true));
        els.pagination.appendChild(createButton('<i class="fas fa-angle-right"></i>', page + 1, page === totalPages));
    };

    const initKeterangan = async () => {
        try {
            const q = new URLSearchParams({ startDate: state.filters.startDate, endDate: state.filters.endDate });
            const res = await fetch(`api.php?module=bphtb_keterangan&${q}`);
            if (!res.ok) return;
            const items = await res.json();

            if (state.ketTomSelect) {
                state.ketTomSelect.clearOptions();
                state.ketTomSelect.addOption(items);
                state.ketTomSelect.refreshOptions(false);
            } else {
                state.ketTomSelect = new TomSelect(els.ketSelect, {
                    valueField: 'value',
                    labelField: 'text',
                    searchField: ['text'],
                    options: items,
                    plugins: ['remove_button'],
                    placeholder: 'Pilih Keterangan...',
                    onChange: (val) => {
                        state.filters.ketFilters = val;
                        state.page = 1;
                        loadData();
                    }
                });
            }
        } catch (e) { }
    };

    if (els.templateSelect) {
        els.templateSelect.addEventListener('change', (e) => {
            const tpl = e.target.value;
            if (!state.ketTomSelect) return;

            const targetGroup = [
                "Pemberian hak baru sebagai kelanjutan pelepasan hak",
                "Pemberian hak baru diluar pelepasan hak"
            ];

            const allOptions = Object.keys(state.ketTomSelect.options);
            let selectedValues = [];

            if (tpl === 'pemberian_hak') {
                targetGroup.forEach(item => {
                    if (!state.ketTomSelect.options[item]) {
                        state.ketTomSelect.addOption({ value: item, text: item });
                    }
                    selectedValues.push(item);
                });

            } else if (tpl === 'pemindahan_hak') {
                selectedValues = allOptions.filter(opt => !targetGroup.includes(opt));

                if (selectedValues.length === 0) {
                    const dummy = "___NO_DATA___";
                    state.ketTomSelect.addOption({ value: dummy, text: "Tidak ada data yang sesuai" });
                    selectedValues.push(dummy);
                }
            }

            state.ketTomSelect.setValue(selectedValues);
            e.target.value = '';

            if (selectedValues.length > 0) {
                if (typeof showToast === 'function') showToast('info', 'Filter template diterapkan.');
            }
        });
    }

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
                    initKeterangan();
                    state.page = 1; loadData();
                }
            }
        });
    }

    if (els.clearDateBtn) els.clearDateBtn.onclick = () => { els.dateInput._flatpickr.clear(); state.filters.startDate = ''; state.filters.endDate = ''; state.isSingleDay = false; els.adjContainer.classList.add('opacity-50', 'pointer-events-none'); els.clearDateBtn.classList.add('hidden'); initKeterangan(); loadData(); };
    if (els.timeSelect) els.timeSelect.onchange = (e) => { state.filters.timeFilter = e.target.value; state.filters.limitAdjustment = 0; loadData(); };
    if (els.adjPlus) els.adjPlus.onclick = () => { state.filters.limitAdjustment += parseInt(els.adjInput.value); loadData(); };
    if (els.adjMinus) els.adjMinus.onclick = () => { state.filters.limitAdjustment -= parseInt(els.adjInput.value); loadData(); };
    if (els.clearKetBtn) els.clearKetBtn.onclick = () => state.ketTomSelect?.clear();

    if (els.importBtn) els.importBtn.onclick = () => { els.importForm.reset(); els.importStatus.innerHTML = ''; els.importModal.classList.remove('hidden'); };
    if (els.closeImportBtn) els.closeImportBtn.onclick = () => els.importModal.classList.add('hidden');

    if (els.importForm) {
        els.importForm.onsubmit = async (e) => {
            e.preventDefault();
            if (!els.importFile.files.length) return alert('Pilih file!');
            const formData = new FormData(els.importForm);
            const btn = els.importForm.querySelector('button[type="submit"]');
            btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Mengunggah...';
            els.importStatus.innerHTML = `<div class="w-full bg-gray-200 rounded-full h-4 mb-1 overflow-hidden"><div id="pb-bar" class="bg-blue-600 h-4 w-0 transition-all"></div></div><div class="flex justify-between text-xs text-gray-600"><span id="pb-text">Memulai...</span><span id="pb-pct">0%</span></div>`;
            const bar = document.getElementById('pb-bar'), txt = document.getElementById('pb-text'), pct = document.getElementById('pb-pct');

            let poller = setInterval(async () => {
                try {
                    const res = await fetch('api.php?module=data_bphtb&action=check_progress');
                    const p = await res.json();
                    if (p.total > 0) { bar.style.width = `${p.percent}%`; pct.innerText = `${p.percent}%`; txt.innerText = `Memproses DB: ${formatNum(p.processed)} / ${formatNum(p.total)}`; }
                    else { txt.innerText = 'Menganalisis Excel...'; bar.classList.add('animate-pulse'); }
                } catch (e) { }
            }, 1000);

            try {
                await new Promise((resolve, reject) => {
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', 'api.php?module=data_bphtb', true);
                    xhr.upload.onprogress = (e) => { if (e.lengthComputable) { const p = Math.round((e.loaded / e.total) * 100); bar.style.width = `${p}%`; pct.innerText = `${p}%`; txt.innerText = 'Mengunggah...'; } };
                    xhr.onload = () => xhr.status === 200 ? resolve(JSON.parse(xhr.responseText)) : reject(JSON.parse(xhr.responseText));
                    xhr.onerror = () => reject({ message: 'Network Error' });
                    xhr.send(formData);
                });
                clearInterval(poller);
                bar.style.width = '100%'; bar.classList.remove('animate-pulse'); pct.innerText = '100%'; txt.innerText = 'Selesai!';
                if (typeof showToast === 'function') showToast('success', 'Data BPHTB berhasil diimpor.'); else alert('Sukses!');
                setTimeout(() => els.importModal.classList.add('hidden'), 1500);
                initKeterangan(); loadData();
            } catch (err) {
                clearInterval(poller);
                els.importStatus.innerHTML = `<div class="text-red-600 bg-red-50 p-2 rounded text-sm">${err.message || 'Gagal impor'}</div>`;
            } finally {
                btn.disabled = false; btn.innerHTML = '<i class="fas fa-upload mr-2"></i> Unggah';
            }
        };
    }

    if (els.deleteBtn) {
        els.deleteBtn.onclick = async () => {
            const res = await Swal.fire({ title: 'Hapus Data?', text: 'Semua data BPHTB tahun ini akan dihapus.', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33' });
            if (res.isConfirmed) {
                await fetch('api.php?module=data_bphtb', { method: 'DELETE' });
                if (typeof showToast === 'function') showToast('success', 'Data berhasil dihapus.');
                initKeterangan(); loadData();
            }
        };
    }

    const copyRawValueToClipboard = (element) => {
        const rawValue = element.dataset.rawValue;
        if (!rawValue) return;
        const temp = document.createElement('textarea');
        temp.value = parseFloat(rawValue).toFixed(0);
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        document.body.removeChild(temp);
        if (typeof showToast === 'function') showToast('success', 'Nilai disalin.');
    };

    if (els.totalPokok) els.totalPokok.addEventListener('click', () => copyRawValueToClipboard(els.totalPokok));
    if (els.totalDenda) els.totalDenda.addEventListener('click', () => copyRawValueToClipboard(els.totalDenda));

    initKeterangan();
    loadData();
}