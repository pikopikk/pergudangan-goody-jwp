<?php
require_once '../config.php';
requireRole('admin');
$pageTitle = 'Kategori Barang';

$msg = '';
$msgType = '';

// TAMBAH
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    if ($name) {
        $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $desc);
        $stmt->execute();
        $stmt->close();
        $msg = 'Kategori berhasil ditambahkan.';
        $msgType = 'success';
    }
}

// EDIT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $id   = (int)$_POST['id'];
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    if ($id && $name) {
        $stmt = $conn->prepare("UPDATE categories SET name=?, description=? WHERE id=?");
        $stmt->bind_param("ssi", $name, $desc, $id);
        $stmt->execute();
        $stmt->close();
        $msg = 'Kategori berhasil diperbarui.';
        $msgType = 'success';
    }
}

// HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)$_POST['id'];
    $check = $conn->prepare("SELECT COUNT(*) as c FROM products WHERE category_id=?");
    $check->bind_param("i", $id);
    $check->execute();
    $count = $check->get_result()->fetch_assoc()['c'];
    $check->close();
    if ($count > 0) {
        $msg = 'Kategori tidak bisa dihapus karena masih memiliki produk.';
        $msgType = 'error';
    } else {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $msg = 'Kategori berhasil dihapus.';
        $msgType = 'success';
    }
}

// SEARCH
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $like = '%' . $conn->real_escape_string($search) . '%';
    $categories = $conn->query("SELECT * FROM categories WHERE name LIKE '$like' OR description LIKE '$like' ORDER BY name ASC");
} else {
    $categories = $conn->query("SELECT * FROM categories ORDER BY name ASC");
}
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
                <!-- Header tabel: judul + search + tombol tambah -->
                <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center gap-3">
                    <h2 class="font-semibold text-gray-800 mr-auto">Daftar Kategori</h2>
                    <!-- Search -->
                    <form method="GET" action="" class="flex items-center gap-2">
                        <div class="relative">
                            <button
                                type="submit"
                                class="absolute inset-y-0 left-0 px-3 flex items-center text-red-500 hover:text-red-700 transition"
                                title="Cari">
                                <i class="fa-solid fa-magnifying-glass text-sm"></i>
                            </button>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                                placeholder="Cari nama atau deskripsi..."
                                class="pl-8 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 w-60">
                        </div>
                        <?php if ($search !== ''): ?>
                        <a href="categories.php" class="text-sm text-gray-400 hover:text-gray-600 flex items-center gap-1">
                            <i class="fa-solid fa-xmark"></i> Reset
                        </a>
                        <?php endif; ?>
                    </form>
                    <button onclick="openModal('modalAdd')"
                        class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg flex items-center gap-2 transition">
                        <i class="fa-solid fa-plus"></i> Tambah Kategori
                    </button>
                </div>

                <?php if ($search !== ''): ?>
                <div class="px-6 py-2 bg-blue-50 border-b border-blue-100 text-xs text-blue-600">
                    Menampilkan hasil pencarian untuk: <strong>"<?= htmlspecialchars($search) ?>"</strong>
                    — <?= $categories->num_rows ?> data ditemukan
                </div>
                <?php endif; ?>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="text-left px-6 py-3 text-gray-500 font-medium w-8">#</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Nama Kategori</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Deskripsi</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php if ($categories->num_rows === 0): ?>
                            <tr><td colspan="4" class="px-6 py-8 text-center text-gray-400">
                                <?= $search !== '' ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada data kategori.' ?>
                            </td></tr>
                            <?php else: $no=1; while ($row = $categories->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-3 text-gray-400"><?= $no++ ?></td>
                                <td class="px-6 py-3 font-medium text-gray-800"><?= htmlspecialchars($row['name']) ?></td>
                                <td class="px-6 py-3 text-gray-500"><?= htmlspecialchars($row['description'] ?? '-') ?></td>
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
    <div class="bg-white rounded-xl w-full max-w-md mx-4 shadow-xl" onclick="event.stopPropagation()">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-semibold text-gray-800">Tambah Kategori</h3>
            <button onclick="closeModal('modalAdd')" class="text-gray-400 hover:text-gray-600">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="add">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Kategori <span class="text-red-500">*</span></label>
                <input type="text" name="name" required
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                <textarea name="description" rows="3"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modalAdd')"
                    class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">Batal</button>
                <button type="submit"
                    class="px-4 py-2 text-sm bg-red-600 text-white hover:bg-red-700 rounded-lg transition font-medium">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div id="modalEdit" class="modal-backdrop hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl w-full max-w-md mx-4 shadow-xl" onclick="event.stopPropagation()">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-semibold text-gray-800">Edit Kategori</h3>
            <button onclick="closeModal('modalEdit')" class="text-gray-400 hover:text-gray-600">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Kategori <span class="text-red-500">*</span></label>
                <input type="text" name="name" id="editName" required
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                <textarea name="description" id="editDescription" rows="3"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modalEdit')"
                    class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">Batal</button>
                <button type="submit"
                    class="px-4 py-2 text-sm bg-red-600 text-white hover:bg-red-700 rounded-lg transition font-medium">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(data) {
    document.getElementById('editId').value          = data.id;
    document.getElementById('editName').value        = data.name;
    document.getElementById('editDescription').value = data.description || '';
    openModal('modalEdit');
}
</script>

<?php include '../layouts/footer.php'; ?>