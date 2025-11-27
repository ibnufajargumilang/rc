function initAnalisisSkpdPage() {
    const chartContainer = document.getElementById('chart-container');
    const chartLoadingContainer = document.getElementById('chart-loading-container');
    const ctx = document.getElementById('pendapatanChart')?.getContext('2d');
    const groupByButtons = document.getElementById('groupByButtons');
    const dateRangeContainer = document.getElementById('date-range-filter-container');
    const dateRangeInput = document.getElementById('analisis-date-range');
    const dateRangeTrigger = document.getElementById('analisis-date-range-trigger');

    const skpdFilter = document.getElementById('analisis-skpd-filter');

    if (!ctx || !skpdFilter) return;

    let myChart = null;
    let currentGroupBy = 'bulanan';
    let currentSkpdId = '';
    let datePickerInstance = null;
    let skpdTomSelect = null;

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

    const loadSkpdFilter = async () => {
        try {
            const response = await fetch('api.php?module=skpd');
            if (!response.ok) throw new Error('Gagal memuat daftar SKPD');
            const allSkpd = await response.json();

            const options = [
                { id: '', nama_skpd: 'Semua SKPD' },
                ...allSkpd
            ];

            skpdTomSelect = new TomSelect(skpdFilter, {
                valueField: 'id',
                labelField: 'nama_skpd',
                searchField: ['kode_skpd', 'nama_skpd'],
                options: options,
                onChange: (value) => {
                    currentSkpdId = value;
                    loadChartData();
                }
            });
            window.tomSelectInstances.push(skpdTomSelect);

            loadChartData();

        } catch (error) {
            console.error('Error loading SKPD filter:', error);
            skpdFilter.innerHTML = '<option value="">Gagal memuat SKPD</option>';
            loadChartData();
        }
    };

    const loadChartData = async () => {
        chartContainer.classList.add('hidden');
        chartLoadingContainer.classList.remove('hidden');

        let startDate = null;
        let endDate = null;

        let apiUrl = `api.php?module=analisis_skpd&groupBy=${currentGroupBy}&skpd_id=${currentSkpdId}`;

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
                        backgroundColor: 'rgba(59, 130, 246, 0.5)',
                        borderColor: 'rgba(59, 130, 246, 1)',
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
    loadSkpdFilter();
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('pendapatanChart')) {
        initAnalisisSkpdPage();
    }
});