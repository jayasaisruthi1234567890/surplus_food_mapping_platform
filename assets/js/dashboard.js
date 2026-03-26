// dashboard.js - Dashboard specific interactions
document.addEventListener('DOMContentLoaded', () => {
    // Confirm pickup actions
    document.querySelectorAll('.confirm-pickup, .btn-primary.small').forEach(btn => {
        if(btn.innerText.includes('Confirm')) {
            btn.addEventListener('click', () => alert('Pickup confirmed. Thank you for reducing waste!'));
        }
    });
    // Sidebar active state highlight
    const currentPage = window.location.pathname.split('/').pop();
    document.querySelectorAll('.sidebar-nav a, .admin-sidebar nav a').forEach(link => {
        if(link.getAttribute('href') === currentPage) link.classList.add('active');
    });
    // Dynamic table updates (mock)
    console.log('Dashboard ready');
});