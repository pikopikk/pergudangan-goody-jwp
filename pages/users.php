<?php
require_once '../config.php';
requireRole('admin');
$pageTitle = 'Manajemen Pengguna';

$msg = '';
$msgType = '';

// TAMBAH
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name     = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'admin';
    if ($name && $username && $password) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (name, username, password, role) VALUES (?,?,?,?)");
        $stmt->bind_param("ssss", $name, $username, $hash, $role);
        if ($stmt->execute()) {
            $msg = 'Pengguna berhasil ditambahkan.';
            $msgType = 'success';
        } else {
            $msg = 'Username sudah digunakan.';
            $msgType = 'error';
        }
        $stmt->close();
    }
}

// EDIT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $id       = (int)$_POST['id'];
    $name     = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $role     = $_POST['role'] ?? 'admin';
    $password = $_POST['password'] ?? '';
    if ($id && $name && $username) {
        if ($password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET name=?, username=?, password=?, role=? WHERE id=?");
            $stmt->bind_param("ssssi", $name, $username, $hash, $role, $id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET name=?, username=?, role=? WHERE id=?");
            $stmt->bind_param("sssi", $name, $username, $role, $id);
        }
        $stmt->execute();
        $stmt->close();
        $msg = 'Pengguna berhasil diperbarui.';
        $msgType = 'success';
    }
}

// HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)$_POST['id'];
    if ($id == $_SESSION['user_id']) {
        $msg = 'Tidak bisa menghapus akun sendiri.';
        $msgType = 'error';
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $msg = 'Pengguna berhasil dihapus.';
        $msgType = 'success';
    }
}

// SEARCH
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $like = '%' . $conn->real_escape_string($search) . '%';
    $users = $conn->query("SELECT id, name, username, role, created_at FROM users WHERE name LIKE '$like' OR username LIKE '$like' OR role LIKE '$like' ORDER BY name ASC");
} else {
    $users = $conn->query("SELECT id, name, username, role, created_at FROM users ORDER BY name ASC");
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
                <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center gap-3">
                    <h2 class="font-semibold text-gray-800 mr-auto">Daftar Pengguna</h2>
                    <form method="GET" action="" class="flex items-center gap-2">
                        <div class="relative">
                            <button
                                type="submit"
                                class="absolute inset-y-0 left-0 px-3 flex items-center text-red-500 hover:text-red-700 transition"
                                title="Cari">
                                <i class="fa-solid fa-magnifying-glass text-sm"></i>
                            </button>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                                placeholder="Cari nama, username, role..."
                                class="pl-8 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-red-500 w-60">
                        </div>
                        <?php if ($search !== ''): ?>
                        <a href="users.php" class="text-sm text-gray-400 hover:text-gray-600 flex items-center gap-1">
                            <i class="fa-solid fa-xmark"></i> Reset
                        </a>
                        <?php endif; ?>
                    </form>
                    <button onclick="openModal('modalAdd')"
                        class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg flex items-center gap-2 transition">
                        <i class="fa-solid fa-plus"></i> Tambah Pengguna
                    </button>
                </div>

                <?php if ($search !== ''): ?>
                <div class="px-6 py-2 bg-blue-50 border-b border-blue-100 text-xs text-blue-600">
                    Hasil pencarian: <strong>"<?= htmlspecialchars($search) ?>"</strong>
                    — <?= $users->num_rows ?> data ditemukan
                </div>
                <?php endif; ?>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">#</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Nama</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Username</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Role</th>
                                <th class="text-left px-6 py-3 text-gray-500 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php if ($users->num_rows === 0): ?>
                            <tr><td colspan="5" class="px-6 py-8 text-center text-gray-400">
                                <?= $search !== '' ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada pengguna.' ?>
                            </td></tr>
                            <?php else: $no=1; while ($row = $users->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-3 text-gray-400"><?= $no++ ?></td>
                                <td class="px-6 py-3 font-medium text-gray-800"><?= htmlspecialchars($row['name']) ?></td>
                                <td class="px-6 py-3 text-gray-600 font-mono text-xs"><?= htmlspecialchars($row['username']) ?></td>
                                <td class="px-6 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold
                                        <?= $row['role'] === 'admin' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700' ?>">
                                        <?= ucfirst($row['role']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-3 flex items-center gap-2">
                                    <button onclick='openEditModal(<?= json_encode($row) ?>)'
                                        class="text-blue-600 hover:bg-blue-50 px-3 py-1.5 rounded-lg text-xs font-medium transition">
                                        <i class="fa-solid fa-pen-to-square mr-1"></i>Edit
                                    </button>
                                    <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                    <form id="del-<?= $row['id'] ?>" method="POST">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <button type="button" onclick="confirmDelete('del-<?= $row['id'] ?>')"
                                            class="text-red-500 hover:bg-red-50 px-3 py-1.5 rounded-lg text-xs font-medium transition">
                                            <i class="fa-solid fa-trash mr-1"></i>Hapus
                                        </button>
                                    </form>
                                    <?php endif; ?>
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
            <h3 class="font-semibold text-gray-800">Tambah Pengguna</h3>
            <button onclick="closeModal('modalAdd')" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="add">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                <input type="text" name="name" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Username <span class="text-red-500">*</span></label>
                <input type="text" name="username" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password <span class="text-red-500">*</span></label>
                <input type="password" name="password" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                <select name="role" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="admin">Admin</option>
                    <option value="owner">Owner</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modalAdd')" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm bg-red-600 text-white hover:bg-red-700 rounded-lg transition font-medium">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div id="modalEdit" class="modal-backdrop hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl w-full max-w-md mx-4 shadow-xl" onclick="event.stopPropagation()">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-semibold text-gray-800">Edit Pengguna</h3>
            <button onclick="closeModal('modalEdit')" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                <input type="text" name="name" id="editName" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Username <span class="text-red-500">*</span></label>
                <input type="text" name="username" id="editUsername" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru <span class="text-gray-400 font-normal">(kosongkan jika tidak diubah)</span></label>
                <input type="password" name="password" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                <select name="role" id="editRole" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="admin">Admin</option>
                    <option value="owner">Owner</option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modalEdit')" class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm bg-red-600 text-white hover:bg-red-700 rounded-lg transition font-medium">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(data) {
    document.getElementById('editId').value       = data.id;
    document.getElementById('editName').value     = data.name;
    document.getElementById('editUsername').value = data.username;
    document.getElementById('editRole').value     = data.role;
    openModal('modalEdit');
}
</script>

<?php include '../layouts/footer.php'; ?>   