  </main>
</div><!-- end wrapper -->

 <!-- CUSTOM DELETE CONFIRMATION MODAL, Dipusatkan di sini agar tersedia di semua halaman -->
<div id="modalDeleteConfirm" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl w-full max-w-sm mx-4 shadow-xl">
        <div class="p-6">
            <div class="flex items-center justify-center w-12 h-12 bg-red-100 rounded-full mx-auto mb-4">
                <i class="fa-solid fa-trash text-red-500 text-lg"></i>
            </div>
            <h3 class="text-center font-semibold text-gray-800 text-base mb-2">Konfirmasi Hapus</h3>
            <p class="text-center text-gray-500 text-sm leading-relaxed">
                Data yang dihapus tidak dapat dikembalikan.<br>Apakah Anda yakin ingin melanjutkan?
            </p>
        </div>
        <div class="flex border-t border-gray-100">
            <button onclick="cancelDelete()"
                class="flex-1 px-4 py-3 text-sm text-gray-600 hover:bg-gray-50 rounded-bl-xl transition font-medium">
                Batal
            </button>
            <div class="w-px bg-gray-100"></div>
            <button onclick="executeDelete()"
                class="flex-1 px-4 py-3 text-sm text-red-600 hover:bg-red-50 rounded-br-xl transition font-medium">
                Hapus
            </button>
        </div>
    </div>
</div>

<script src="/pergudangan-goody-jwp/assets/js/main.js"></script>
</body>
</html>