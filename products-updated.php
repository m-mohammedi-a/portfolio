<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - E-CO Admin Pro</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
    <!-- Sidebar Overlay -->
    <div id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="logo">
            <h3><i class="fas fa-leaf"></i> E-CO Admin</h3>
            <p>Professional Dashboard</p>
        </div>
        <ul class="admin-nav">
            <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="products.php" class="active"><i class="fas fa-box"></i> Products</a></li>
            <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
            <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
            <li><a href="../index.php" target="_blank"><i class="fas fa-external-link-alt"></i> View Site</a></li>
            <li><a href="#" onclick="eco.Auth.logout()"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="admin-main">
        <!-- Header -->
        <header class="admin-header">
            <div class="admin-header-left">
                <button class="admin-hamburger" id="hamburgerBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <h1 class="admin-title">Products</h1>
                    <div class="admin-breadcrumbs">Home / Products</div>
                </div>
            </div>

            <div class="admin-header-right">
                <div class="admin-search">
                    <i class="fas fa-search admin-search-icon"></i>
                    <input type="text" id="productsSearch" placeholder="Search products...">
                </div>
                <div class="admin-notif">
                    <i class="fas fa-bell"></i>
                    <span class="admin-notif-badge">2</span>
                </div>
                <button class="theme-toggle" id="themeToggle" title="Toggle Dark Mode">
                    <i class="fas fa-moon"></i>
                </button>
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
                            <i class="fas fa-edit"></i> Profile
                        </div>
                        <hr class="admin-dropdown-divider">
                        <div class="admin-dropdown-item" onclick="eco.Auth.logout()">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="admin-content">
            <!-- Products Table -->
            <div class="card admin-table-wrapper">
                <div class="admin-table-controls">
                    <div class="admin-table-search">
                        <input type="text" id="tableSearch" placeholder="Search products..." class="form-control">
                    </div>
                    <div class="admin-table-actions">
                        <button class="btn btn-sm btn-primary" onclick="showProductModal()">
                            <i class="fas fa-plus"></i> Add Product
                        </button>
                        <button class="btn btn-sm btn-ghost" onclick="Admin.exportTable('productsTable', 'products.csv')">
                            <i class="fas fa-download"></i> Export
                        </button>
                    </div>
                </div>
                <div class="table-container">
                    <table class="table" id="productsTable">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="selectAllProducts"></th>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="productsTbody">
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 3rem;">
                                    <div class="spinner"></div> Loading products...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">
                    <div class="pagination" id="productsPagination"></div>
                </div>
            </div>
        </div>
    </main>

    <!-- Product Modal -->
    <div class="modal fade-in" id="productModal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3 class="modal-title" id="productModalTitle">Add New Product</h3>
                <button class="modal-close" onclick="eco.UI.hideModal('productModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="productForm">
                    <input type="hidden" id="productId">

                    <div class="form-group">
                        <label class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="productName" required>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="form-label">Category</label>
                            <select class="form-select" id="productCategory">
                                <option value="">Select Category</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Price <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="productPrice" step="0.01" min="0" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="form-label">Stock <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="productStock" min="0" required>
                        </div>
                        <div class="form-group">
                            <label class="form-check-label">Featured</label>
                            <label class="form-check">
                                <input type="checkbox" class="form-check-input" id="productFeatured">
                                <span>Mark as featured</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" id="productDescription" rows="4"></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Product Image</label>
                        <div id="imagePreview" class="flex items-center gap-2 mb-2" style="display: none;">
                            <img id="previewImg" class="rounded border-2 border-gray-300" style="max-width: 100px; max-height: 100px;" />
                            <button type="button" onclick="clearImagePreview()" class="text-danger hover:text-red-700 text-sm">
                                Remove
                            </button>
                        </div>
                        <input type="file" class="form-control" id="productImage" accept="image/*">
                        <small class="text-muted">Max 5MB. JPG, PNG, GIF, WebP</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" onclick="eco.UI.hideModal('productModal')">Cancel</button>
                <button class="btn btn-primary" onclick="saveProduct()">
                    <i class="fas fa-save mr-2"></i> Save Product
                </button>
            </div>
        </div>
    </div>

    <script src="../assets/js/app.js"></script>
    <script src="js/admin.js"></script>
    <script>
        Admin.init();

        let currentPage = 1;
        let products = [];
        let categories = [];
        let editingProduct = null;

        // Page-specific init
        async function initProductsPage() {
            await eco.Auth.check();
            if (!eco.Auth.user?.isAdmin) {
                window.location.href = '../login.html';
                return;
            }

            // Set admin info
            document.getElementById('adminNameDrop').textContent = eco.Auth.user.username;
            document.getElementById('adminAvatar').textContent = eco.Auth.user.username.charAt(0).toUpperCase();

            Admin.setActiveNav('products.php');

            await Promise.all([loadCategories(), loadProducts()]);
            setupEventListeners();
        }

        function setupEventListeners() {
            const searchInput = document.getElementById('productsSearch');
            searchInput?.addEventListener('input', debounce(loadProducts, 300));

            document.getElementById('tableSearch')?.addEventListener('input', debounce(loadProducts, 300));
        }

        async function loadCategories() {
            try {
                const response = await eco.Products.getCategories();
                if (response.success) {
                    categories = response.data;
                    renderCategoryOptions();
                }
            } catch (e) {
                console.error('Categories load failed:', e);
            }
        }

        function renderCategoryOptions() {
            const select = document.getElementById('productCategory');
            if (!select) return;

            select.innerHTML = '<option value="">Select Category</option>' +
                categories.map(cat => `<option value="${cat.id}">${cat.name}</option>`).join('');
        }

        async function loadProducts(search = '') {
            const tbody = document.getElementById('productsTbody');
            tbody.innerHTML = `
                <tr><td colspan="8" class="text-center p-12"><div class="spinner mx-auto"></div></td></tr>
            `;

            try {
                const params = {
                    page: currentPage
                };
                if (search) params.search = search;

                const response = await eco.Products.getAll(params);

                if (response.success) {
                    products = response.data.products || [];
                    renderProducts();
                    renderPagination(response.data.pagination);
                } else {
                    tbody.innerHTML = '<tr><td colspan="8" class="text-center p-12 text-gray-500">No products found</td></tr>';
                }
            } catch (error) {
                console.error(error);
                tbody.innerHTML = '<tr><td colspan="8" class="text-center p-12 text-red-500">Error loading products</td></tr>';
            }
        }

        function renderProducts() {
            const tbody = document.getElementById('productsTbody');
            tbody.innerHTML = products.map(product => {
                const imageSrc = product.image ? `../uploads/products/${product.image}` : null;

                return `
                    <tr>
                        <td><input type="checkbox" class="row-select"></td>
                        <td>
                            ${imageSrc ? 
                                `<img src="${imageSrc}" class="w-12 h-12 object-cover rounded border" alt="${product.name}" onerror="this.style.display='none'">` :
                                '<div class="w-12 h-12 bg-gray-200 rounded flex items-center justify-center"><i class="fas fa-box text-gray-400"></i></div>'
                            }
                        </td>
                        <td>
                            <div class="font-semibold">${product.name}</div>
                            ${product.is_featured ? '<span class="badge badge-warning text-xs">Featured</span>' : ''}
                        </td>
                        <td>${product.category_name || '-'}</td>
                        <td class="font-mono font-bold">${eco.UI.formatCurrency(product.price)}</td>
                        <td class="${product.stock_quantity < 10 ? 'text-red-500' : ''} font-mono">
                            ${product.stock_quantity}
                        </td>
                        <td><span class="badge ${product.is_active ? 'badge-success' : 'badge-danger'}">
                            ${product.is_active ? 'Active' : 'Inactive'}
                        </span></td>
                        <td class="flex gap-1">
                            <button class="btn btn-sm btn-ghost" onclick="editProduct(${product.id})" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger btn-ghost" onclick="deleteProduct(${product.id})" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function renderPagination(pagination) {
            const container = document.getElementById('productsPagination');
            if (!pagination || pagination.pages <= 1) {
                container.innerHTML = '';
                return;
            }

            let html = '';
            if (pagination.page > 1) {
                html += `<button class="pagination-btn" onclick="goToPage(${pagination.page-1})"><i class="fas fa-chevron-left"></i></button>`;
            }

            for (let i = Math.max(1, pagination.page - 2); i <= Math.min(pagination.pages, pagination.page + 2); i++) {
                html += `<button class="pagination-btn ${i === pagination.page ? 'active' : ''}" onclick="goToPage(${i})">${i}</button>`;
            }

            if (pagination.page < pagination.pages) {
                html += `<button class="pagination-btn" onclick="goToPage(${pagination.page+1})"><i class="fas fa-chevron-right"></i></button>`;
            }

            container.innerHTML = html;
        }

        function goToPage(page) {
            currentPage = page;
            loadProducts();
        }

        function showProductModal(product = null) {
            editingProduct = product;
            const form = document.getElementById('productForm');
            form.reset();

            const preview = document.getElementById('imagePreview');
            preview.style.display = 'none';

            document.getElementById('productId').value = product?.id || '';
            document.getElementById('productModalTitle').textContent = product ? 'Edit Product' : 'Add New Product';

            if (product) {
                document.getElementById('productName').value = product.name;
                document.getElementById('productCategory').value = product.category_id || '';
                document.getElementById('productPrice').value = product.price;
                document.getElementById('productStock').value = product.stock_quantity;
                document.getElementById('productDescription').value = product.description || '';
                document.getElementById('productFeatured').checked = !!product.is_featured;

                if (product.image) {
                    document.getElementById('previewImg').src = `../uploads/products/${product.image}`;
                    preview.style.display = 'flex';
                }
            }

            eco.UI.showModal('productModal');
        }

        function clearImagePreview() {
            document.getElementById('productImage').value = '';
            document.getElementById('imagePreview').style.display = 'none';
        }

        document.getElementById('productImage').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            if (file.size > 5 * 1024 * 1024) {
                eco.Toast.error('Image too large (max 5MB)');
                this.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                document.getElementById('previewImg').src = e.target.result;
                document.getElementById('imagePreview').style.display = 'flex';
            };
            reader.readAsDataURL(file);
        });

        async function saveProduct() {
            const formData = new FormData(document.getElementById('productForm'));
            const id = formData.get('productId');

            if (!formData.get('productName') || !formData.get('productPrice')) {
                eco.Toast.error('Please fill required fields');
                return;
            }

            try {
                const response = await fetch(`../api/products.php?action=${id ? 'update' : 'add'}`, {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    eco.Toast.success(id ? 'Product updated' : 'Product added');
                    eco.UI.hideModal('productModal');
                    document.getElementById('productImage').value = '';
                    clearImagePreview();
                    await loadProducts();
                } else {
                    eco.Toast.error(result.error || 'Save failed');
                }
            } catch (error) {
                eco.Toast.error('Save failed: ' + error.message);
            }
        }

        async function deleteProduct(id) {
            if (!confirm('Delete this product? This cannot be undone.')) return;

            try {
                const response = await fetch('../api/products.php?action=delete', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id
                    })
                });

                const result = await response.json();

                if (result.success) {
                    eco.Toast.success('Product deleted');
                    await loadProducts();
                }
            } catch (error) {
                eco.Toast.error('Delete failed');
            }
        }

        function editProduct(id) {
            const product = products.find(p => p.id === id);
            if (product) showProductModal(product);
        }

        function debounce(fn, delay) {
            let timeout;
            return (...args) => {
                clearTimeout(timeout);
                timeout = setTimeout(() => fn(...args), delay);
            };
        }

        // Initialize when DOM ready
        document.addEventListener('DOMContentLoaded', initProductsPage);
    </script>
</body>

</html>