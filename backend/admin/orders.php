<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - E-CO Admin Pro</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
    <!-- Sidebar -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="logo">
            <h3><i class="fas fa-leaf"></i> E-CO Admin</h3>
        </div>

        <ul class="admin-nav">
            <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="products.php"><i class="fas fa-box"></i> Products</a></li>
            <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
            <li><a href="orders.php" class="active"><i class="fas fa-shopping-cart"></i> Orders</a></li>
            <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
            <li><a href="../index.php" target="_blank"><i class="fas fa-external-link-alt"></i> View Site</a></li>
            <li><a href="#" onclick="eco.Auth.logout()"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="admin-main">
        <header class="admin-header">
            <div class="flex items-center gap-2">
                <button class="btn btn-ghost" onclick="document.getElementById('adminSidebar').classList.toggle('show')">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 style="margin: 0;">Manage Orders</h2>
            </div>
        </header>

        <div class="admin-content">
            <!-- Filters -->
            <div class="card" style="margin-bottom: 1.5rem;">
                <div class="card-body flex gap-2" style="flex-wrap: wrap;">
                    <select class="form-select" id="statusFilter" style="width: auto; min-width: 150px;">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="shipped">Shipped</option>
                        <option value="delivered">Delivered</option>
                        <option value="cancelled">Cancelled</option>
                    </select>

                    <input type="text" class="form-control" id="searchInput"
                        placeholder="Search order number or customer..." style="max-width: 300px;">
                </div>
            </div>

            <!-- Orders Table -->
            <div class="card">
                <div class="card-body" style="padding: 0;">
                    <div class="table-container" style="box-shadow: none; border-radius: 0;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Items</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="ordersTable">
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 3rem;">
                                        <div class="spinner" style="margin: 0 auto;"></div>
                                        <p style="margin-top: 1rem; color: var(--text-secondary);">Loading orders...</p>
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

    <!-- Order Details Modal -->
    <div class="modal" id="orderModal">
        <div class="modal-content" style="max-width: 700px;">
            <div class="modal-header">
                <h3 class="modal-title">Order Details</h3>
                <button class="modal-close" data-modal-close="orderModal">&times;</button>
            </div>
            <div class="modal-body" id="orderDetailsContent">
                <!-- Loaded dynamically -->
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" data-modal-close="orderModal">Close</button>
                <button class="btn btn-primary" id="updateStatusBtn" onclick="updateOrderStatus()">
                    <i class="fas fa-save"></i>
                    Update Status
                </button>
            </div>
        </div>
    </div>

    <script src="../assets/js/app.js"></script>
    <script src="js/admin.js"></script>

    <script>
        let currentPage = 1;
        let currentStatus = '';
        let currentSearch = '';
        let selectedOrder = null;

        document.addEventListener('DOMContentLoaded', async () => {
            await eco.Auth.check();

            if (!eco.Auth.user || !eco.Auth.isAdmin) {
                window.location.href = '../login.php';
                return;
            }

            // Event listeners
            document.getElementById('statusFilter').addEventListener('change', (e) => {
                currentStatus = e.target.value;
                currentPage = 1;
                loadOrders();
            });

            let searchTimeout;
            document.getElementById('searchInput').addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    currentSearch = e.target.value;
                    currentPage = 1;
                    loadOrders();
                }, 500);
            });

            await loadOrders();
        });

        async function loadOrders() {
            const tbody = document.getElementById('ordersTable');
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align: center; padding: 3rem;">
                        <div class="spinner" style="margin: 0 auto;"></div>
                    </td>
                </tr>
            `;

            try {
                const params = {
                    page: currentPage
                };
                if (currentStatus) params.status = currentStatus;

                const response = await eco.Orders.getAll(params);

                if (response.success && response.data.orders.length > 0) {
                    renderOrders(response.data.orders);
                    renderPagination(response.data.pagination);
                } else {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                                No orders found
                            </td>
                        </tr>
                    `;
                    document.getElementById('pagination').innerHTML = '';
                }
            } catch (e) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 3rem; color: var(--danger-color);">
                            Error loading orders
                        </td>
                    </tr>
                `;
            }
        }

        function renderOrders(orders) {
            const tbody = document.getElementById('ordersTable');
            tbody.innerHTML = orders.map(order => {
                let actions = `
                    <button class="btn btn-sm btn-ghost" onclick="viewOrder(${order.id})" title="View details">
                        <i class="fas fa-eye"></i>
                    </button>
                `;

                if (order.status === 'pending') {
                    actions = `
                        <div class="btn-group" style="gap: 0.25rem;">
                            <button class="btn btn-sm btn-success" onclick="approveOrder(${order.id})" title="Approve">
                                <i class="fas fa-check"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="rejectOrder(${order.id})" title="Reject">
                                <i class="fas fa-times"></i>
                            </button>
                            <button class="btn btn-sm btn-ghost" onclick="viewOrder(${order.id})" title="View">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    `;
                }

                return `
                    <tr>
                        <td><strong>${order.order_number}</strong></td>
                        <td>
                            <div>${order.username}</div>
                            <small style="color: var(--text-muted);">${order.email}</small>
                        </td>
                        <td>${order.items.length}</td>
                        <td><strong>${eco.UI.formatCurrency(order.total_amount)}</strong></td>
                        <td>${eco.UI.getStatusBadge(order.status)}</td>
                        <td>${eco.UI.formatDate(order.created_at)}</td>
                        <td>${actions}</td>
                    </tr>
                `;
            }).join('');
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
                } else if (i === pagination.page - 3 || i === pagination.page + 3) {
                    html += '<span>...</span>';
                }
            }

            if (pagination.page < pagination.pages) {
                html += `<a href="#" onclick="goToPage(${pagination.page + 1}); return false;"><i class="fas fa-chevron-right"></i></a>`;
            }

            container.innerHTML = html;
        }

        function goToPage(page) {
            currentPage = page;
            loadOrders();
        }

        async function viewOrder(orderId) {
            try {
                const response = await eco.Orders.getById(orderId);

                if (response.success) {
                    selectedOrder = response.data;

                    let actionSection = '';
                    if (selectedOrder.status === 'pending') {
                        actionSection = `
                            <div style="border-top: 1px solid var(--border-color); padding-top: 1rem; margin-top: 1rem;">
                                <h5 style="margin-bottom: 1rem; color: var(--primary-color);">Admin Action Required</h5>
                                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                                    <button class="btn btn-success" onclick="approveOrder(${selectedOrder.id})" style="flex: 1;">
                                        <i class="fas fa-check"></i> Approve Order
                                    </button>
                                    <div style="flex: 1; min-width: 200px;">
                                        <button class="btn btn-danger" onclick="showRejectModal(${selectedOrder.id})" style="width: 100%;">
                                            <i class="fas fa-times"></i> Reject Order
                                        </button>
                                    </div>
                                </div>
                            </div>
                        `;
                    } else if (selectedOrder.reject_reason) {
                        actionSection = `
                            <div style="background: var(--danger-bg); padding: 1rem; border-radius: var(--radius); margin-top: 1rem;">
                                <h5 style="color: var(--danger-color); margin-bottom: 0.5rem;">Rejected Reason</h5>
                                <p style="margin: 0; color: var(--text-secondary);">${selectedOrder.reject_reason}</p>
                            </div>
                        `;
                    }

                    document.getElementById('orderDetailsContent').innerHTML = `
                        <div class="flex justify-between items-start" style="margin-bottom: 1.5rem;">
                            <div>
                                <h4>Order #${selectedOrder.order_number}</h4>
                                <p style="color: var(--text-secondary); margin: 0;">
                                    Customer: ${selectedOrder.username} (${selectedOrder.email})
                                </p>
                                <p style="color: var(--text-secondary); margin: 0.25rem 0;">
                                    Placed: ${eco.UI.formatDateTime(selectedOrder.created_at)}
                                </p>
                                ${selectedOrder.approved_at ? `
                                    <p style="color: var(--success-color); margin: 0.25rem 0;">
                                        <i class="fas fa-check-circle"></i> Approved: ${eco.UI.formatDateTime(selectedOrder.approved_at)}
                                    </p>
                                ` : ''}
                            </div>
                            <div style="text-align: right;">
                                <span style="font-size: 0.875rem; color: var(--text-secondary);">${eco.UI.getStatusBadge(selectedOrder.status).replace(/<[^>]*>/g, '')}</span>
                            </div>
                        </div>
                        
                        <div style="background: var(--bg-gray); padding: 1rem; border-radius: var(--radius); margin-bottom: 1rem;">
                            <h5 style="margin-bottom: 0.5rem;">Shipping Information</h5>
                            <p style="margin: 0 0 0.5rem; color: var(--text-secondary);">
                                <strong>Address:</strong> ${selectedOrder.shipping_address}
                            </p>
                            <p style="margin: 0 0 0.5rem; color: var(--text-secondary);">
                                <strong>Phone:</strong> ${selectedOrder.shipping_phone}
                            </p>
                            ${selectedOrder.notes ? `
                                <p style="margin: 0.5rem 0 0; color: var(--text-secondary);">
                                    <strong>Notes:</strong> ${selectedOrder.notes}
                                </p>
                            ` : ''}
                        </div>
                        
                        <h5 style="margin-bottom: 0.5rem;">Order Items</h5>
                        <div style="max-height: 300px; overflow-y: auto;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th>Qty</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${selectedOrder.items.map(item => `
                                        <tr>
                                            <td>${item.name}</td>
                                            <td>${eco.UI.formatCurrency(item.unit_price)}</td>
                                            <td>${item.quantity}</td>
                                            <td><strong>${eco.UI.formatCurrency(item.subtotal)}</strong></td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" style="text-align: right;"><strong>Total:</strong></td>
                                        <td><strong style="color: var(--primary-color);">${eco.UI.formatCurrency(selectedOrder.total_amount)}</strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        
                        ${actionSection}
                    `;

                    eco.UI.showModal('orderModal');
                }
            } catch (e) {
                eco.Toast.error(e.message);
            }
        }

        // Approve order (no modal needed)
        async function approveOrder(orderId) {
            if (!confirm('Approve this order? Stock will be deducted.')) return;

            try {
                const response = await eco.Orders.updateStatus(orderId, 'confirmed');
                if (response.success) {
                    eco.Toast.success('✅ Order approved!');
                    await loadOrders();
                }
            } catch (e) {
                eco.Toast.error(e.message);
            }
        }

        // Show reject modal with reason input
        function showRejectModal(orderId) {
            selectedOrder = {
                id: orderId
            };
            const reason = prompt('Rejection reason (required):');
            if (reason && reason.trim()) {
                rejectOrder(orderId, reason.trim());
            }
        }

        // Reject order with reason
        async function rejectOrder(orderId, reason) {
            try {
                const response = await fetch('../api/orders.php?action=update_status', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        order_id: orderId,
                        status: 'cancelled',
                        reject_reason: reason
                    })
                });
                const data = await response.json();

                if (data.success) {
                    eco.Toast.success('❌ Order rejected with reason');
                    await loadOrders();
                } else {
                    eco.Toast.error(data.error || 'Reject failed');
                }
            } catch (e) {
                eco.Toast.error(e.message);
            }
        }

        function goToPage(page) {
            currentPage = page;
            loadOrders();
        }
    </script>
</body>

</html>