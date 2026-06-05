<?php
require_once '../config.php';
requireRole('admin');
$pageTitle = 'Barang Keluar';

$msg = '';
$msgType = '';

// TAMBAH
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $product_id       = (int)$_POST['product_id'];
    $quantity         = (int)$_POST['quantity'];
    $transaction_date = $_POST['transaction_date'] ?? date('Y-m-d');
    $note             = trim($_POST['note'] ?? '');
    $user_id          = $_SESSION['user_id'];
    if ($product_id && $quantity > 0) {
        $p = $conn->prepare("SELECT stock FROM products WHERE id=?");
        $p->bind_param("i", $product_id);
        $p->execute();
        $current_stock = $p->get_result()->fetch_assoc()['stock'];
        $p->close();
        if ($quantity > $current_stock) {
            $msg = 'Jumlah barang melebihi stok tersedia (stok: ' . $current_stock . ').';
            $msgType = 'error';
        } else {
            $stock_after = $current_stock - $quantity;
            $upd = $conn->prepare("UPDATE products SET stock=? WHERE id=?");
            $upd->bind_param("ii", $stock_after, $product_id);
            $upd->execute();
            $upd->close();
            $ins = $conn->prepare("INSERT INTO stock_transactions (product_id, user_id, type, quantity, stock_after, transaction_date, note) VALUES (?,?,'out',?,?,?,?)");
            $ins->bind_param("iiiiss", $product_id, $user_id, $quantity, $stock_after, $transaction_date, $note);
            $ins->execute();
            $ins->close();
            $msg = 'Barang keluar berhasil dicatat.';
            $msgType = 'success';
        }
    }
}

// HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)$_POST['id'];
    $t = $conn->prepare("SELECT product_id, quantity FROM stock_transactions WHERE id=? AND type='out'");
    $t->bind_param("i", $id);
    $t->execute();
    $trx = $t->get_result()->fetch_assoc();
    $t->close();
    if ($trx) {
        $upd = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id=?");
        $upd->bind_param("ii", $trx['quantity'], $trx['product_id']);
        $upd->execute();
        $upd->close();
        $del = $conn->prepare("DELETE FROM stock_transactions WHERE id=?");
        $del->bind_param("i", $id);
        $del->execute();
        $del->close();
        $msg = 'Data berhasil dihapus.';
        $msgType = 'success';
    }
}

// SEARCH
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $like = '%' . $conn->real_escape_string($search) . '%';
    $transactions = $conn->query("
        SELECT st.*, p.name as product_name, p.code as product_code, p.unit
        FROM stock_transactions st
        JOIN products p ON st.product_id=p.id
        WHERE st.type='out'
          AND (p.code LIKE '$like' OR p.name LIKE '$like' OR st.transaction_date LIKE '$like' OR st.note LIKE '$like')
        ORDER BY st.transaction_date DESC, st.id DESC
    ");
} else {
    $transactions = $conn->query("SELECT st.*, p.name as product_name, p.code as product_code, p.unit FROM stock_transactions st JOIN products p ON st.product_id=p.id WHERE st.type='out' ORDER BY st.transaction_date DESC, st.id DESC");
}

