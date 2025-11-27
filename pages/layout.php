<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle ?? 'Sistem Keuangan'); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        body {
            font-family: 'Inter', sans-serif;
        }

        [x-cloak] {
            display: none !important;
        }

        .sidebar-nav-scroll {
            scrollbar-width: thin;
            scrollbar-color: #4a5568 #2d3748;
        }

        .sidebar-nav-scroll::-webkit-scrollbar {
            width: 8px;
        }

        .sidebar-nav-scroll::-webkit-scrollbar-track {
            background: #2d3748;
        }

        .sidebar-nav-scroll::-webkit-scrollbar-thumb {
            background-color: #4a5568;
            border-radius: 4px;
            border: 2px solid #2d3748;
        }

        .ts-dropdown-content {
            max-height: 160px;
            overflow-y: auto;
        }
    </style>
</head>

<body class="bg-gray-100">
    <div class="flex h-screen">
        <aside id="sidebar" class="fixed inset-y-0 left-0 bg-gray-800 text-white w-64 z-30 flex flex-col">
            <div class="flex-shrink-0 flex items-center justify-center p-4 border-b border-gray-700 h-16">
                <span class="text-2xl font-bold">RECON</span>
            </div>

            <nav class="mt-4 px-2 flex-1 overflow-y-auto pb-4 sidebar-nav-scroll" x-data="{}">
                <span class="px-2 text-xs font-bold text-gray-400 uppercase">Navigasi Utama</span>
                <a href="index.php?page=dashboard" class="flex items-center px-2 py-3 mt-1 rounded-lg hover:bg-gray-700 <?php echo ($page === 'dashboard') ? 'bg-gray-700' : ''; ?>">
                    <i class="fas fa-tachometer-alt w-6 text-center"></i><span class="ml-3">Dashboard</span>
                </a>

                <span class="px-2 mt-4 text-xs font-bold text-gray-400 uppercase">Master Data</span>
                <a href="index.php?page=rekening" class="flex items-center px-2 py-3 mt-1 rounded-lg hover:bg-gray-700 <?php echo ($page === 'rekening') ? 'bg-gray-700' : ''; ?>">
                    <i class="fas fa-book w-6 text-center"></i><span class="ml-3">Master Rekening</span>
                </a>
                <a href="index.php?page=skpd" class="flex items-center px-2 py-3 mt-1 rounded-lg hover:bg-gray-700 <?php echo ($page === 'skpd') ? 'bg-gray-700' : ''; ?>">
                    <i class="fas fa-building w-6 text-center"></i><span class="ml-3">Data SKPD</span>
                </a>
                <a href="index.php?page=anggaran" class="flex items-center px-2 py-3 mt-1 rounded-lg hover:bg-gray-700 <?php echo ($page === 'anggaran') ? 'bg-gray-700' : ''; ?>">
                    <i class="fas fa-wallet w-6 text-center"></i><span class="ml-3">Anggaran</span>
                </a>

                <span class="px-2 mt-4 text-xs font-bold text-gray-400 uppercase">Proses</span>
                <a href="index.php?page=rekonsiliasi" class="flex items-center px-2 py-3 mt-1 rounded-lg hover:bg-gray-700 <?php echo ($page === 'rekonsiliasi') ? 'bg-gray-700' : ''; ?>">
                    <i class="fas fa-exchange-alt w-6 text-center"></i><span class="ml-3">Rekonsiliasi</span>
                </a>

                <?php $data_pajak_pages = ['data_pbb', 'data_bphtb', 'data_pjdl', 'data_retribusi']; ?>
                <div x-data="{ open: <?php echo in_array($page, $data_pajak_pages) ? 'true' : 'false'; ?> }">
                    <button @click="open = !open" class="flex items-center justify-between w-full px-2 py-3 mt-1 text-left rounded-lg hover:bg-gray-700 <?php echo in_array($page, $data_pajak_pages) ? 'bg-gray-700' : ''; ?>">
                        <span class="flex items-center">
                            <i class="fas fa-file-invoice-dollar w-6 text-center"></i>
                            <span class="ml-3">Data Pajak</span>
                        </span>
                        <i class="fas w-3 text-center" :class="open ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                    </button>
                    <div x-show="open" x-cloak class="pl-6 rounded-b-lg">
                        <a href="index.php?page=data_pbb" class="flex items-center px-2 py-3 rounded-lg <?php echo ($page === 'data_pbb') ? 'text-white font-bold' : 'text-gray-300 hover:text-white'; ?>">
                            <i class="fas fa-house-chimney w-6 text-center"></i><span class="ml-3">PBB</span>
                        </a>
                        <a href="index.php?page=data_bphtb" class="flex items-center px-2 py-3 rounded-lg <?php echo ($page === 'data_bphtb') ? 'text-white font-bold' : 'text-gray-300 hover:text-white'; ?>">
                            <i class="fas fa-file-contract w-6 text-center"></i><span class="ml-3">BPHTB</span>
                        </a>
                        <a href="index.php?page=data_pjdl" class="flex items-center px-2 py-3 rounded-lg <?php echo ($page === 'data_pjdl') ? 'text-white font-bold' : 'text-gray-300 hover:text-white'; ?>">
                            <i class="fas fa-lightbulb w-6 text-center"></i><span class="ml-3">PJDL</span>
                        </a>
                        <a href="index.php?page=data_retribusi" class="flex items-center px-2 py-3 rounded-lg <?php echo ($page === 'data_retribusi') ? 'text-white font-bold' : 'text-gray-300 hover:text-white'; ?>">
                            <i class="fas fa-receipt w-6 text-center"></i><span class="ml-3">Retribusi</span>
                        </a>
                    </div>
                </div>

                <span class="px-2 mt-4 text-xs font-bold text-gray-400 uppercase">Laporan</span>
                <a href="index.php?page=lra" class="flex items-center px-2 py-3 mt-1 rounded-lg hover:bg-gray-700 <?php echo ($page === 'lra') ? 'bg-gray-700' : ''; ?>">
                    <i class="fas fa-chart-line w-6 text-center"></i><span class="ml-3">LRA</span>
                </a>
                <a href="index.php?page=pivot" class="flex items-center px-2 py-3 mt-1 rounded-lg hover:bg-gray-700 <?php echo ($page === 'pivot' || $page === 'pivot_detail') ? 'bg-gray-700' : ''; ?>">
                    <i class="fas fa-table w-6 text-center"></i><span class="ml-3">Laporan Pivot</span>
                </a>

                <?php $analisis_pages = ['analisis_skpd', 'analisis_pajak']; ?>
                <div x-data="{ open: <?php echo in_array($page, $analisis_pages) ? 'true' : 'false'; ?> }">
                    <button @click="open = !open" class="flex items-center justify-between w-full px-2 py-3 mt-1 text-left rounded-lg hover:bg-gray-700 <?php echo in_array($page, $analisis_pages) ? 'bg-gray-700' : ''; ?>">
                        <span class="flex items-center">
                            <i class="fas fa-chart-pie w-6 text-center"></i>
                            <span class="ml-3">Analisis Grafik</span>
                        </span>
                        <i class="fas w-3 text-center" :class="open ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                    </button>
                    <div x-show="open" x-cloak class="pl-6 rounded-b-lg">
                        <a href="index.php?page=analisis_skpd" class="flex items-center px-2 py-3 rounded-lg <?php echo ($page === 'analisis_skpd') ? 'text-white font-bold' : 'text-gray-300 hover:text-white'; ?>">
                            <i class="fas fa-chart-bar w-6 text-center"></i><span class="ml-3">Pendapatan SKPD</span>
                        </a>
                        <a href="index.php?page=analisis_pajak" class="flex items-center px-2 py-3 rounded-lg <?php echo ($page === 'analisis_pajak') ? 'text-white font-bold' : 'text-gray-300 hover:text-white'; ?>">
                            <i class="fas fa-chart-area w-6 text-center"></i><span class="ml-3">Jenis Pajak</span>
                        </a>
                    </div>
                </div>
            </nav>
        </aside>

        <div id="sidebar-overlay" class="fixed inset-0 bg-black opacity-50 z-20 hidden lg:hidden"></div>

        <div id="main-content" class="relative w-full flex flex-col h-screen">
            <header class="flex items-center justify-between p-4 bg-white border-b h-16 flex-shrink-0">
                <div class="flex items-center">
                    <button id="sidebar-toggle" class="p-2 rounded-md text-gray-500 hover:bg-gray-200"><i id="sidebar-toggle-icon" class="fas fa-bars fa-lg"></i></button>
                    <h1 class="px-4 text-lg font-semibold text-gray-800"><?php echo e($pageTitle ?? 'Selamat Datang'); ?></h1>
                </div>
                <div class="flex items-center gap-4">
                    <form id="year-form" action="set_year.php" method="POST">
                        <select id="year-selector" name="selected_year" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2" onchange="this.form.submit()">
                            <?php
                            $year_in_session = $_SESSION['selected_year'] ?? date('Y');
                            $currentYear = date('Y');
                            for ($i = $currentYear + 2; $i >= $currentYear - 5; $i--) {
                                $selected = ($i == $year_in_session) ? ' selected' : '';
                                echo "<option value='{$i}'{$selected}>{$i}</option>";
                            }
                            ?>
                        </select>
                    </form>
                    <a href="auth.php?action=logout" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 flex items-center"><i class="fas fa-sign-out-alt mr-2"></i> Logout</a>
                </div>
            </header>
            <main class="flex-1 p-6 overflow-y-auto">
                <?php if (isset($page_content)) {
                    include $page_content;
                } ?>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.sheetjs.com/xlsx-0.20.1/package/dist/xlsx.full.min.js"></script>

    <script>
        const SELECTED_YEAR = <?php echo json_encode($_SESSION['selected_year'] ?? date('Y')); ?>;
    </script>
    <script src="assets/js/helpers.js"></script>
    <script src="assets/js/layout.js"></script>

    <?php
    $page_scripts = [
        'dashboard' => 'dashboard.js',
        'rekening' => 'rekening.js',
        'skpd' => 'skpd.js',
        'anggaran' => 'anggaran.js',
        'rekonsiliasi' => 'rekonsiliasi.js',
        'lra' => 'lra.js',
        'pivot' => 'pivot.js',
        'pivot_detail' => 'pivot_detail.js',
        'analisis_skpd' => 'analisis_skpd.js',
        'analisis_pajak' => 'analisis_pajak.js',
        'data_pbb' => 'data_pbb.js',
        'data_pjdl' => 'data_pjdl.js',
        'data_bphtb' => 'data_bphtb.js',
    ];

    $js_file_path = __DIR__ . "/../public/assets/js/pages/" . ($page_scripts[$page] ?? '');

    if (isset($page_scripts[$page]) && file_exists($js_file_path)) {
        echo '<script src="assets/js/pages/' . e($page_scripts[$page]) . '"></script>';
    }
    ?>
</body>

</html>