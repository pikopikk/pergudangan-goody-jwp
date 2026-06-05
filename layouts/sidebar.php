<?php
$currentPage = basename($_SERVER['PHP_SELF']);

function sidebarLink($href, $icon, $label, $current) {
    $file   = basename($href);
    $active = ($current === $file) ? 'active' : '';
    echo "<a href='/pergudangan-goody-jwp/$href' class='sidebar-link $active flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm text-red-100 transition-all'>
        <i class='$icon w-4 text-center'></i>
        <span>$label</span>
    </a>";
}
?>

<aside class="w-64 min-h-screen bg-slate-900 flex flex-col fixed top-0 left-0 z-20">
    <!-- Logo -->
    <div class="px-6 py-5 border-b border-red-800">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 bg-red-500 rounded-lg flex items-center justify-center">
                <i class="fa-solid fa-warehouse text-white text-base"></i>
            </div>
            <div>
                <p class="text-white font-bold text-base leading-none">GoodyStorage</p>
                <p class="text-red-300 text-xs mt-0.5">Manajemen Persediaan</p>
            </div>
        </div>
    </div>

    <!-- Menu -->
    <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">

        <?php sidebarLink('pages/dashboard.php', 'fa-solid fa-chart-pie', 'Dashboard', $currentPage); ?>

        <?php if (isAdmin()): ?>
        <p class="text-red-400 text-xs font-semibold uppercase tracking-widest px-4 pt-4 pb-1">Persediaan</p>
        <?php sidebarLink('pages/incoming.php', 'fa-solid fa-arrow-down', 'Barang Masuk', $currentPage); ?>
        <?php sidebarLink('pages/outgoing.php', 'fa-solid fa-arrow-up', 'Barang Keluar', $currentPage); ?>

        <p class="text-red-400 text-xs font-semibold uppercase tracking-widest px-4 pt-4 pb-1">Master Data</p>
        <?php sidebarLink('pages/categories.php', 'fa-solid fa-tags', 'Kategori Barang', $currentPage); ?>
        <?php sidebarLink('pages/products.php', 'fa-solid fa-box-open', 'Daftar Barang', $currentPage); ?>

        <p class="text-red-400 text-xs font-semibold uppercase tracking-widest px-4 pt-4 pb-1">Pengguna</p>
        <?php sidebarLink('pages/users.php', 'fa-solid fa-users', 'Manajemen Pengguna', $currentPage); ?>
        <?php endif; ?>

        <p class="text-red-400 text-xs font-semibold uppercase tracking-widest px-4 pt-4 pb-1">Lainnya</p>
        <?php sidebarLink('pages/reports.php', 'fa-solid fa-file-lines', 'Laporan', $currentPage); ?>
        <?php sidebarLink('pages/profile.php', 'fa-solid fa-circle-user', 'Profil', $currentPage); ?>

    </nav>

    <!-- Logout -->
    <div class="px-3 py-4 border-t border-red-800">
        <a href="/pergudangan-goody-jwp/auth/logout.php"
           class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm text-red-300 hover:bg-red-900/40 transition-all">
            <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>