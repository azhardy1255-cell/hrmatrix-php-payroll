// ================================================================
//  HRMatrix — Global JavaScript
// ================================================================

// Clock
function updateClock() {
    const el = document.getElementById('clock');
    if (el) el.textContent = new Date().toLocaleTimeString('en-IN',
        {hour:'2-digit',minute:'2-digit',second:'2-digit'});
}
updateClock(); setInterval(updateClock, 1000);

// Sidebar toggle (mobile)
function toggleSidebar() {
    document.getElementById('sidebar')?.classList.toggle('open');
}

// Chart defaults
if (typeof Chart !== 'undefined') {
    Chart.defaults.color        = '#8B949E';
    Chart.defaults.borderColor  = '#30363D';
    Chart.defaults.font.family  = "'Instrument Sans', sans-serif";
    Chart.defaults.font.size    = 12;
}

// Auto-dismiss flash messages
document.addEventListener('DOMContentLoaded', () => {
    const flash = document.querySelector('.flash');
    if (flash) setTimeout(() => flash.style.display='none', 5000);
});

// Confirm delete
function confirmDelete(msg) {
    return confirm(msg || 'Are you sure you want to delete this?');
}

// Format currency
function formatCurrency(amount) {
    return '₹' + parseFloat(amount).toLocaleString('en-IN', {minimumFractionDigits:2});
}

// Print page
function printPage() { window.print(); }
