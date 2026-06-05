// =============================================
// MODAL HELPERS (generic)
// =============================================

function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('hidden');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('hidden');
}

// Close modal on backdrop click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-backdrop')) {
        e.target.classList.add('hidden');
    }
});

// =============================================
// CUSTOM DELETE CONFIRMATION
// Menggantikan confirm() bawaan browser.
// Panggil: confirmDelete('form-id')
// =============================================

let _pendingDeleteFormId = null;

function confirmDelete(formId) {
    _pendingDeleteFormId = formId;
    document.getElementById('modalDeleteConfirm').classList.remove('hidden');
}

function executeDelete() {
    if (_pendingDeleteFormId) {
        document.getElementById(_pendingDeleteFormId).submit();
    }
    cancelDelete();
}

function cancelDelete() {
    document.getElementById('modalDeleteConfirm').classList.add('hidden');
    _pendingDeleteFormId = null;
}

// Tutup modal delete jika klik area gelap
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('modalDeleteConfirm');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) cancelDelete();
        });
    }
});

// =============================================
// AUTO HIDE ALERT
// =============================================

document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.auto-hide-alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function() { alert.remove(); }, 500);
        }, 3000);
    });
});