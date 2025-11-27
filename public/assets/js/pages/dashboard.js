function initDashboardPage() {
    const totalAnggaranEl = document.getElementById('total-anggaran');
    const totalRealisasiEl = document.getElementById('total-realisasi');
    const jumlahRekeningEl = document.getElementById('jumlah-rekening');
    const anggaranRekeningSelector = document.getElementById('anggaran-rekening-selector');
    const anggaranTitle = document.getElementById('anggaran-title');
    const fab = document.getElementById('dashboard-fab');
    const fabIcon = document.getElementById('dashboard-fab-icon');
    const controlsPanel = document.getElementById('dashboard-controls-panel');

    if (!totalAnggaranEl || !totalRealisasiEl || !jumlahRekeningEl || !anggaranRekeningSelector || !anggaranTitle || !fab || !fabIcon || !controlsPanel) {
        return;
    }

    if (!fab.dataset.listenerAttached) {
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
        fab.dataset.listenerAttached = 'true';
    }


    const loadDashboardData = async (isFilterChange = false) => {
        const loadingSpinner = `<i class="fas fa-spinner fa-spin text-gray-400"></i>`;
        totalAnggaranEl.innerHTML = loadingSpinner;
        if (!isFilterChange) {
            totalRealisasiEl.innerHTML = loadingSpinner;
            jumlahRekeningEl.innerHTML = loadingSpinner;
        }

        const kodeInduk = anggaranRekeningSelector ? anggaranRekeningSelector.value : '';

        const API_URL = `api.php?module=dashboard&induk=${kodeInduk}`;

        try {
            const response = await fetch(API_URL);

            if (!response.ok) {
                let errorBody = 'Tidak ada detail tambahan.';
                try {
                    errorBody = await response.text();
                } catch (e) {
                }
                throw new Error(`Gagal mengambil data. Status: ${response.status}. Pesan: ${errorBody}`);
            }

            const data = await response.json();

            if (typeof data !== 'object' || data === null) {
                throw new Error("Format data tidak valid diterima dari server.");
            }

            totalAnggaranEl.textContent = formatCurrency(data.total_anggaran ?? 0);

            if (!isFilterChange) {
                totalRealisasiEl.textContent = formatCurrency(data.total_realisasi ?? 0);
                jumlahRekeningEl.textContent = data.jumlah_rekening ?? 0;
            }

        } catch (error) {
            const errorMsg = 'Gagal memuat';
            totalAnggaranEl.textContent = errorMsg;
            totalAnggaranEl.title = error.message;
            if (!isFilterChange) {
                totalRealisasiEl.textContent = errorMsg;
                totalRealisasiEl.title = error.message;
                jumlahRekeningEl.textContent = errorMsg;
                jumlahRekeningEl.title = error.message;
            }
            showToast('error', 'Gagal memuat data dashboard.');
        }
    };

    if (!anggaranRekeningSelector.dataset.listenerAttached) {
        anggaranRekeningSelector.addEventListener('change', () => {
            const selectedOption = anggaranRekeningSelector.options[anggaranRekeningSelector.selectedIndex];
            if (anggaranTitle) {
                anggaranTitle.textContent = selectedOption.value ? `Anggaran ${selectedOption.text}` : 'Total Anggaran';
            }
            loadDashboardData(true);
        });
        anggaranRekeningSelector.dataset.listenerAttached = 'true';
    }

    loadDashboardData(false);
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('dashboard-container')) {
        initDashboardPage();
    }
});