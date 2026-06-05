<?php
require_once '../config.php';
requireRole('admin');
$pageTitle = 'Daftar Barang';

$msg = '';
$msgType = '';

// TAMBAH
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $category_id   = (int)$_POST['category_id'];
    $code          = trim($_POST['code'] ?? '');
    $name          = trim($_POST['name'] ?? '');
    $unit          = trim($_POST['unit'] ?? 'pcs');
    $minimum_stock = (int)$_POST['minimum_stock'];
    $description   = trim($_POST['description'] ?? '');
    if ($category_id && $code && $name) {
        $stmt = $conn->prepare("INSERT INTO products (category_id, code, name, unit, stock, minimum_stock, description) VALUES (?,?,?,?,0,?,?)");
        $stmt->bind_param("isssss", $category_id, $code, $name, $unit, $minimum_stock, $description);
        if ($stmt->execute()) {
            $msg = 'Produk berhasil ditambahkan.';
            $msgType = 'success';
        } else {
            $msg = 'Kode produk sudah digunakan.';
            $msgType = 'error';
        }
        $stmt->close();
    }
}

// EDIT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $id            = (int)$_POST['id'];
    $category_id   = (int)$_POST['category_id'];
    $code          = trim($_POST['code'] ?? '');
    $name          = trim($_POST['name'] ?? '');
    $unit          = trim($_POST['unit'] ?? 'pcs');
    $minimum_stock = (int)$_POST['minimum_stock'];
    $description   = trim($_POST['description'] ?? '');
    if ($id && $category_id && $code && $name) {
        $stmt = $conn->prepare("UPDATE products SET category_id=?, code=?, name=?, unit=?, minimum_stock=?, description=? WHERE id=?");
        $stmt->bind_param("isssssi", $category_id, $code, $name, $unit, $minimum_stock, $description, $id);
        $stmt->execute();
        $stmt->close();
        $msg = 'Produk berhasil diperbarui.';
        $msgType = 'success';
    }
}

// HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)$_POST['id'];
    $check = $conn->prepare("SELECT COUNT(*) as c FROM stock_transactions WHERE product_id=?");
    $check->bind_param("i", $id);
    $check->execute();
    $count = $check->get_result()->fetch_assoc()['c'];
    $check->close();
    if ($count > 0) {
        $msg = 'Produk tidak bisa dihapus karena memiliki riwayat transaksi.';
        $msgType = 'error';
    } else {
        $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $msg = 'Produk berhasil dihapus.';
        $msgType = 'success';
    }
}

// SEARCH
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $like = '%' . $conn->real_escape_string($search) . '%';
    $products = $conn->query("
        SELECT p.*, c.name as category_name
        FROM products p LEFT JOIN categories c ON p.category_id=c.id
        WHERE p.code LIKE '$like' OR p.name LIKE '$like' OR c.name LIKE '$like' OR p.stock LIKE '$like'
        ORDER BY p.stock ASC
    ");
} else {
    $products = $conn->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id ORDER BY p.stock ASC");
}

