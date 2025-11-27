function initPivotPage() {
    const pivotJenis = document.getElementById('pivotJenis');
    const filterTahunan = document.getElementById('filter-tahunan');
    const filterBulanan = document.getElementById('filter-bulanan');
    const filterTriwulan = document.getElementById('filter-triwulan');
    const filterSemester = document.getElementById('filter-semester');
    const filterCustom = document.getElementById('filter-custom');
    const terapkanFilterPivot = document.getElementById('terapkanFilterPivot');

    const tableBody = document.getElementById('pivot-table-body');
    const grandTotalEl = document.getElementById('pivot-grand-total');

    let customMonthSelect = null;

    if (document.getElementById('pivotCustom')) {
        customMonthSelect = new TomSelect('#pivotCustom', {
            plugins: ['remove_button'],
            options: [
                { value: '1', text: 'Januari' }, { value: '2', text: 'Februari' },
                { value: '3', text: 'Maret' }, { value: '4', text: 'April' },
                { value: '5', text: 'Mei' }, { value: '6', text: 'Juni' },
                { value: '7', text: 'Juli' }, { value: '8', text: 'Agustus' },
                { value: '9', text: 'September' }, { value: '10', text: 'Oktober' },
                { value: '11', text: 'November' }, { value: '12', text: 'Desember' }
            ],
        });
        window.tomSelectInstances.push(customMonthSelect);
    }

    function updateFilterVisibility() {
        const jenis = pivotJenis ? pivotJenis.value : 'tahunan';

        if (filterTahunan) filterTahunan.classList.toggle('hidden', jenis !== 'tahunan');
        if (filterBulanan) filterBulanan.classList.toggle('hidden', jenis !== 'bulanan');
        if (filterTriwulan) filterTriwulan.classList.toggle('hidden', jenis !== 'triwulan');
        if (filterSemester) filterSemester.classList.toggle('hidden', jenis !== 'semester');
        if (filterCustom) filterCustom.classList.toggle('hidden', jenis !== 'custom');
    }

    function renderPivotTable(data) {
        if (!tableBody) return;
        tableBody.innerHTML = '';

        if (Object.keys(data).length === 0) {
            tableBody.innerHTML = `<tr><td colspan="2" class="p-8 text-center text-gray-500">Tidak ada data ditemukan untuk periode yang dipilih.</td></tr>`;
            return;
        }

        Object.keys(data).forEach(skpd_id => {
            const skpd = data[skpd_id];

            const skpdRow = document.createElement('tr');
            skpdRow.className = 'bg-gray-100 font-semibold hover:bg-gray-200 cursor-pointer';
            skpdRow.dataset.skpdId = skpd_id;
            const skpdTitle = `SKPD: ${escapeHTML(skpd.nama_skpd)}`;
            skpdRow.innerHTML = `
                <td class="px-4 py-3">
                    <i class="fas fa-chevron-right fa-fw text-xs mr-2 transition-transform"></i>
                    ${escapeHTML(skpd.nama_skpd)}
                </td>
                <td class="px-6 py-3 text-right font-mono text-blue-600 hover:underline pivot-amount-cell" 
                    data-skpd-id="${escapeHTML(skpd_id)}" 
                    data-rekening-kode=""
                    data-title="${skpdTitle}">
                    ${formatCurrency(skpd.total_skpd)}
                </td>
            `;
            tableBody.appendChild(skpdRow);

            skpd.rekening.forEach(rek => {
                const rekRow = document.createElement('tr');
                rekRow.className = 'hidden rekon-detail-row';
                rekRow.dataset.parentSkpd = skpd_id;
                const rekTitle = `SKPD: ${escapeHTML(skpd.nama_skpd)} | Rek: ${escapeHTML(rek.kode_rekening)} - ${escapeHTML(rek.nama_rekening)}`;
                rekRow.innerHTML = `
                    <td class="pl-12 pr-6 py-2 text-sm">
                        <div class="text-gray-900">${escapeHTML(rek.kode_rekening)}</div>
                        <div class="text-xs text-gray-600">${escapeHTML(rek.nama_rekening)}</div>
                    </td>
                    <td class="px-6 py-2 text-right text-sm font-mono text-blue-600 hover:underline pivot-amount-cell"
                        data-skpd-id="${escapeHTML(skpd_id)}"
                        data-rekening-kode="${escapeHTML(rek.kode_rekening)}"
                        data-title="${rekTitle}">
                        ${formatCurrency(rek.total_rekening)}
                    </td>
                `;
                tableBody.appendChild(rekRow);
            });
        });
    }

    function getCurrentFilters() {
        const filters = {
            type: pivotJenis ? pivotJenis.value : 'tahunan',
        };

        switch (filters.type) {
            case 'bulanan':
                const pivotBulan = document.getElementById('pivotBulan');
                filters.months = [pivotBulan ? pivotBulan.value : '1'];
                break;
            case 'triwulan':
                const pivotTriwulan = document.getElementById('pivotTriwulan');
                filters.quarter = pivotTriwulan ? pivotTriwulan.value : '1';
                break;
            case 'semester':
                const pivotSemester = document.getElementById('pivotSemester');
                filters.semester = pivotSemester ? pivotSemester.value : '1';
                break;
            case 'custom':
                filters.months = customMonthSelect ? customMonthSelect.getValue() : [];
                break;
        }
        return filters;
    }

    function getFilterSubtitle(filters) {
        switch (filters.type) {
            case 'bulanan':
                const pivotBulan = document.getElementById('pivotBulan');
                const bulanText = pivotBulan ? pivotBulan.options[pivotBulan.selectedIndex].text : '';
                return `Bulan: ${bulanText} (${selectedYear})`;
            case 'triwulan':
                const pivotTriwulan = document.getElementById('pivotTriwulan');
                const triwulanText = pivotTriwulan ? pivotTriwulan.options[pivotTriwulan.selectedIndex].text : '';
                return `Periode: ${triwulanText} (${selectedYear})`;
            case 'semester':
                const pivotSemester = document.getElementById('pivotSemester');
                const semesterText = pivotSemester ? pivotSemester.options[pivotSemester.selectedIndex].text : '';
                return `Periode: ${semesterText} (${selectedYear})`;
            case 'custom':
                const bulanCount = filters.months ? filters.months.length : 0;
                return `Periode: ${bulanCount} Bulan Pilihan (${selectedYear})`;
            case 'tahunan':
            default:
                return `Periode: Tahunan (${selectedYear})`;
        }
    }

    async function loadPivotData() {
        if (!tableBody || !grandTotalEl) return;

        tableBody.innerHTML = `<tr><td colspan="2" class="p-8 text-center text-gray-500"><i class="fas fa-spinner fa-spin text-4xl"></i></td></tr>`;
        grandTotalEl.textContent = 'Menghitung...';

        const filters = getCurrentFilters();

        try {
            const response = await fetch(`api.php?module=pivot&filters=${encodeURIComponent(JSON.stringify(filters))}`);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const result = await response.json();

            renderPivotTable(result.data);
            grandTotalEl.textContent = formatCurrency(result.grand_total);

        } catch (error) {
            console.error('Gagal memuat data pivot:', error);
            tableBody.innerHTML = `<tr><td colspan="2" class="p-8 text-center text-red-500">Gagal memuat data. Periksa console (F12) untuk detail.</td></tr>`;
            grandTotalEl.textContent = 'Error';
        }
    }

    function togglePivotRow(skpdRow) {
        const skpdId = skpdRow.dataset.skpdId;
        const icon = skpdRow.querySelector('i.fas');
        const isExpanded = skpdRow.classList.toggle('expanded');

        if (icon) {
            icon.classList.toggle('fa-chevron-right', !isExpanded);
            icon.classList.toggle('fa-chevron-down', isExpanded);
        }

        if (tableBody) {
            tableBody.querySelectorAll(`tr[data-parent-skpd="${skpdId}"]`).forEach(row => {
                row.classList.toggle('hidden', !isExpanded);
            });
        }
    }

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

    if (pivotJenis) {
        pivotJenis.addEventListener('change', updateFilterVisibility);
    }

    if (terapkanFilterPivot) {
        terapkanFilterPivot.addEventListener('click', loadPivotData);
    }

    if (tableBody) {
        tableBody.addEventListener('click', (e) => {

            const amountCell = e.target.closest('.pivot-amount-cell');
            if (amountCell) {
                const skpdId = amountCell.dataset.skpdId;
                const rekeningKode = amountCell.dataset.rekeningKode;
                const title = amountCell.dataset.title;

                const currentFilters = getCurrentFilters();
                const pageSubtitle = getFilterSubtitle(currentFilters);

                currentFilters.id_skpd = skpdId;
                if (rekeningKode) {
                    currentFilters.kode_rekening = rekeningKode;
                }

                const filterBase64 = btoa(JSON.stringify(currentFilters));
                const url = `index.php?page=pivot_detail&filter=${filterBase64}&title=${encodeURIComponent(title)}&subtitle=${encodeURIComponent(pageSubtitle)}`;

                window.open(url, '_blank');

                return;
            }

            const headerRow = e.target.closest('tr[data-skpd-id]');
            if (headerRow) {
                togglePivotRow(headerRow);
            }
        });
    }

    updateFilterVisibility();
    loadPivotData();
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('pivot-table-body')) {
        initPivotPage();
    }
});