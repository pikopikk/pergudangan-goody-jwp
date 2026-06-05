<?php
require_once '../config.php';
requireLogin();
$pageTitle = 'Profil Saya';

$msg = '';
$msgType = '';

// Update password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old_password   = $_POST['old_password'] ?? '';
    $new_password   = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!password_verify($old_password, $user['password'])) {
        $msg = 'Password lama tidak sesuai.';
        $msgType = 'error';
    } elseif (strlen($new_password) < 6) {
        $msg = 'Password baru minimal 6 karakter.';
        $msgType = 'error';
    } elseif ($new_password !== $confirm_password) {
        $msg = 'Konfirmasi password tidak cocok.';
        $msgType = 'error';
    } else {
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $upd  = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $upd->bind_param("si", $hash, $_SESSION['user_id']);
        $upd->execute();
        $upd->close();
        $msg = 'Password berhasil diperbarui.';
        $msgType = 'success';
    }
}
?>
<?php include '../layouts/header.php'; ?>
<div class="flex">
    <?php include '../layouts/sidebar.php'; ?>
    <div class="ml-64 flex-1 flex flex-col min-h-screen">
        <?php include '../layouts/navbar.php'; ?>
        <main class="p-6 flex-1">

            <div class="max-w-xl">

                <?php if ($msg): ?>
                <div class="auto-hide-alert mb-4 px-4 py-3 rounded-lg text-sm flex items-center gap-2
                    <?= $msgType === 'success' ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200' ?>">
                    <i class="fa-solid <?= $msgType === 'success' ? 'fa-check-circle' : 'fa-circle-exclamation' ?>"></i>
                    <?= htmlspecialchars($msg) ?>
                </div>
                <?php endif; ?>

                <!-- Info User -->
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 mb-5">
                    <div class="flex items-center gap-4 mb-5">
                        <div class="w-14 h-14 bg-red-600 rounded-full flex items-center justify-center text-white text-2xl font-bold">
                            <?= strtoupper(substr($_SESSION['name'], 0, 1)) ?>
                        </div>
                        <div>
                            <h2 class="font-semibold text-gray-800 text-lg"><?= htmlspecialchars($_SESSION['name']) ?></h2>
                            <p class="text-gray-500 text-sm">@<?= htmlspecialchars($_SESSION['username']) ?></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="text-gray-400 text-xs mb-0.5">Nama</p>
                            <p class="font-medium text-gray-700"><?= htmlspecialchars($_SESSION['name']) ?></p>
                        </div>
                        <div>
                            <p class="text-gray-400 text-xs mb-0.5">Username</p>
                            <p class="font-medium text-gray-700"><?= htmlspecialchars($_SESSION['username']) ?></p>
                        </div>
                        <div>
                            <p class="text-gray-400 text-xs mb-0.5">Role</p>
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold
                                <?= $_SESSION['role'] === 'admin' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700' ?>">
                                <?= ucfirst($_SESSION['role']) ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Ganti Password -->
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">Ganti Password</h3>
                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Password Lama <span class="text-red-500">*</span></label>
                            <input type="password" name="old_password" required
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru <span class="text-red-500">*</span></label>
                            <input type="password" name="new_password" required minlength="6"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password Baru <span class="text-red-500">*</span></label>
                            <input type="password" name="confirm_password" required minlength="6"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <button type="submit"
                            class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                            Simpan Password
                        </button>
                    </form>
                </div>

            </div>
        </main>
    </div>
</div>
<?php include '../layouts/footer.php'; ?>
