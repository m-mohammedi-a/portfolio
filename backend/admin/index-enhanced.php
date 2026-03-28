<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - E-CO Shop Pro</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <!-- Sidebar Overlay (mobile) -->
    <div id="sidebarOverlay"></div>

    <!-- Enhanced Sidebar -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="logo">
            <h3><i class="fas fa-leaf"></i> E-CO Admin</h3>
            <p>Professional Dashboard</p>
        </div>
        <ul class="admin-nav">
            <li><a href="index.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="products.php"><i class="fas fa-box"></i> Products</a></li>
            <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
            <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
            <li><a href="../index.php" target="_blank"><i class="fas fa-external-link-alt"></i> View Site</a></li>
            <li><a href="#" onclick="eco.Auth.logout()"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="admin-main">
        <!-- Enhanced Header -->
        <header class="admin-header">
            <div class="admin-header-left">
                <button class="admin-hamburger" id="hamburgerBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <h1 class="admin-title">Dashboard</h1>
                    <div class="admin-breadcrumbs">Home / Dashboard</div>
                </div>
            </div>

            <div class="admin-header-right">
                <!-- Search -->
                <div class="admin-search">
                    <i class="fas fa-search admin-search-icon"></i>
                    <input type="text" id="adminSearch" placeholder="Quick search orders, users...">
                </div>

                <!-- Notifications -->
                <div class="admin-notif">
                    <i class="fas fa-bell"></i>
                    <span class="admin-notif-badge">3</span>
                </div>

                <!-- Theme Toggle -->
                <button class="theme-toggle" id="themeToggle" title="Toggle Dark Mode">
                    <i class="fas fa-moon"></i>
                </button>

                <!-- User Dropdown -->
                <div class="admin-user-dropdown admin-user-toggle">
                    <div class="admin-user-avatar" id="adminAvatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="admin-dropdown">
                        <div class="admin-dropdown-item">
                            <i class="fas fa-user"></i>
                            <span id="adminNameDrop">Admin</span>
                        </div>
                        <div class="admin-dropdown-item">
                            <i class="fas fa-edit"></i>
                            Profile Settings
                        </div>
                        <hr class="admin-dropdown-divider">
                        <div class="admin-dropdown-item" onclick="eco.Auth.logout()">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="admin-content">
            <!-- Enhanced Stats Grid -->
            <div class="grid grid-cols-4 stat-grid" style="margin-bottom: 2rem; gap: 1.5rem;">
                <div class="card stat-card-enhanced">
                    <div class="flex items-center gap-4">
                        <div class="stat-icon-large blue">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-secondary mb-1">Total Orders</p>
                            <h3 id="statTotalOrders" class="mb-2">1,234</h3>
                            <canvas class="sparkline w-full h-8" data-color="#3b82f6" width="100" height="32"></canvas>
                        </div>
                    </div>
                </div>

                <div class="card stat-card-enhanced">
                    <div class="flex items-center gap-4">
                        <div class="stat-icon-large green">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-secondary mb-1">Total Revenue</p>
                            <h3 id="statRevenue" class="mb-2">$45,678</h3>
                            <canvas class="sparkline w-full h-8" data-color="#10b981" width="100" height="32"></canvas>
                        </div>
                    </div>
                </div>

                <div class="card stat-card-enhanced">
                    <div class="flex items-center gap-4">
                        <div class="stat-icon-large orange">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-secondary mb-1">Pending Orders</p>
                            <h3 id="statPending" class="mb-2">89</h3>
                            <canvas class="sparkline w-full h-8" data-color="#f59e0b" width="100" height="32"></canvas>
                        </div>
                    </div>
                </div>

                <div class="card stat-card-enhanced">
                    <div class="flex items-center gap-4">
                        <div class="stat-icon-large red">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-secondary mb-1">Products</p>
                            <h3 id="statProducts" class="mb-2">456</h3>
                            <canvas class="sparkline w-full h-8" data-color="#ef4444" width="100" height="32"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-3" style="gap: 1.5rem; margin-bottom: 2rem;">
                <!-- Sales Chart -->
                <div class="card">
                    <div class="card-body">
                        <h4 class="mb-4">Sales Overview</h4>
                        <div class="chart-container">
                            <canvas id="salesChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="card">
                    <div class="card-body">
                        <h4 class="mb-4">Recent Activity</h4>
                        <ul class="space-y-2">
                            <li class="flex items-center gap-2 text-sm">
                                <div class="w-2 h-2 bg-green-400 rounded-full"></div>
                                New order #ORD-1234
                                <span class="ml-auto text-xs text-gray-500">2 min ago</span>
                            </li>
                            <li class="flex items-center gap-2 text-sm">
                                <div class="w-2 h-2 bg-blue-400 rounded-full"></div>
                                Product updated
                                <span class="ml-auto text-xs text-gray-500">1 hr ago</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-body">
                        <h4 class="mb-4">Quick Actions</h4>
                        <div class="space-y-2">
                            <button class="btn btn-primary w-full"><i class="fas fa-plus"></i> Add Product</button>
                            <button class="btn btn-secondary w-full"><i class="fas fa-users"></i> View Users</button>
                            <button class="btn btn-outline w-full"><i class="fas fa-chart-bar"></i> Reports</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enhanced Recent Orders Table -->
            <div class="card admin-table-wrapper">
                <div class="admin-table-controls">
                    <div class="admin-table-search">
                        <input type="text" placeholder="Search orders..." class="form-control">
                    </div>
                    <div class="admin-table-actions">
                        <button class="btn btn-sm btn-ghost" onclick="Admin.exportTable('recentOrdersTable', 'recent-orders.csv')">
                            <i class="fas fa-download"></i> Export
                        </button>
                    </div>
                </div>
                <div class="table-container">
                    <table class="table" id="recentOrdersTable">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="selectAll"></th>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="recentOrders">
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 3rem;">
                                    <div class="spinner"></div> Loading...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script src="../assets/js/app.js"></script>
    <script src="assets/js/admin.js"></script>
    <script>
        // Init
        async function initDashboard() {
            await eco.Auth.check();
            if (!eco.Auth.user || !eco.Auth.isAdmin) {
                window.location.href = '../login.html';
                return;
            }

            // Set admin info
            document.getElementById('adminNameDrop').textContent = eco.Auth.user.username;
            document.getElementById('adminAvatar').textContent = eco.Auth.user.username.charAt(0).toUpperCase();

            Admin.setActiveNav('index.php');

            await loadStats();
            await loadRecentOrders();
        }

        async function loadStats() {
            // Mock data - replace with real API
            const stats = {
                totalOrders: 1234,
                revenue: 45678.90,
                pending: 89,
                products: 456
            };

            document.getElementById('statTotalOrders').textContent = stats.totalOrders.toLocaleString();
            document.getElementById('statRevenue').textContent = '$' + stats.revenue.toLocaleString();
            document.getElementById('statPending').textContent = stats.pending;
            document.getElementById('statProducts').textContent = stats.products.toLocaleString();
        }

        async function loadRecentOrders() {
            // Mock data
            const orders = [{
                    order_number: 'ORD-1234',
                    username: 'john_doe',
                    total_amount: 299.99,
                    status: 'delivered',
                    created_at: '2024-01-15'
                },
                {
                    order_number: 'ORD-1233',
                    username: 'jane_smith',
                    total_amount: 149.50,
                    status: 'shipped',
                    created_at: '2024-01-14'
                },
            ];

            const tbody = document.getElementById('recentOrders');
            tbody.innerHTML = orders.map(order => `
                <tr>
                    <td><input type="checkbox" class="row-select"></td>
                    <td><strong>${order.order_number}</strong></td>
                    <td>${order.username}</td>
                    <td>$${order.total_amount.toLocaleString()}</td>
                    <td>${getStatusBadge(order.status)}</td>
                    <td>${new Date(order.created_at).toLocaleDateString()}</td>
                    <td>
                        <a href="#" class="btn btn-sm btn-ghost" title="View">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
            `).join('');
        }

        function getStatusBadge(status) {
            const classes = {
                delivered: 'order-status delivered',
                shipped: 'order-status shipped',
                pending: 'order-status pending'
            };
            return `<span class="${classes[status] || 'order-status pending'}">${status.toUpperCase()}</span>`;
        }

        // Global init
        initDashboard();
    </script>
</body>

</html>