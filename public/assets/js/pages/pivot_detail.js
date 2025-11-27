function initPivotDetailPage() {
    const tableBody = document.getElementById('detail-table-body');
    const grandTotalEl = document.getElementById('detail-grand-total');
    const titleEl = document.getElementById('detail-title');
    const subtitleEl = document.getElementById('detail-subtitle');
    const rekeningInfoEl = document.getElementById('detail-rekening-info');

    const fab = document.getElementById('pivot-detail-fab');
    const fabIcon = document.getElementById('pivot-detail-fab-icon');
    const controlsPanel = document.getElementById('pivot-detail-controls-panel');
    const searchInput = document.getElementById('detailSearchInput');
    const dateRangeInput = document.getElementById('detailDateRange');
    const clearDateFilterBtn = document.getElementById('clearDetailDateFilter');
    const exportBtn = document.getElementById('exportDetailBtn');
    const rekeningFilterSelect = document.getElementById('detailRekeningFilter');

    const detailCountDisplay = document.getElementById('detail-count-display');
    const detailCountTotal = document.getElementById('detail-count-total');

    let allDetailData = [];
    let currentFilters = {
        search: '',
        startDate: '',
        endDate: '',
        rekening: []
    };
    let pageTitle = 'Detail Transaksi';
    let pageSubtitle = '';
    let dateRangePicker = null;
    let rekeningTomSelect = null;
    let debounceTimer;

    function escapeHTML(str) {
        if (str === null || str === undefined) {
            return '';
        }
        return str.toString()
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    const formatDate = (date) => {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    };

    function renderDetailTable(dataToRender) {
        if (!tableBody || !grandTotalEl) return;

        let totalDetail = 0;
        let rowsHtml = '';

        if (dataToRender.length === 0) {
            rowsHtml = `<tr><td colspan="5" class="p-8 text-center text-gray-500">Tidak ada data yang cocok dengan filter.</td></tr>`;
        } else {
            rowsHtml = dataToRender.map((row, index) => {
                const jumlah = parseFloat(row.jumlah);
                totalDetail += jumlah;
                return `
                    <tr class="hover:bg-gray-100 ${index % 2 === 0 ? 'bg-white' : 'bg-gray-50'}">
                        <td class="px-6 py-3 text-sm text-gray-500 whitespace-nowrap">${escapeHTML(row.tgl_posting)}</td>
                        <td class="px-6 py-3 text-sm text-gray-500 whitespace-nowrap">${escapeHTML(row.tgl_valuta)}</td>
                        <td class="px-6 py-3 text-sm text-gray-900">${escapeHTML(row.keterangan)}</td>
                        <td class="px-6 py-3 text-sm text-gray-500">${escapeHTML(row.nama_rekening)}</td>
                        <td class="px-6 py-3 text-sm text-right font-mono">${formatCurrency(jumlah)}</td>
                    </tr>
                `;
            }).join('');
        }

        tableBody.innerHTML = rowsHtml;
        grandTotalEl.textContent = formatCurrency(totalDetail);
    }

    function applyFilters() {
        const searchTerm = currentFilters.search.toLowerCase();

        const filteredData = allDetailData.filter(row => {
            const searchMatch = (
                row.keterangan.toLowerCase().includes(searchTerm) ||
                (row.nama_rekening && row.nama_rekening.toLowerCase().includes(searchTerm)) ||
                row.jumlah.toString().includes(searchTerm)
            );

            let dateMatch = true;
            if (currentFilters.startDate && currentFilters.endDate) {
                dateMatch = row.tgl_posting >= currentFilters.startDate && row.tgl_posting <= currentFilters.endDate;
            }

            let rekeningMatch = true;
            if (currentFilters.rekening.length > 0) {
                rekeningMatch = currentFilters.rekening.includes(row.nama_rekening);
            }

            return searchMatch && dateMatch && rekeningMatch;
        });

        if (detailCountDisplay) {
            detailCountDisplay.textContent = filteredData.length;
        }
        if (detailCountTotal) {
            detailCountTotal.textContent = allDetailData.length;
        }

        renderDetailTable(filteredData);
    }

    function exportToExcel() {
        if (typeof XLSX === 'undefined') {
            showToast('error', 'Gagal memuat library ekspor. Coba muat ulang.');
            return;
        }

        const dataToExport = [];
        let total = 0;

        const skpdTitle = titleEl ? titleEl.textContent : 'Laporan';
        const rekeningInfo = rekeningInfoEl ? rekeningInfoEl.textContent : '';
        const subtitleInfo = subtitleEl ? subtitleEl.textContent : '';

        dataToExport.push([skpdTitle]);
        if (rekeningInfo) dataToExport.push([rekeningInfo]);
        dataToExport.push([subtitleInfo]);
        dataToExport.push([]);
        dataToExport.push([
            "Tgl Posting",
            "Tgl Valuta",
            "Keterangan",
            "Nama Rekening",
            "Jumlah (Rp)"
        ]);

        const searchTerm = currentFilters.search.toLowerCase();
        allDetailData.filter(row => {
            let searchMatch = (
                row.keterangan.toLowerCase().includes(searchTerm) ||
                (row.nama_rekening && row.nama_rekening.toLowerCase().includes(searchTerm)) ||
                row.jumlah.toString().includes(searchTerm)
            );
            let dateMatch = true;
            if (currentFilters.startDate && currentFilters.endDate) {
                dateMatch = row.tgl_posting >= currentFilters.startDate && row.tgl_posting <= currentFilters.endDate;
            }
            let rekeningMatch = true;
            if (currentFilters.rekening.length > 0) {
                rekeningMatch = currentFilters.rekening.includes(row.nama_rekening);
            }
            return searchMatch && dateMatch && rekeningMatch;
        }).forEach(row => {
            const jumlah = parseFloat(row.jumlah);
            total += jumlah;
            dataToExport.push([
                row.tgl_posting,
                row.tgl_valuta,
                row.keterangan,
                row.nama_rekening,
                jumlah
            ]);
        });

        dataToExport.push([]);
        dataToExport.push([null, null, null, "Grand Total", total]);

        const ws = XLSX.utils.aoa_to_sheet(dataToExport);

        ws['!cols'] = [
            { wch: 12 },
            { wch: 12 },
            { wch: 70 },
            { wch: 40 },
            { wch: 20 }
        ];

        const totalRowIndex = dataToExport.length;
        for (let i = 5; i <= totalRowIndex; i++) {
            const cellRef = `E${i}`;
            if (ws[cellRef]) {
                ws[cellRef].t = 'n';
                ws[cellRef].z = '#,##0.00';
            }
        }

        const totalCellRef = `E${totalRowIndex}`;
        if (ws[totalCellRef]) {
            ws[totalCellRef].t = 'n';
            ws[totalCellRef].z = '#,##0.00';
        }
        const totalLabelCellRef = `D${totalRowIndex}`;
        if (ws[totalLabelCellRef]) {
            ws[totalLabelCellRef].s = { font: { bold: true }, alignment: { horizontal: 'right' } };
        }

        ws['!merges'] = [
            { s: { r: 0, c: 0 }, e: { r: 0, c: 4 } },
            { s: { r: 1, c: 0 }, e: { r: 1, c: 4 } },
            { s: { r: 2, c: 0 }, e: { r: 2, c: 4 } }
        ];

        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "DetailPivot");
        XLSX.writeFile(wb, `pivot_detail_${new Date().toISOString().slice(0, 10)}.xlsx`);

        showToast('success', 'Ekspor XLSX berhasil diunduh!');
    }

    async function loadDetailData() {
        if (!tableBody || !grandTotalEl || !titleEl || !subtitleEl || !rekeningInfoEl) return;

        try {
            const urlParams = new URLSearchParams(window.location.search);
            const filterBase64 = urlParams.get('filter');
            pageTitle = decodeURIComponent(urlParams.get('title') || 'Detail Transaksi');
            pageSubtitle = decodeURIComponent(urlParams.get('subtitle') || `Detail Transaksi (${selectedYear})`);

            if (!filterBase64) {
                throw new Error('Filter tidak ditemukan di URL.');
            }

            const filters = JSON.parse(atob(filterBase64));
            const filterString = encodeURIComponent(JSON.stringify(filters));

            let skpdTitle = 'Detail Laporan';
            let rekeningTitle = '';

            if (pageTitle.includes('|')) {
                const parts = pageTitle.split('|');
                skpdTitle = parts[0].replace('SKPD:', '').trim();
                rekeningTitle = parts[1].replace('Rek:', '').trim();
            } else if (pageTitle.includes('SKPD:')) {
                skpdTitle = pageTitle.replace('SKPD:', '').trim();
                rekeningTitle = 'Semua Rekening';
            } else {
                skpdTitle = pageTitle;
            }

            titleEl.textContent = escapeHTML(skpdTitle);
            rekeningInfoEl.textContent = escapeHTML(rekeningTitle);
            subtitleEl.textContent = escapeHTML(pageSubtitle);

            const response = await fetch(`api.php?module=pivot_detail&filters=${filterString}`);
            if (!response.ok) {
                const err = await response.json();
                throw new Error(err.message || `HTTP error! status: ${response.status}`);
            }
            allDetailData = await response.json();

            if (rekeningFilterSelect) {
                const rekeningUnik = [...new Set(allDetailData.map(item => item.nama_rekening || '(Kosong)'))];
                const options = rekeningUnik.map(rek => ({ value: rek, text: rek }));

                rekeningTomSelect = new TomSelect(rekeningFilterSelect, {
                    plugins: ['remove_button'],
                    options: options,
                    onChange: (value) => {
                        currentFilters.rekening = value;
                        applyFilters();
                    }
                });
                window.tomSelectInstances.push(rekeningTomSelect);
            }

            applyFilters();

        } catch (error) {
            console.error('Gagal memuat detail pivot:', error);
            tableBody.innerHTML = `<tr><td colspan="5" class="p-8 text-center text-red-500">${error.message}</td></tr>`;
            grandTotalEl.textContent = 'Error';
            if (titleEl) titleEl.textContent = 'Gagal Memuat Data';
        }
    }

    if (fab) {
        fab.addEventListener('click', () => {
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

    if (searchInput) {
        searchInput.addEventListener('keyup', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                currentFilters.search = searchInput.value;
                applyFilters();
            }, 300);
        });
    }

    if (dateRangeInput) {
        dateRangePicker = flatpickr(dateRangeInput, {
            mode: "range",
            dateFormat: "Y-m-d",
            onClose: function (selectedDates) {
                if (selectedDates.length === 2) {
                    currentFilters.startDate = formatDate(selectedDates[0]);
                    currentFilters.endDate = formatDate(selectedDates[1]);
                    applyFilters();
                    if (clearDateFilterBtn) clearDateFilterBtn.classList.remove('hidden');
                }
            }
        });
    }

    if (clearDateFilterBtn) {
        clearDateFilterBtn.addEventListener('click', () => {
            if (dateRangePicker) dateRangePicker.clear();
            currentFilters.startDate = '';
            currentFilters.endDate = '';
            applyFilters();
            clearDateFilterBtn.classList.add('hidden');
        });
    }

    if (exportBtn) {
        exportBtn.addEventListener('click', exportToExcel);
    }

    loadDetailData();
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('detail-table-body')) {
        initPivotDetailPage();
    }
});