$products = $conn->query("SELECT id, name, code, unit, stock FROM products ORDER BY name ASC");
$productList = [];
while ($p = $products->fetch_assoc()) $productList[] = $p;
?>
<?php include '../layouts/header.php'; ?>
<div class="flex">
    <?php include '../layouts/sidebar.php'; ?>
    <div class="ml-64 flex-1 flex flex-col min-h-screen">
        <?php include '../layouts/navbar.php'; ?>
        <main class="p-6 flex-1">

            <?php if ($msg): ?>
            <div class="auto-hide-alert mb-4 px-4 py-3 rounded-lg text-sm flex items-center gap-2
                <?= $msgType === 'success' ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200' ?>">
                <i class="fa-solid <?= $msgType === 'success' ? 'fa-check-circle' : 'fa-circle-exclamation' ?>"></i>
                <?= htmlspecialchars($msg) ?>
            </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
                <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center gap-3">
                    <h2 class="font-semibold text-gray-800 mr-auto">Riwayat Barang Keluar</h2>
                    <form method="GET" action="" class="flex items-center gap-2">
                        <div class="relative">
                            <button
                                type="submit"
                                class="absolute inset-y-0 left-0 px-3 flex items-center text-red-500 hover:text-red-700 transition"
                                title="Cari">
                                <i class="fa-solid fa-magnifying-glass text-sm"></i>
                            </button>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                                placeholder="Cari produk, tanggal, keterangan..."
                                class="pl-8 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 w-64">
                        </div>
                        <?php if ($search !== ''): ?>
                        <a href="outgoing.php" class="text-sm text-gray-400 hover:text-gray-600 flex items-center gap-1">
                            <i class="fa-solid fa-xmark"></i> Reset
                        </a>
                        <?php endif; ?>
                    </form>
                    <button onclick="openModal('modalAdd')"
                        class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg flex items-center gap-2 transition">
                        <i class="fa-solid fa-plus"></i> Catat Barang Keluar
                    </button>
                </div>

                <?php if ($search !== ''): ?>
                <div class="px-6 py-2 bg-blue-50 border-b border-blue-100 text-xs text-blue-600">
                    Hasil pencarian: <strong>"<?= htmlspecialchars($search) ?>"</strong>
                    — <?= $transactions->num_rows ?> data ditemukan
                </div>
                <?php endif; ?>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Tanggal</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Produk</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Jumlah</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Stok Setelah</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Keterangan</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php if ($transactions->num_rows === 0): ?>
                            <tr><td colspan="6" class="px-6 py-8 text-center text-gray-400">
                                <?= $search !== '' ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada data barang keluar.' ?>
                            </td></tr>
                            <?php else: while ($row = $transactions->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-3 text-gray-500"><?= date('d/m/Y', strtotime($row['transaction_date'])) ?></td>
                                <td class="px-6 py-3">
                                    <p class="font-medium text-gray-800"><?= htmlspecialchars($row['product_name']) ?></p>
                                    <p class="text-xs text-gray-400 font-mono"><?= htmlspecialchars($row['product_code']) ?></p>
                                </td>
                                <td class="px-6 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-orange-100 text-orange-600">
                                        -<?= $row['quantity'] ?> <?= htmlspecialchars($row['unit']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-gray-600"><?= $row['stock_after'] ?></td>
                                <td class="px-6 py-3 text-gray-500"><?= htmlspecialchars($row['note'] ?? '-') ?></td>
                                <td class="px-6 py-3">
                                    <form id="del-<?= $row['id'] ?>" method="POST">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <button type="button" onclick="confirmDelete('del-<?= $row['id'] ?>')"
                                            class="text-red-500 hover:bg-red-50 px-3 py-1.5 rounded-lg text-xs font-medium transition">
                                            <i class="fa-solid fa-trash mr-1"></i>Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Modal Tambah -->
<div id="modalAdd" class="modal-backdrop hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl w-full max-w-md mx-4 shadow-xl" onclick="event.stopPropagation()">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-semibold text-gray-800">Catat Barang Keluar</h3>
            <button onclick="closeModal('modalAdd')" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="add">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Produk <span class="text-red-500">*</span></label>
                <select name="product_id" required onchange="updateStock(this)"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Pilih Produk --</option>
                    <?php foreach($productList as $p): ?>
                    <option value="<?= $p['id'] ?>" data-stock="<?= $p['stock'] ?>" data-unit="<?= htmlspecialchars($p['unit']) ?>">
                        <?= htmlspecialchars($p['code'] . ' - ' . $p['name']) ?> (stok: <?= $p['stock'] ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs text-gray-400 mt-1">Stok tersedia: <span id="currentStock" class="font-medium">-</span></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal <span class="text-red-500">*</span></label>
                <input type="date" name="transaction_date" value="<?= date('Y-m-d') ?>" required
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah <span class="text-red-500">*</span></label>
                <input type="number" name="quantity" id="qtyInput" min="1" required
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p id="stockWarning" class="text-xs text-red-500 mt-1 hidden">
                    <i class="fa-solid fa-triangle-exclamation mr-1"></i>Jumlah barang melebihi stok tersedia!
                </p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Keterangan</label>
                <input type="text" name="note" placeholder="Opsional"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modalAdd')" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm bg-red-600 text-white hover:bg-red-700 rounded-lg transition font-medium">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
let maxStock = 0;
function updateStock(sel) {
    const opt = sel.options[sel.selectedIndex];
    maxStock = parseInt(opt.dataset.stock) || 0;
    const unit = opt.dataset.unit || '';
    document.getElementById('currentStock').textContent = maxStock + ' ' + unit;
}
document.getElementById('qtyInput').addEventListener('input', function() {
    const warn = document.getElementById('stockWarning');
    if (parseInt(this.value) > maxStock) {
        warn.classList.remove('hidden');
    } else {
        warn.classList.add('hidden');
    }
});
</script>

<?php include '../layouts/footer.php'; ?>