<?php
require_once '../config.php';
requireLogin();
$pageTitle = 'Laporan';

$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo   = $_GET['date_to']   ?? date('Y-m-d');
$type     = $_GET['type']      ?? 'all';
$search   = trim($_GET['search'] ?? '');

$where = "WHERE st.transaction_date BETWEEN ? AND ?";
$params = [$dateFrom, $dateTo];
$types  = "ss";

if ($type === 'in') {
    $where .= " AND st.type='in'";
}

if ($type === 'out') {
    $where .= " AND st.type='out'";
}

if ($search !== '') {
    $where .= " AND (
        p.name LIKE ?
        OR p.code LIKE ?
        OR u.name LIKE ?
        OR st.note LIKE ?
        OR CAST(st.quantity AS CHAR) LIKE ?
    )";

    $keyword = "%{$search}%";

    $params[] = $keyword; // p.name
    $params[] = $keyword; // p.code
    $params[] = $keyword; // u.name
    $params[] = $keyword; // st.note
    $params[] = $keyword; // st.quantity

    $types .= "sssss";
}

$stmt = $conn->prepare("
    SELECT st.*, p.name as product_name, p.code as product_code, p.unit, u.name as user_name
    FROM stock_transactions st
    JOIN products p ON st.product_id = p.id
    JOIN users u ON st.user_id = u.id
    $where
    ORDER BY st.transaction_date DESC, st.id DESC
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Hitung total
$totalIn  = 0;
$totalOut = 0;
$rows = [];
while ($r = $result->fetch_assoc()) {
    if ($r['type'] === 'in')  $totalIn  += $r['quantity'];
    if ($r['type'] === 'out') $totalOut += $r['quantity'];
    $rows[] = $r;
}
$stmt->close();
?>
<?php include '../layouts/header.php'; ?>
<div class="flex">
    <?php include '../layouts/sidebar.php'; ?>
    <div class="ml-64 flex-1 flex flex-col min-h-screen">
        <?php include '../layouts/navbar.php'; ?>
        <main class="p-6 flex-1">

            <!-- Filter -->
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-5">
                <form method="GET" class="flex flex-wrap items-end gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Awal</label>
                        <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>"
                            class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Akhir</label>
                        <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>"
                            class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jenis</label>
                        <select name="type"
                            class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-500">
                            <option value="all" <?= $type==='all' ? 'selected':'' ?>>Semua</option>
                            <option value="in" <?= $type==='in' ? 'selected':'' ?>>Barang Masuk</option>
                            <option value="out" <?= $type==='out' ? 'selected':'' ?>>Barang Keluar</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Pencarian
                        </label>

                        <div class="relative">
                            <button
                                type="submit"
                                class="absolute inset-y-0 left-0 px-3 flex items-center text-gray-500 hover:text-red-600 transition">
                                <i class="fa-solid fa-magnifying-glass text-sm"></i>
                            </button>

                            <input
                                type="text"
                                name="search"
                                value="<?= htmlspecialchars($search) ?>"
                                placeholder="Produk, kode, user..."
                                class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500">
                        </div>
                    </div>
                    <button type="submit"
                        class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition flex items-center gap-2">
                        <i class="fa-solid fa-filter"></i> Filter
                    </button>

                    <?php if (
                        $search !== '' ||
                        $type !== 'all' ||
                        $dateFrom !== date('Y-m-01') ||
                        $dateTo !== date('Y-m-d')
                    ): ?>
                    <a href="reports.php"
                    class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg transition flex items-center gap-2">
                        <i class="fa-solid fa-rotate-left"></i>
                        Reset
                    </a>
                    <?php endif; ?>

                    <button type="button" onclick="window.print()"
                        class="bg-gray-700 hover:bg-gray-800 text-white text-sm font-medium px-4 py-2 rounded-lg transition flex items-center gap-2">
                        <i class="fa-solid fa-print"></i> Cetak
                    </button>
                </form>
            </div>

            <!-- Ringkasan -->
            <div class="grid grid-cols-3 gap-4 mb-5">
                <div class="bg-white rounded-xl p-4 border border-gray-100 shadow-sm text-center">
                    <p class="text-xs text-gray-500 mb-1">Total Transaksi</p>
                    <p class="text-2xl font-bold text-gray-800"><?= count($rows) ?></p>
                </div>
                <div class="bg-white rounded-xl p-4 border border-gray-100 shadow-sm text-center">
                    <p class="text-xs text-gray-500 mb-1">Total Masuk</p>
                    <p class="text-2xl font-bold text-green-600"><?= $totalIn ?></p>
                </div>
                <div class="bg-white rounded-xl p-4 border border-gray-100 shadow-sm text-center">
                    <p class="text-xs text-gray-500 mb-1">Total Keluar</p>
                    <p class="text-2xl font-bold text-orange-500"><?= $totalOut ?></p>
                </div>
            </div>

            <!-- <?php if ($search !== ''): ?>
            <div class="mb-4 px-4 py-3 bg-blue-50 border border-blue-100 rounded-lg text-sm text-blue-700">
                Menampilkan hasil pencarian untuk:
                <strong><?= htmlspecialchars($search) ?></strong>
                (<?= count($rows) ?> data ditemukan)
            </div>
            <?php endif; ?> -->

            <!-- Tabel -->
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h2 class="font-semibold text-gray-800">
                        Laporan Transaksi
                        <span class="text-gray-400 font-normal text-sm ml-2">
                            <?= date('d/m/Y', strtotime($dateFrom)) ?> — <?= date('d/m/Y', strtotime($dateTo)) ?>
                        </span>
                    </h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Tanggal</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Produk</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Jenis</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Jumlah</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Stok Setelah</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Oleh</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php if (empty($rows)): ?>
                            <tr><td colspan="7" class="px-6 py-8 text-center text-gray-400">Tidak ada data pada periode ini.</td></tr>
                            <?php else: foreach($rows as $row): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-3 text-gray-500"><?= date('d/m/Y', strtotime($row['transaction_date'])) ?></td>
                                <td class="px-6 py-3">
                                    <p class="font-medium text-gray-800"><?= htmlspecialchars($row['product_name']) ?></p>
                                    <p class="text-xs text-gray-400 font-mono"><?= htmlspecialchars($row['product_code']) ?></p>
                                </td>
                                <td class="px-6 py-3">
                                    <?php if ($row['type'] === 'in'): ?>
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-700">Masuk</span>
                                    <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-orange-100 text-orange-600">Keluar</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-3 font-medium <?= $row['type']==='in' ? 'text-green-600' : 'text-orange-500' ?>">
                                    <?= $row['type']==='in' ? '+' : '-' ?><?= $row['quantity'] ?> <?= htmlspecialchars($row['unit']) ?>
                                </td>
                                <td class="px-6 py-3 text-gray-600"><?= $row['stock_after'] ?></td>
                                <td class="px-6 py-3 text-gray-500"><?= htmlspecialchars($row['user_name']) ?></td>
                                <td class="px-6 py-3 text-gray-500"><?= htmlspecialchars($row['note'] ?? '-') ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<style>
@media print {
    aside, header, form, button { display: none !important; }
    .ml-64 { margin-left: 0 !important; }
    body { background: white; }
}
</style>

<?php include '../layouts/footer.php'; ?>
