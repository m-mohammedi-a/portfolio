/**
 * E-CO Admin - Shared JavaScript
 * Professional admin panel enhancements
 */

document.addEventListener('DOMContentLoaded', function () {
    initAdmin();
});

function initAdmin() {
    // Load theme
    loadTheme();

    // Event listeners
    initSidebar();
    initHeader();
    initTables();
    initThemeToggle();

    // Charts (if Chart.js loaded)
    if (typeof Chart !== 'undefined') {
        initCharts();
    }

    // Modals
    initModals();
}

function loadTheme() {
    const savedTheme = localStorage.getItem('admin-theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);
}

function saveTheme(theme) {
    localStorage.setItem('admin-theme', theme);
    document.documentElement.setAttribute('data-theme', theme);
}

function initThemeToggle() {
    const toggle = document.getElementById('themeToggle');
    if (toggle) {
        toggle.addEventListener('click', function () {
            const current = document.documentElement.getAttribute('data-theme');
            const next = current === 'dark' ? 'light' : 'dark';
            saveTheme(next);
        });
    }
}

function initSidebar() {
    const sidebar = document.getElementById('adminSidebar');
    const hamburger = document.querySelector('.admin-hamburger');

    if (hamburger) {
        hamburger.addEventListener('click', function () {
            sidebar.classList.toggle('mobile-open');
            document.body.classList.toggle('sidebar-open');
        });
    }

    // Close sidebar on nav click (mobile)
    document.querySelectorAll('.admin-nav a').forEach(link => {
        link.addEventListener('click', function () {
            if (window.innerWidth <= 1024) {
                sidebar.classList.remove('mobile-open');
                document.body.classList.remove('sidebar-open');
            }
        });
    });

    // Overlay close
    document.getElementById('sidebarOverlay')?.addEventListener('click', function () {
        sidebar.classList.remove('mobile-open');
        document.body.classList.remove('sidebar-open');
    });
}

function initHeader() {
    // User dropdown
    const userToggle = document.querySelector('.admin-user-toggle');
    const userDropdown = document.querySelector('.admin-dropdown');

    if (userToggle) {
        userToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            userDropdown.classList.toggle('show');
        });
    }

    // Close on outside click
    document.addEventListener('click', function () {
        userDropdown?.classList.remove('show');
    });

    // Search functionality
    const searchInput = document.getElementById('adminSearch');
    if (searchInput) {
        searchInput.addEventListener('input', debounce(function (e) {
            const query = e.target.value;
            window.currentTable?.search(query).draw();
        }, 300));
    }
}

function initTables() {
    // Enhance existing tables with search/export
    document.querySelectorAll('.admin-table-wrapper').forEach(wrapper => {
        const table = wrapper.querySelector('.table');
        if (table) {
            initTableEnhancements(table);
        }
    });
}

function initTableEnhancements(table) {
    // Add search if not exists
    let searchInput = table.parentElement.parentElement.querySelector('.admin-table-search input');
    if (!searchInput) {
        // Add search row
        const thead = table.querySelector('thead');
        const searchRow = thead.insertRow(1);
        for (let i = 0; i < table.querySelector('thead tr').children.length; i++) {
            const th = document.createElement('th');
            if (i === 0) {
                th.innerHTML = `
                    <input type="text" class="form-control form-control-sm" placeholder="Search..." 
                           style="width: 200px;" oninput="filterTable(this)">
                `;
            }
            searchRow.appendChild(th);
        }
    }
}

function filterTable(input) {
    const table = input.closest('table');
    const rows = table.querySelectorAll('tbody tr');

    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        const query = input.value.toLowerCase();
        row.style.display = text.includes(query) ? '' : 'none';
    });
}

// Debounce utility
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function initCharts() {
    // Sales chart (dashboard)
    const salesCtx = document.getElementById('salesChart')?.getContext('2d');
    if (salesCtx) {
        new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Sales',
                    data: [12000, 19000, 15000, 25000, 22000, 30000],
                    borderColor: 'rgb(37, 99, 235)',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } }
                }
            }
        });
    }

    // Stats sparklines
    document.querySelectorAll('.sparkline').forEach(canvas => {
        new Chart(canvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: ['1', '2', '3', '4', '5', '6'],
                datasets: [{
                    data: [10, 20, 15, 35, 30, 45],
                    borderColor: canvas.dataset.color || 'rgb(37, 99, 235)',
                    backgroundColor: 'transparent',
                    pointRadius: 0,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { display: false }, y: { display: false } },
                elements: { point: { radius: 0 } }
            }
        });
    });
}

function initModals() {
    // Enhanced modal handling
    document.querySelectorAll('[data-modal-toggle]').forEach(btn => {
        btn.addEventListener('click', function () {
            const modalId = this.dataset.modalToggle;
            eco.UI.showModal(modalId);
        });
    });

    // ESC key close
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal.show').forEach(modal => {
                modal.classList.remove('show');
                document.body.style.overflow = '';
            });
        }
    });
}

// Export table to CSV
function exportTable(tableId, filename = 'data.csv') {
    const table = document.getElementById(tableId);
    let csv = [];

    // Headers
    const rows = table.querySelectorAll('tr');
    for (let i = 0; i < rows.length; i++) {
        let row = [];
        const cols = rows[i].querySelectorAll('td, th');
        for (let j = 0; j < cols.length; j++) {
            row.push(cols[j].innerText);
        }
        csv.push(row.join(','));
    }

    // Download
    const csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });
    const downloadLink = document.createElement('a');
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

// Bulk actions
function bulkAction(action, selectedRows) {
    if (selectedRows.length === 0) {
        eco.Toast.warning('No rows selected');
        return;
    }

    if (confirm(`Apply "${action}" to ${selectedRows.length} items?`)) {
        eco.Toast.success(`${action} applied to ${selectedRows.length} items`);
    }
}

// Sidebar overlay (auto-generated in HTML)
function createSidebarOverlay() {
    let overlay = document.getElementById('sidebarOverlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'sidebarOverlay';
        overlay.className = 'fixed inset-0 bg-black bg-opacity-50 z-900 md:hidden';
        overlay.style.display = 'none';
        document.body.appendChild(overlay);
    }
    return overlay;
}

// Set active nav
function setActiveNav(page) {
    document.querySelectorAll('.admin-nav a').forEach(a => a.classList.remove('active'));
    const activeLink = document.querySelector(`.admin-nav a[href="${page}"]`) ||
        document.querySelector('.admin-nav a.active');
    if (activeLink) activeLink.classList.add('active');
}

// Expose globals
window.Admin = {
    init: initAdmin,
    exportTable,
    bulkAction,
    setActiveNav,
    filterTable
};
