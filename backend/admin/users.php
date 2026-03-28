<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - E-CO Admin Pro</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
    <!-- Sidebar -->
    <aside class="admin-sidebar">
        <div class="logo">
            <h3><i class="fas fa-leaf"></i> E-CO Admin</h3>
        </div>
        <ul class="admin-nav">
            <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="products.php"><i class="fas fa-box"></i> Products</a></li>
            <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
            <li><a href="users.php" class="active"><i class="fas fa-users"></i> Users</a></li>
            <li><a href="../index.php" target="_blank"><i class="fas fa-external-link-alt"></i> View Site</a></li>
            <li><a href="#" onclick="eco.Auth.logout()"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="admin-main">
        <header class="admin-header">
            <h2 style="margin: 0;">Manage Users</h2>
        </header>

        <div class="admin-content">
            <div class="card">
                <div class="card-body" style="padding: 0;">
                    <div class="table-container" style="box-shadow: none; border-radius: 0;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Full Name</th>
                                    <th>Role</th>
                                    <th>2FA</th>
                                    <th>Orders</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="usersTable">
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 3rem;">
                                        <div class="spinner" style="margin: 0 auto;"></div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer" style="padding: 1rem;">
                    <div class="pagination" id="pagination"></div>
                </div>
            </div>
        </div>
    </main>

    <script src="../assets/js/app.js"></script>
    <script src="js/admin.js"></script>

    <script>
        let currentPage = 1;

        document.addEventListener('DOMContentLoaded', async () => {
            await eco.Auth.check();

            if (!eco.Auth.user || !eco.Auth.isAdmin) {
                window.location.href = '../login.php';
                return;
            }

            await loadUsers();
        });

        async function loadUsers() {
            const tbody = document.getElementById('usersTable');
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" style="text-align: center; padding: 3rem;">
                        <div class="spinner" style="margin: 0 auto;"></div>
                    </td>
                </tr>
            `;

            try {
                const response = await eco.User.getAllUsers({
                    page: currentPage
                });

                if (response.success && response.data.users.length > 0) {
                    renderUsers(response.data.users);
                    renderPagination(response.data.pagination);
                } else {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                                No users found
                            </td>
                        </tr>
                    `;
                }
            } catch (e) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 3rem; color: var(--danger-color);">
                            Error loading users
                        </td>
                    </tr>
                `;
            }
        }

        function renderUsers(users) {
            const tbody = document.getElementById('usersTable');
            const currentUserId = eco.Auth.user.id;

            tbody.innerHTML = users.map(user => `
                <tr>
                    <td><strong>${user.username}</strong></td>
                    <td>${user.email}</td>
                    <td>${user.full_name || '-'}</td>
                    <td>
                        <select class="form-select" style="width: auto; padding: 0.25rem 0.5rem; font-size: 0.875rem;"
                                onchange="changeRole(${user.id}, this.value)"
                                ${user.id === currentUserId ? 'disabled' : ''}>
                            <option value="customer" ${user.role === 'customer' ? 'selected' : ''}>Customer</option>
                            <option value="admin" ${user.role === 'admin' ? 'selected' : ''}>Admin</option>
                        </select>
                    </td>
                    <td>
                        ${user.two_factor_enabled ? 
                            '<span class="badge badge-success"><i class="fas fa-check"></i> ON</span>' : 
                            '<span class="badge badge-warning"><i class="fas fa-times"></i> OFF</span>'}
                    </td>
                    <td>${user.order_count || 0}</td>
                    <td>
                        <span class="badge ${user.is_active ? 'badge-success' : 'badge-danger'}">
                            ${user.is_active ? 'Active' : 'Inactive'}
                        </span>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-ghost" onclick="toggleStatus(${user.id})"
                                ${user.id === currentUserId ? 'disabled' : ''}>
                            <i class="fas fa-toggle-${user.is_active ? 'on' : 'off'}"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
        }

        function renderPagination(pagination) {
            const container = document.getElementById('pagination');
            if (pagination.pages <= 1) {
                container.innerHTML = '';
                return;
            }

            let html = '';

            if (pagination.page > 1) {
                html += `<a href="#" onclick="goToPage(${pagination.page - 1}); return false;"><i class="fas fa-chevron-left"></i></a>`;
            }

            for (let i = 1; i <= pagination.pages; i++) {
                if (i === 1 || i === pagination.pages || (i >= pagination.page - 2 && i <= pagination.page + 2)) {
                    html += `<a href="#" onclick="goToPage(${i}); return false;" class="${i === pagination.page ? 'active' : ''}">${i}</a>`;
                }
            }

            if (pagination.page < pagination.pages) {
                html += `<a href="#" onclick="goToPage(${pagination.page + 1}); return false;"><i class="fas fa-chevron-right"></i></a>`;
            }

            container.innerHTML = html;
        }

        function goToPage(page) {
            currentPage = page;
            loadUsers();
        }

        async function changeRole(userId, role) {
            try {
                const response = await eco.User.updateRole(userId, role);
                if (response.success) {
                    eco.Toast.success('User role updated');
                }
            } catch (e) {
                eco.Toast.error(e.message);
                loadUsers();
            }
        }

        async function toggleStatus(userId) {
            try {
                const response = await eco.User.toggleStatus(userId);
                if (response.success) {
                    eco.Toast.success('User status updated');
                    await loadUsers();
                }
            } catch (e) {
                eco.Toast.error(e.message);
            }
        }
    </script>
</body>

</html>