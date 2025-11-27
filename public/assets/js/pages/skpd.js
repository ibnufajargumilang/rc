function initSkpdPage() {
    const tableBody = document.getElementById('skpd-table-body');
    const skpdModal = document.getElementById('skpdModal');
    const skpdForm = document.getElementById('skpdForm');
    const modalTitle = document.getElementById('skpdModalTitle');
    const addBtn = document.getElementById('addSkpdBtn');
    const closeModalBtn = document.getElementById('closeSkpdModalBtn');
    const searchInput = document.getElementById('skpdSearchInput');

    const fab = document.getElementById('skpd-fab');
    const fabIcon = document.getElementById('skpd-fab-icon');
    const controlsPanel = document.getElementById('skpd-controls-panel');

    let allSkpd = [];
    let debounceTimer;

    if (!tableBody) return;

    if (fab) {
        fab.addEventListener('click', () => {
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

    const showSkpdModal = (isEdit = false, skpd = null) => {
        skpdForm.reset();

        const existingIdInput = skpdForm.querySelector('input[name="id"]');
        if (existingIdInput) existingIdInput.remove();

        modalTitle.textContent = isEdit ? 'Edit SKPD' : 'Tambah SKPD Baru';

        if (isEdit) {
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id';
            idInput.value = skpd.id;
            skpdForm.appendChild(idInput);

            skpdForm.kode_skpd.value = skpd.kode_skpd;
            skpdForm.nama_skpd.value = skpd.nama_skpd;
        }
        skpdModal.classList.remove('hidden');
    };

    const hideSkpdModal = () => skpdModal.classList.add('hidden');

    const renderTable = (skpdList) => {
        tableBody.innerHTML = '';
        if (skpdList.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="3" class="text-center py-10 text-gray-500">Tidak ada data SKPD yang cocok.</td></tr>`;
            return;
        }
        skpdList.forEach(skpd => {
            const row = `
                <tr>
                    <td class="px-6 py-4 text-sm font-medium text-gray-900">${skpd.kode_skpd}</td>
                    <td class="px-6 py-4 text-sm text-gray-500">${skpd.nama_skpd}</td>
                    <td class="px-6 py-4 text-center text-sm font-medium">
                        <button class="btn-edit text-indigo-600 hover:text-indigo-900" data-skpd='${JSON.stringify(skpd)}'><i class="fas fa-edit"></i> Edit</button>
                        <button class="btn-delete text-red-600 hover:text-red-900 ml-4" data-id="${skpd.id}"><i class="fas fa-trash"></i> Hapus</button>
                    </td>
                </tr>`;
            tableBody.insertAdjacentHTML('beforeend', row);
        });
    };

    const filterAndRender = () => {
        const term = searchInput.value.toLowerCase();
        const filtered = allSkpd.filter(s =>
            s.kode_skpd.toLowerCase().includes(term) ||
            s.nama_skpd.toLowerCase().includes(term)
        );
        renderTable(filtered);
    };

    const loadData = async () => {
        tableBody.innerHTML = `<tr><td colspan="3" class="text-center py-10"><i class="fas fa-spinner fa-spin"></i> Memuat...</td></tr>`;
        try {
            const response = await fetch(`api.php?module=skpd`);
            allSkpd = await response.json();
            filterAndRender();
        } catch (error) {
            tableBody.innerHTML = `<tr><td colspan="3" class="text-center py-10 text-red-500">Gagal memuat data.</td></tr>`;
        }
    };

    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            filterAndRender();
        }, 300);
    });

    skpdForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = Object.fromEntries(new FormData(skpdForm));
        try {
            const response = await fetch('api.php?module=skpd', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await response.json();
            if (!result.success) throw new Error(result.message);

            showToast('success', result.message);
            hideSkpdModal();
            loadData();
        } catch (error) {
            showToast('error', error.message);
        }
    });

    tableBody.addEventListener('click', async (e) => {
        const editButton = e.target.closest('.btn-edit');
        if (editButton) {
            showSkpdModal(true, JSON.parse(editButton.dataset.skpd));
        }

        const deleteButton = e.target.closest('.btn-delete');
        if (deleteButton) {
            const skpdId = deleteButton.dataset.id;
            const { isConfirmed } = await Swal.fire({
                title: 'Anda Yakin?',
                text: `Data SKPD ini akan dihapus permanen.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            });

            if (isConfirmed) {
                try {
                    const response = await fetch('api.php?module=skpd', {
                        method: 'DELETE',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: skpdId })
                    });
                    const result = await response.json();
                    if (!result.success) throw new Error(result.message);

                    showToast('success', result.message);
                    loadData();
                } catch (error) {
                    showToast('error', `Gagal! ${error.message}`);
                }
            }
        }
    });

    addBtn.addEventListener('click', () => showSkpdModal());
    closeModalBtn.addEventListener('click', hideSkpdModal);

    loadData();
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('skpd-table-body')) {
        initSkpdPage();
    }
});