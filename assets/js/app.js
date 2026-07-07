// ============================================================
//  StationPro — app.js
// ============================================================

// ── SIDEBAR TOGGLE ──────────────────────────────────────────
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const wrapper = document.querySelector('.main-wrapper');
    sidebar.classList.toggle('collapsed');
    wrapper.classList.toggle('expanded');
    localStorage.setItem('sidebar_collapsed', sidebar.classList.contains('collapsed'));
}

// Restore sidebar state
(function () {
    if (localStorage.getItem('sidebar_collapsed') === 'true') {
        const s = document.getElementById('sidebar');
        const w = document.querySelector('.main-wrapper');
        if (s) s.classList.add('collapsed');
        if (w) w.classList.add('expanded');
    }
})();

// ── MODALS ──────────────────────────────────────────────────
function openModal(id) {
    const el = document.getElementById(id);
    if (el) { el.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) { el.style.display = 'none'; document.body.style.overflow = ''; }
}

// Click overlay to close
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.style.display = 'none';
        document.body.style.overflow = '';
    }
});

// Escape key
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay').forEach(el => {
            el.style.display = 'none';
        });
        document.body.style.overflow = '';
    }
});

// ── AUTO-DISMISS ALERTS ──────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(a => {
        setTimeout(() => { a.style.opacity = '0'; a.style.transition = 'opacity .5s'; }, 4000);
        setTimeout(() => a.remove(), 4500);
    });
});