$categories = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");
$catList = [];
while ($c = $categories->fetch_assoc()) $catList[] = $c;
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
                    <h2 class="font-semibold text-gray-800 mr-auto">Daftar Barang</h2>
                    <form method="GET" action="" class="flex items-center gap-2">
                        <div class="relative">
                            <button
                                type="submit"
                                class="absolute inset-y-0 left-0 px-3 flex items-center text-red-500 hover:text-red-700 transition"
                                title="Cari">
                                <i class="fa-solid fa-magnifying-glass text-sm"></i>
                            </button>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                                placeholder="Cari kode, nama, kategori..."
                                class="pl-8 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 w-64">
                        </div>
                        <?php if ($search !== ''): ?>
                        <a href="products.php" class="text-sm text-gray-400 hover:text-gray-600 flex items-center gap-1">
                            <i class="fa-solid fa-xmark"></i> Reset
                        </a>
                        <?php endif; ?>
                    </form>
                    <button onclick="openModal('modalAdd')"
                        class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg flex items-center gap-2 transition">
                        <i class="fa-solid fa-plus"></i> Tambah Produk
                    </button>
                </div>

                <?php if ($search !== ''): ?>
                <div class="px-6 py-2 bg-blue-50 border-b border-blue-100 text-xs text-blue-600">
                    Hasil pencarian: <strong>"<?= htmlspecialchars($search) ?>"</strong>
                    — <?= $products->num_rows ?> data ditemukan
                </div>
                <?php endif; ?>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Kode</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Nama Produk</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Kategori</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Stok</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Min. Stok</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php if ($products->num_rows === 0): ?>
                            <tr><td colspan="6" class="px-6 py-8 text-center text-gray-400">
                                <?= $search !== '' ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada data produk.' ?>
                            </td></tr>
                            <?php else: while ($row = $products->fetch_assoc()): ?>
                            <?php $isLow = $row['minimum_stock'] > 0 && $row['stock'] <= $row['minimum_stock']; ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-3 font-mono text-gray-600 text-xs"><?= htmlspecialchars($row['code']) ?></td>
                                <td class="px-6 py-3 font-medium text-gray-800"><?= htmlspecialchars($row['name']) ?></td>
                                <td class="px-6 py-3 text-gray-500"><?= htmlspecialchars($row['category_name'] ?? '-') ?></td>
                                <td class="px-6 py-3">
                                    <?php if ($isLow): ?>
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-600">
                                        <?= $row['stock'] ?> <?= htmlspecialchars($row['unit']) ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="text-gray-700"><?= $row['stock'] ?> <?= htmlspecialchars($row['unit']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-3 text-gray-500"><?= $row['minimum_stock'] ?></td>
                                <td class="px-6 py-3 flex items-center gap-2">
                                    <button onclick='openEditModal(<?= json_encode($row) ?>)'
                                        class="text-blue-600 hover:bg-blue-50 px-3 py-1.5 rounded-lg text-xs font-medium transition">
                                        <i class="fa-solid fa-pen-to-square mr-1"></i>Edit
                                    </button>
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
    <div class="bg-white rounded-xl w-full max-w-lg mx-4 shadow-xl" onclick="event.stopPropagation()">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-semibold text-gray-800">Tambah Produk</h3>
            <button onclick="closeModal('modalAdd')" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" class="p-6 grid grid-cols-2 gap-4">
            <input type="hidden" name="action" value="add">
            <div class="col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Kategori <span class="text-red-500">*</span></label>
                <select name="category_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach($catList as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Kode Produk <span class="text-red-500">*</span></label>
                <input type="text" name="code" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Satuan</label>
                <input type="text" name="unit" value="pcs" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Produk <span class="text-red-500">*</span></label>
                <input type="text" name="name" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Minimum Stok</label>
                <input type="number" name="minimum_stock" value="0" min="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                <input type="text" name="description" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="col-span-2 flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modalAdd')" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm bg-red-600 text-white hover:bg-red-700 rounded-lg transition font-medium">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div id="modalEdit" class="modal-backdrop hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl w-full max-w-lg mx-4 shadow-xl" onclick="event.stopPropagation()">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-semibold text-gray-800">Edit Produk</h3>
            <button onclick="closeModal('modalEdit')" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" class="p-6 grid grid-cols-2 gap-4">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div class="col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Kategori <span class="text-red-500">*</span></label>
                <select name="category_id" id="editCategoryId" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <?php foreach($catList as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Kode Produk <span class="text-red-500">*</span></label>
                <input type="text" name="code" id="editCode" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Satuan</label>
                <input type="text" name="unit" id="editUnit" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Produk <span class="text-red-500">*</span></label>
                <input type="text" name="name" id="editName" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Minimum Stok</label>
                <input type="number" name="minimum_stock" id="editMinStock" min="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                <input type="text" name="description" id="editDesc" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="col-span-2 flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modalEdit')" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm bg-red-600 text-white hover:bg-red-700 rounded-lg transition font-medium">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(data) {
    document.getElementById('editId').value         = data.id;
    document.getElementById('editCategoryId').value = data.category_id;
    document.getElementById('editCode').value       = data.code;
    document.getElementById('editName').value       = data.name;
    document.getElementById('editUnit').value       = data.unit;
    document.getElementById('editMinStock').value   = data.minimum_stock;
    document.getElementById('editDesc').value       = data.description || '';
    openModal('modalEdit');
}
</script>

<?php include '../layouts/footer.php'; ?>