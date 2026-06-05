<header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 sticky top-0 z-10">
    <h1 class="text-lg font-semibold text-gray-800">
        <?= isset($pageTitle) ? $pageTitle : 'Dashboard' ?>
    </h1>
    <div class="flex items-center gap-3">
        <div class="text-right">
            <p class="text-sm font-semibold text-gray-700"><?= htmlspecialchars($_SESSION['name'] ?? 'User') ?></p>
            <p class="text-xs text-gray-400 capitalize"><?= htmlspecialchars($_SESSION['role'] ?? '') ?></p>
        </div>
        <a href="/pergudangan-goody-jwp/pages/profile.php"
           class="w-9 h-9 rounded-full bg-red-600 flex items-center justify-center text-white text-sm font-bold hover:bg-red-700 transition">
            <?= strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)) ?>
        </a>
    </div>
</header>
