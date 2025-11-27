function initLRAPage() {
    const tableBody = document.getElementById('lra-table-body');
    const searchInput = document.getElementById('lraSearchInput');
    const saveBtn = document.getElementById('saveLraBtn');
    const showPenyesuaianBtn = document.getElementById('showPenyesuaianBtn');
    const closePenyesuaianModalBtn = document.getElementById('closePenyesuaianModalBtn');
    const penyesuaianModal = document.getElementById('penyesuaianModal');
    const penyesuaianListContainer = document.getElementById('penyesuaianListContainer');
    const penyesuaianYearEl = document.getElementById('penyesuaianYear');

    function createLRARow(item, level) {
        const row = document.createElement('tr');
        row.dataset.kode = item.kode_rekening;
        row.dataset.level = level;
        row.dataset.loaded = 'false';
        row.dataset.parent = item.parent_rekening || '';

        const isExpandable = item.child_count > 0;
        const expandIcon = isExpandable
            ? `<i class="fas fa-chevron-right text-blue-500 cursor-pointer expand-icon transition-transform"></i>`
            : `<i class="fas fa-circle text-gray-200" style="font-size: 0.3rem; vertical-align: middle;"></i>`;

        const isBold = level < 3;
        const rowClass = isBold ? 'font-semibold bg-gray-50 hover:bg-gray-100' : 'hover:bg-gray-50';
        const indentStyle = `padding-left: ${level * 1.5 + 1}rem;`;

        let monthlyCells = '';
        for (let i = 1; i <= 12; i++) {
            const realisasiBulan = item.realisasi_bulanan[i] || 0;
            if (item.is_postable == 1) {
                monthlyCells += `<td class="px-1 py-1 whitespace-nowrap text-sm text-gray-800 text-right">
                    <input type="text" class="lra-input w-24 p-1 border rounded-md text-right font-mono"
                           data-kode="${item.kode_rekening}" data-bulan="${i}" data-original-value="${realisasiBulan}"
                           value="${formatCurrency(realisasiBulan, 'decimal')}">
                </td>`;
            } else {
                monthlyCells += `<td class="px-2 py-3 whitespace-nowrap text-sm text-gray-800 text-right">${formatCurrency(realisasiBulan)}</td>`;
            }
        }

        const anggaran = parseFloat(item.anggaran) || 0;
        const totalRealisasi = parseFloat(item.total_realisasi) || 0;
        const percentage = anggaran > 0 ? ((totalRealisasi / anggaran) * 100).toFixed(2) : '0.00';

        row.className = rowClass;
        row.innerHTML = `
            <td class="px-4 py-3 whitespace-nowrap" style="${indentStyle}">
                <span class="mr-2">${expandIcon}</span>
                <span>
                    <div class="text-gray-900">${item.kode_rekening}</div>
                    <div class="text-xs text-gray-500">${item.nama_rekening}</div>
                </span>
            </td>
            <td class="px-4 py-3 text-right">${formatCurrency(anggaran)}</td>
            ${monthlyCells}
            <td class="px-4 py-3 text-right font-semibold">${formatCurrency(totalRealisasi)}</td>
            <td class="px-4 py-3 text-center">${percentage}%</td>
        `;
        return row;
    };

    async function fetchAndDisplayChildren(parentRow) {
        const parentKode = parentRow.dataset.kode;
        const level = parseInt(parentRow.dataset.level) + 1;

        parentRow.dataset.loaded = 'true';
        const icon = parentRow.querySelector('.expand-icon');
        if (icon) {
            icon.classList.replace('fa-chevron-right', 'fa-spinner');
            icon.classList.add('fa-spin');
        }

        try {
            const response = await fetch(`api.php?module=lra&parent=${parentKode}`);
            const result = await response.json();

            let nextSibling = parentRow.nextSibling;

            while (nextSibling && parseInt(nextSibling.dataset.level) > parseInt(parentRow.dataset.level)) {
                const toRemove = nextSibling;
                nextSibling = nextSibling.nextSibling;
                toRemove.remove();
            }

            nextSibling = parentRow.nextSibling;

            result.data.forEach(childItem => {
                const childRow = createLRARow(childItem, level);
                tableBody.insertBefore(childRow, nextSibling);
            });
            if (icon) {
                icon.classList.replace('fa-spinner', 'fa-chevron-down');
                icon.classList.remove('fa-spin');
            }
        } catch (error) {
            console.error('Gagal memuat data anak:', error);
            if (icon) {
                icon.classList.replace('fa-spinner', 'fa-exclamation-circle');
                icon.classList.remove('fa-spin');
            }
        }
    };

    function toggleChildren(parentRow) {
        const parentKode = parentRow.dataset.kode;
        const isLoaded = parentRow.dataset.loaded === 'true';
        const icon = parentRow.querySelector('.expand-icon');
        const level = parseInt(parentRow.dataset.level);

        if (!isLoaded) {
            parentRow.classList.add('expanded');
            fetchAndDisplayChildren(parentRow);
        } else {
            parentRow.classList.toggle('expanded');
            if (icon) {
                icon.classList.toggle('fa-chevron-right');
                icon.classList.toggle('fa-chevron-down');
            }

            let currentRow = parentRow.nextSibling;
            while (currentRow && parseInt(currentRow.dataset.level) > level) {
                if (parentRow.classList.contains('expanded')) {
                    if (parseInt(currentRow.dataset.level) === level + 1) {
                        currentRow.style.display = '';
                    }
                } else {
                    currentRow.style.display = 'none';
                    currentRow.classList.remove('expanded');
                    const childIcon = currentRow.querySelector('.expand-icon');
                    if (childIcon && childIcon.classList.contains('fa-chevron-down')) {
                        childIcon.classList.replace('fa-chevron-down', 'fa-chevron-right');
                    }
                }
                currentRow = currentRow.nextSibling;
            }
        }
    };

    async function loadTopLevelLRA() {
        if (!tableBody) return;
        tableBody.innerHTML = `<tr><td colspan="16" class="text-center p-8"><i class="fas fa-spinner fa-spin text-4xl text-gray-400"></i></td></tr>`;
        try {
            const response = await fetch(`api.php?module=lra`);
            const result = await response.json();
            tableBody.innerHTML = '';
            if (result.success && result.data.length > 0) {
                result.data.forEach(item => {
                    const row = createLRARow(item, 0);
                    tableBody.appendChild(row);
                });
            } else {
                tableBody.innerHTML = `<tr><td colspan="16" class="text-center p-8 text-gray-500">Tidak ada data LRA untuk tahun ${selectedYear}.</td></tr>`;
            }
        } catch (error) {
            console.error('Gagal memuat data LRA:', error);
            tableBody.innerHTML = `<tr><td colspan="16" class="text-center p-8 text-red-500">Gagal memuat data LRA.</td></tr>`;
        }
    };

    async function saveLRAChanges() {
        if (!saveBtn) return;
        const payload = [];
        document.querySelectorAll('.lra-input').forEach(input => {
            const currentValue = parseCurrency(input.value);
            const originalValue = parseFloat(input.dataset.originalValue || 0);
            if (Math.abs(currentValue - originalValue) > 0.01) {
                payload.push({
                    kode_rekening: input.dataset.kode,
                    bulan: input.dataset.bulan,
                    jumlah: currentValue
                });
            }
        });

        if (payload.length === 0) return showToast('info', 'Tidak ada perubahan untuk disimpan.');

        saveBtn.disabled = true;
        saveBtn.innerHTML = `<i class="fas fa-spinner fa-spin mr-2"></i> Menyimpan...`;
        try {
            const response = await fetch(`api.php?module=lra`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const result = await response.json();
            if (!result.success) throw new Error(result.message);
            showToast('success', result.message);
            loadTopLevelLRA();
        } catch (error) {
            showToast('error', `Gagal! ${error.message}`);
        } finally {
            saveBtn.disabled = false;
            saveBtn.innerHTML = `<i class="fas fa-save mr-2"></i> Simpan`;
        }
    }

    async function showPenyesuaianModal() {
        if (!penyesuaianModal || !penyesuaianListContainer || !penyesuaianYearEl) return;

        penyesuaianYearEl.textContent = selectedYear;
        penyesuaianListContainer.innerHTML = `<div class="text-center p-4"><i class="fas fa-spinner fa-spin"></i> Memuat...</div>`;
        penyesuaianModal.classList.remove('hidden');

        try {
            const response = await fetch(`api.php?module=lra&action=get_penyesuaian`);
            const data = await response.json();
            if (data.length === 0) {
                penyesuaianListContainer.innerHTML = `<div class="text-center p-4 text-gray-500">Tidak ada penyesuaian manual untuk tahun ${selectedYear}.</div>`;
                return;
            }
            penyesuaianListContainer.innerHTML = '<ul class="divide-y divide-gray-200">' + data.map(item => `
                <li class="p-3 hover:bg-gray-100 cursor-pointer penyesuaian-item" data-kode="${item.kode_rekening}">
                    <p class="font-semibold text-blue-600">${item.kode_rekening}</p>
                    <p class="text-sm text-gray-600">${item.nama_rekening || 'Nama tidak ditemukan'}</p>
                </li>
            `).join('') + '</ul>';

            penyesuaianListContainer.querySelectorAll('.penyesuaian-item').forEach(item => {
                item.addEventListener('click', (e) => {
                    const kode = e.currentTarget.dataset.kode;
                    if (searchInput) {
                        searchInput.value = kode;
                        searchInput.dispatchEvent(new Event('input'));
                    }
                    penyesuaianModal.classList.add('hidden');
                });
            });
        } catch (error) {
            penyesuaianListContainer.innerHTML = `<div class="text-center p-4 text-red-500">Gagal memuat data penyesuaian.</div>`;
        }
    }

    if (tableBody) {
        tableBody.addEventListener('click', (e) => {
            const expandIcon = e.target.closest('.expand-icon');
            if (expandIcon) {
                const parentRow = expandIcon.closest('tr');
                if (parentRow && parentRow.dataset.kode) {
                    toggleChildren(parentRow);
                }
            }
        });

        tableBody.addEventListener('keyup', (e) => {
            if (e.target.classList.contains('lra-input')) {
                const input = e.target;
                let value = input.value.replace(/[^0-9]/g, '');
                input.value = value ? new Intl.NumberFormat('id-ID').format(value) : '';
            }
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const searchTerm = searchInput.value.toLowerCase().trim();
            const rows = tableBody.querySelectorAll('tr');

            rows.forEach(row => {
                const firstCellText = row.cells[0]?.textContent.toLowerCase() || '';

                if (firstCellText.includes(searchTerm)) {
                    row.style.display = '';
                    let parentKode = row.dataset.parent;
                    while (parentKode) {
                        const parentRow = tableBody.querySelector(`tr[data-kode="${parentKode}"]`);
                        if (parentRow) {
                            parentRow.style.display = '';
                            parentKode = parentRow.dataset.parent;
                        } else {
                            parentKode = null;
                        }
                    }
                } else {
                    row.style.display = 'none';
                }
            });

            if (searchTerm === '') {
                rows.forEach(row => {
                    if (parseInt(row.dataset.level) === 0) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                    row.classList.remove('expanded');
                    const icon = row.querySelector('.expand-icon');
                    if (icon && icon.classList.contains('fa-chevron-down')) {
                        icon.classList.replace('fa-chevron-down', 'fa-chevron-right');
                    }
                });
            }
        });
    }

    if (saveBtn) saveBtn.addEventListener('click', saveLRAChanges);
    if (showPenyesuaianBtn) showPenyesuaianBtn.addEventListener('click', showPenyesuaianModal);
    if (closePenyesuaianModalBtn) closePenyesuaianModalBtn.addEventListener('click', () => penyesuaianModal.classList.add('hidden'));

    loadTopLevelLRA();
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('lra-table-body')) {
        initLRAPage();
    }
});