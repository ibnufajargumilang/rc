function initAnalisisPajakPage() {
    const chartContainer = document.getElementById('chart-container');
    const chartLoadingContainer = document.getElementById('chart-loading-container');
    const ctx = document.getElementById('pajakChart')?.getContext('2d');
    const groupByButtons = document.getElementById('groupByButtons');
    const dateRangeContainer = document.getElementById('date-range-filter-container');
    const dateRangeInput = document.getElementById('analisis-date-range');
    const dateRangeTrigger = document.getElementById('analisis-date-range-trigger');

    const pajakFilter = document.getElementById('analisis-pajak-filter');

    if (!ctx || !pajakFilter) return;

    let myChart = null;
    let currentGroupBy = 'bulanan';
    let currentPajakId = '';
    let datePickerInstance = null;
    let pajakTomSelect = null;

    datePickerInstance = flatpickr(dateRangeInput, {
        mode: "range",
        dateFormat: "Y-m-d",
        maxDate: "today",
        defaultDate: [new Date().fp_incr(-29), new Date()],
        onChange: function (selectedDates) {
            if (selectedDates.length === 2) {
                const diffTime = Math.abs(selectedDates[1] - selectedDates[0]);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                if (diffDays > 90) {
                    showToast('error', 'Rentang Harian maks 90 hari.', 4000);
                    dateRangeTrigger.disabled = true;
                } else {
                    dateRangeTrigger.disabled = false;
                }
            }
        }
    });

    const loadPajakFilter = async () => {
        try {
            const response = await fetch('api.php?module=jenis_pendapatan');
            if (!response.ok) throw new Error('Gagal memuat daftar Jenis Pajak');
            const allPajak = await response.json();

            const options = [
                { kode_rekening: '', nama_rekening: 'Semua Jenis Pajak' },
                ...allPajak
            ];

            pajakTomSelect = new TomSelect(pajakFilter, {
                valueField: 'kode_rekening',
                labelField: 'nama_rekening',
                searchField: ['kode_rekening', 'nama_rekening'],
                options: options,
                render: {
                    option: (data, escape) => `<div><div class="font-bold">${escape(data.kode_rekening)}</div><div class="text-sm text-gray-500">${escape(data.nama_rekening)}</div></div>`,
                    item: (item, escape) => `<div>${escape(item.nama_rekening)}</div>`
                },
                onChange: (value) => {
                    currentPajakId = value;
                    loadChartData();
                }
            });
            window.tomSelectInstances.push(pajakTomSelect);

            loadChartData();

        } catch (error) {
            console.error('Error loading Pajak filter:', error);
            pajakFilter.innerHTML = '<option value="">Gagal memuat</option>';
            loadChartData();
        }
    };

    const loadChartData = async () => {
        chartContainer.classList.add('hidden');
        chartLoadingContainer.classList.remove('hidden');

        let startDate = null;
        let endDate = null;

        let apiUrl = `api.php?module=analisis_pajak&groupBy=${currentGroupBy}&pajak_id=${currentPajakId}`;

        if (currentGroupBy === 'harian' && datePickerInstance.selectedDates.length === 2) {
            startDate = datePickerInstance.selectedDates[0].toISOString().split('T')[0];
            endDate = datePickerInstance.selectedDates[1].toISOString().split('T')[0];
            apiUrl += `&startDate=${startDate}&endDate=${endDate}`;
        }

        try {
            const response = await fetch(apiUrl);
            if (!response.ok) throw new Error('Gagal mengambil data dari server');

            const result = await response.json();

            if (myChart) {
                myChart.destroy();
            }

            myChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: result.labels,
                    datasets: [{
                        label: `Total Pendapatan (${currentGroupBy})`,
                        data: result.data,
                        backgroundColor: 'rgba(16, 185, 129, 0.5)',
                        borderColor: 'rgba(16, 185, 129, 1)',
                        borderWidth: 1,
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function (value) {
                                    return formatCurrency(value, 'decimal');
                                }
                            }
                        }
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    let label = context.dataset.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    if (context.parsed.y !== null) {
                                        label += formatCurrency(context.parsed.y);
                                    }
                                    return label;
                                }
                            }
                        }
                    }
                }
            });

            chartContainer.classList.remove('hidden');
        } catch (error) {
            console.error('Error loading chart data:', error);
            chartContainer.classList.add('hidden');
            chartLoadingContainer.classList.remove('hidden');
            chartLoadingContainer.innerHTML = `<p class="text-red-500">Gagal memuat data grafik. ${error.message}</p>`;
        } finally {
            if (chartContainer.classList.contains('hidden')) {
            } else {
                chartLoadingContainer.classList.add('hidden');
            }
        }
    };

    const updateFilterUI = () => {
        groupByButtons.querySelectorAll('.chart-group-btn').forEach(btn => {
            if (btn.dataset.group === currentGroupBy) {
                btn.classList.add('bg-blue-100', 'text-blue-700', 'ring-2', 'ring-blue-500');
            } else {
                btn.classList.remove('bg-blue-100', 'text-blue-700', 'ring-2', 'ring-blue-500');
            }
        });

        if (currentGroupBy === 'harian') {
            dateRangeContainer.classList.remove('hidden');
        } else {
            dateRangeContainer.classList.add('hidden');
        }
    };

    groupByButtons.addEventListener('click', (e) => {
        const button = e.target.closest('.chart-group-btn');
        if (button && button.dataset.group !== currentGroupBy) {
            currentGroupBy = button.dataset.group;
            updateFilterUI();
            if (currentGroupBy !== 'harian') {
                loadChartData();
            }
        }
    });

    dateRangeTrigger.addEventListener('click', () => {
        if (currentGroupBy === 'harian') {
            loadChartData();
        }
    });

    updateFilterUI();
    loadPajakFilter();
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('pajakChart')) {
        initAnalisisPajakPage();
    }
});