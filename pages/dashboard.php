<?php
require_once '../config.php';
requireLogin();
$pageTitle = 'Dashboard';

// Hitung statistik
$totalProducts  = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
$totalIn        = $conn->query("SELECT COALESCE(SUM(quantity),0) as c FROM stock_transactions WHERE type='in'")->fetch_assoc()['c'];
$totalOut       = $conn->query("SELECT COALESCE(SUM(quantity),0) as c FROM stock_transactions WHERE type='out'")->fetch_assoc()['c'];
$lowStock       = $conn->query("SELECT COUNT(*) as c FROM products WHERE stock <= minimum_stock AND minimum_stock > 0")->fetch_assoc()['c'];

// Daftar produk untuk dropdown grafik
$productOptions = $conn->query("SELECT id, code, name FROM products ORDER BY name ASC");
$productList = [];
while ($p = $productOptions->fetch_assoc()) $productList[] = $p;

// Produk yang dipilih untuk grafik (default: produk pertama)
$selectedProductId = isset($_GET['product_id']) ? (int)$_GET['product_id'] : ($productList[0]['id'] ?? 0);

// Data grafik: ambil riwayat stok produk terpilih
$chartLabels = [];
$chartData   = [];
if ($selectedProductId) {
    $stmt = $conn->prepare("
        SELECT transaction_date, stock_after, type, quantity
        FROM stock_transactions
        WHERE product_id = ?
        ORDER BY transaction_date ASC, id ASC
    ");
    $stmt->bind_param("i", $selectedProductId);
    $stmt->execute();
    $chartResult = $stmt->get_result();
    while ($row = $chartResult->fetch_assoc()) {
        $chartLabels[] = date('d/m/Y', strtotime($row['transaction_date']));
        $chartData[]   = (int)$row['stock_after'];
    }
    $stmt->close();
}

// Top 5 stok terendah
$lowestStock = $conn->query("SELECT code, name, stock FROM products ORDER BY stock ASC LIMIT 5");

// Top 5 stok tertinggi
$highestStock = $conn->query("SELECT code, name, stock FROM products ORDER BY stock DESC LIMIT 5");
?>
<?php include '../layouts/header.php'; ?>

<div class="flex">
    <?php include '../layouts/sidebar.php'; ?>

    <div class="ml-64 flex-1 flex flex-col min-h-screen">
        <?php include '../layouts/navbar.php'; ?>

        <main class="p-6 flex-1">

            <!-- Stat Cards (tidak diubah) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
                <div class="bg-white rounded-xl p-5 border border-gray-100 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm text-gray-500 font-medium">Total Produk</span>
                        <div class="w-9 h-9 bg-slate-50 rounded-lg flex items-center justify-center">
                            <i class="fa-solid fa-box-open text-slate-600 text-sm"></i>
                        </div>
                    </div>
                    <p class="text-3xl font-bold text-gray-800"><?= $totalProducts ?></p>
                </div>

                <div class="bg-white rounded-xl p-5 border border-gray-100 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm text-gray-500 font-medium">Total Barang Masuk</span>
                        <div class="w-9 h-9 bg-green-50 rounded-lg flex items-center justify-center">
                            <i class="fa-solid fa-arrow-down text-green-600 text-sm"></i>
                        </div>
                    </div>
                    <p class="text-3xl font-bold text-gray-800"><?= $totalIn ?></p>
                </div>

                <div class="bg-white rounded-xl p-5 border border-gray-100 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm text-gray-500 font-medium">Total Barang Keluar</span>
                        <div class="w-9 h-9 bg-orange-50 rounded-lg flex items-center justify-center">
                            <i class="fa-solid fa-arrow-up text-orange-500 text-sm"></i>
                        </div>
                    </div>
                    <p class="text-3xl font-bold text-gray-800"><?= $totalOut ?></p>
                </div>

                <div class="bg-white rounded-xl p-5 border border-gray-100 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm text-gray-500 font-medium">Stok Rendah</span>
                        <div class="w-9 h-9 bg-red-50 rounded-lg flex items-center justify-center">
                            <i class="fa-solid fa-triangle-exclamation text-red-500 text-sm"></i>
                        </div>
                    </div>
                    <p class="text-3xl font-bold text-gray-800"><?= $lowStock ?></p>
                </div>
            </div>

            <!-- ================================================ -->
            <!-- GRAFIK PERGERAKAN STOK                           -->
            <!-- ================================================ -->
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm mb-6">
                <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-semibold text-gray-800 flex items-center gap-2">
                        <i class="fa-solid fa-chart-line text-slate-500 text-sm"></i>
                        Grafik Pergerakan Stok
                    </h2>
                    <!-- Dropdown pilih produk: submit form dengan GET -->
                    <form method="GET" action="" class="flex items-center gap-2">
                        <select name="product_id" onchange="this.form.submit()"
                            class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-500 min-w-[220px]">
                            <option value="">-- Pilih Produk --</option>
                            <?php foreach ($productList as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $p['id'] == $selectedProductId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['code'] . ' - ' . $p['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>

                <div class="p-6">
                    <?php if (empty($chartData)): ?>
                        <div class="flex flex-col items-center justify-center py-12 text-gray-400">
                            <i class="fa-solid fa-chart-line text-3xl mb-3 opacity-30"></i>
                            <p class="text-sm">
                                <?= $selectedProductId ? 'Belum ada riwayat transaksi untuk produk ini.' : 'Pilih produk untuk menampilkan grafik.' ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <canvas id="stockChart" height="100"></canvas>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ================================================ -->
            <!-- DUA PANEL: STOK TERENDAH & TERTINGGI             -->
            <!-- ================================================ -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

                <!-- Panel Kiri: Top 5 Stok Terendah -->
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h2 class="font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fa-solid fa-arrow-trend-down text-red-500 text-sm"></i>
                            Top 5 Stok Terendah
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-gray-50">
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium">Kode</th>
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium">Nama Produk</th>
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium">Stok</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <?php if ($lowestStock->num_rows === 0): ?>
                                <tr>
                                    <td colspan="3" class="px-6 py-8 text-center text-gray-400">Belum ada data produk.</td>
                                </tr>
                                <?php else: $rank = 1; while ($item = $lowestStock->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-3 font-mono text-xs text-gray-500"><?= htmlspecialchars($item['code']) ?></td>
                                    <td class="px-6 py-3 font-medium text-gray-800"><?= htmlspecialchars($item['name']) ?></td>
                                    <td class="px-6 py-3">
                                        <?php if ($item['stock'] < 10): ?>
                                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-600">
                                                <?= $item['stock'] ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                                <?= $item['stock'] ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php $rank++; endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Panel Kanan: Top 5 Stok Tertinggi -->
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h2 class="font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fa-solid fa-arrow-trend-up text-green-500 text-sm"></i>
                            Top 5 Stok Tertinggi
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-gray-50">
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium">Kode</th>
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium">Nama Produk</th>
                                    <th class="text-left px-6 py-3 text-gray-500 font-medium">Stok</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <?php if ($highestStock->num_rows === 0): ?>
                                <tr>
                                    <td colspan="3" class="px-6 py-8 text-center text-gray-400">Belum ada data produk.</td>
                                </tr>
                                <?php else: $rank = 1; while ($item = $highestStock->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-3 font-mono text-xs text-gray-500"><?= htmlspecialchars($item['code']) ?></td>
                                    <td class="px-6 py-3 font-medium text-gray-800"><?= htmlspecialchars($item['name']) ?></td>
                                    <td class="px-6 py-3">
                                        <?php if ($item['stock'] < 10): ?>
                                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-600">
                                                <?= $item['stock'] ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                                <?= $item['stock'] ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php $rank++; endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div><!-- end grid dua panel -->

        </main>
    </div>
</div>

<!-- Chart.js CDN -->
<?php if (!empty($chartData)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    const labels = <?= json_encode($chartLabels) ?>;
    const data   = <?= json_encode($chartData) ?>;

    const ctx = document.getElementById('stockChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Stok Setelah Transaksi',
                data: data,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.08)',
                borderWidth: 2,
                pointBackgroundColor: '#2563eb',
                pointRadius: 4,
                pointHoverRadius: 6,
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            return ' Stok: ' + ctx.parsed.y;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 12 } }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.05)' },
                    ticks: { font: { size: 12 }, stepSize: 1 }
                }
            }
        }
    });
</script>
<?php endif; ?>

<?php include '../layouts/footer.php'; ?>