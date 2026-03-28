وو , fhكثر pjvhtdh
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
        <header class="admin-header">
            <div class="flex items-center gap-2">
                <button class="btn btn-ghost" onclick="document.getElementById('adminSidebar').classList.toggle('show')">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 style="margin: 0;">Manage Products</h2>
            </div>

            <button class="btn btn-primary" onclick="showProductModal()">
                <i class="fas fa-plus"></i>
                Add Product
            </button>
        </header>

        <div class="admin-content">
            <!-- Products Table -->
            <div class="card">
                <div class="card-body" style="padding: 0;">
                    <div class="table-container" style="box-shadow: none; border-radius: 0;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="productsTable">
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 3rem;">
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

    <!-- Product Modal -->
    <div class="modal" id="productModal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3 class="modal-title" id="productModalTitle">Add Product</h3>
                <button class="modal-close" data-modal-close="productModal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="productForm">
                    <input type="hidden" id="productId">

                    <div class="form-group">
                        <label class="form-label">Product Name *</label>
                        <input type="text" class="form-control" id="productName" required>
                    </div>

                    <div class="grid grid-cols-2" style="gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label">Category</label>
                            <select class="form-select" id="productCategory">
                                <option value="">Select Category</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Price *</label>
                            <input type="number" class="form-control" id="productPrice" step="0.01" min="0" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2" style="gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label">Stock Quantity *</label>
                            <input type="number" class="form-control" id="productStock" min="0" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Featured</label>
                            <label class="form-check">
                                <input type="checkbox" id="productFeatured">
                                <span class="form-check-label">Mark as featured</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" id="productDescription" rows="4"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Product Image</label>
                        <div id="imagePreview" style="display: none; margin-bottom: 1rem;">
                            <img id="previewImg" src="" style="max-width: 100px; max-height: 100px; border-radius: 8px; border: 2px solid var(--border-color);" />
                            <button type="button" onclick="clearImagePreview()" style="margin-left: 1rem; font-size: 0.8rem; color: var(--danger-color); background: none; border: none; cursor: pointer;">Remove</button>
                        </div>
                        <input type="file" class="form-control" id="productImage" accept="image/*">
                        <small class="text-muted">Max 5MB. JPG, PNG, GIF, WebP</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" data-modal-close="productModal">Cancel</button>
                <button class="btn btn-primary" onclick="saveProduct()">
                    <i class="fas fa-save"></i>
                    Save Product
                </button>
            </div>
        </div>
    </div>

    <script src="../assets/js/app.js"></script>
    <script src="js/admin.js"></script>

    <script>
        let currentPage = 1;
        let products = [];
        let categories = [];

        document.addEventListener('DOMContentLoaded', async () => {
            await eco.Auth.check();

            if (!eco.Auth.user || !eco.Auth.isAdmin) {
                window.location.href = '../login.php';
                return;
            }

            await loadCategories();
            await loadProducts();
        });

        async function loadCategories() {
            try {
                const response = await eco.Products.getCategories();
                if (response.success) {
                    categories = response.data;
                    renderCategoryOptions();
                }
            } catch (e) {
                console.error('Failed to load categories:', e);
            }
        }

        function renderCategoryOptions() {
            const select = document.getElementById('productCategory');
            select.innerHTML = '<option value="">Select Category</option>';
            categories.forEach(cat => {
                select.innerHTML += `<option value="${cat.id}">${cat.name}</option>`;
            });
        }

        async function loadProducts() {
            const tbody = document.getElementById('productsTable');
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align: center; padding: 3rem;">
                        <div class="spinner" style="margin: 0 auto;"></div>
                    </td>
                </tr>
            `;

            try {
                const response = await eco.Products.getAll({
                    page: currentPage
                });

                if (response.success && response.data.products.length > 0) {
                    products = response.data.products;
                    renderProducts(products);
                    renderPagination(response.data.pagination);
                } else {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                                No products found
                            </td>
                        </tr>
                    `;
                    document.getElementById('pagination').innerHTML = '';
                }
            } catch (e) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 3rem; color: var(--danger-color);">
                            Error loading products
                        </td>
                    </tr>
                `;
            }
        }

        function renderProducts(productList) {
            const tbody = document.getElementById('productsTable');
            tbody.innerHTML = productList.map(product => {
                const imageSrc = product.image ? `../uploads/${product.image}` : null;
                const imageHtml = imageSrc ?
                    `<img src="${imageSrc}" style="width: 50px; height: 50px; object-fit: cover; border-radius: var(--radius); border: 1px solid var(--border-color);" alt="${product.name}" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"/>` :
                    `<div style="width: 50px; height: 50px; background: var(--bg-gray); border-radius: var(--radius); display: none; align-items: center; justify-content: center;">
                        <i class="fas fa-box" style="color: var(--text-muted);"></i>
                    </div>`;
                return `
                <tr>
                    <td>
                        ${imageHtml}
                    </td>
                    <td>
                        <strong>${product.name}</strong>
                        ${product.is_featured ? '<br><span class="badge badge-warning" style="font-size: 0.65rem;">Featured</span>' : ''}
                    </td>
                    <td>${product.category_name || '-'}</td>
                    <td><strong>${eco.UI.formatCurrency(product.price)}</strong></td>
                    <td>
                        <span class="${product.stock_quantity < 10 ? 'text-danger' : ''}" 
                              style="color: ${product.stock_quantity < 10 ? 'var(--danger-color)' : 'inherit'};">
                            ${product.stock_quantity}
                        </span>
                    </td>
                    <td>
                        <span class="badge ${product.is_active ? 'badge-success' : 'badge-danger'}">
                            ${product.is_active ? 'Active' : 'Inactive'}
                        </span>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-ghost" onclick="editProduct(${product.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-ghost" onclick="deleteProduct(${product.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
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
                }
            }

            if (pagination.page < pagination.pages) {
                html += `<a href="#" onclick="goToPage(${pagination.page + 1}); return false;"><i class="fas fa-chevron-right"></i></a>`;
            }

            container.innerHTML = html;
        }

        function goToPage(page) {
            currentPage = page;
            loadProducts();
        }

        function showProductModal(product = null) {
            document.getElementById('productForm').reset();
            const preview = document.getElementById('imagePreview');
            preview.style.display = 'none';
            preview.querySelector('#previewImg').src = '';
            document.getElementById('productId').value = '';
            document.getElementById('productModalTitle').textContent = 'Add Product';

            if (product && product.image) {
                document.getElementById('productModalTitle').textContent = 'Edit Product';
                document.getElementById('productId').value = product.id;
                document.getElementById('productName').value = product.name;
                document.getElementById('productCategory').value = product.category_id || '';
                document.getElementById('productPrice').value = product.price;
                document.getElementById('productStock').value = product.stock_quantity;
                document.getElementById('productDescription').value = product.description || '';
                document.getElementById('productFeatured').checked = product.is_featured == 1;

                // Show current image
                const preview = document.getElementById('imagePreview');
                const previewImg = preview.querySelector('#previewImg');
                previewImg.src = '../uploads/' + product.image;
                preview.style.display = 'block';
            }

            eco.UI.showModal('productModal');
        }

        function clearImagePreview() {
            document.getElementById('productImage').value = '';
            document.getElementById('imagePreview').style.display = 'none';
        }

        document.getElementById('productImage').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const preview = document.getElementById('imagePreview');
                const previewImg = preview.querySelector('#previewImg');

                if (file.size > 5 * 1024 * 1024) {
                    eco.Toast.error('Image too large. Max 5MB');
                    e.target.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });

        function editProduct(id) {
            const product = products.find(p => p.id === id);
            if (product) {
                showProductModal(product);
            }
        }

        async function saveProduct() {
            const id = document.getElementById('productId').value;
            const name = document.getElementById('productName').value.trim();
            const categoryId = document.getElementById('productCategory').value;
            const price = parseFloat(document.getElementById('productPrice').value);
            const stock = parseInt(document.getElementById('productStock').value);
            const description = document.getElementById('productDescription').value.trim();
            const featured = document.getElementById('productFeatured').checked;

            if (!name || !price || isNaN(stock)) {
                eco.Toast.error('Please fill in all required fields');
                return;
            }

            const productFile = document.getElementById('productImage').files[0];


            // Handle image upload if new file selected
            if (productFile) {
                const formData = new FormData();
                formData.append('image', productFile);

                try {
                    const uploadResponse = await fetch('../api/upload_image.php', {
                        method: 'POST',
                        body: formData
                    });
                    const uploadResult = await uploadResponse.json();

                    if (!uploadResult.success) {
                        eco.Toast.error('Image upload failed: ' + uploadResult.error);
                        return;
                    }
                    imagePath = uploadResult.data.filename;
                } catch (uploadError) {
                    eco.Toast.error('Image upload failed');
                    return;
                }
            } else if (id) {
                // Keep existing image for updates if no new file
                const product = products.find(p => p.id == id);
                imagePath = product ? product.image : '';
            }

            const data = {
                name,
                category_id: categoryId || null,
                price,
                stock_quantity: stock,
                description,
                is_featured: featured,
                image: imagePath
            };

            try {
                const endpoint = id ? `products.php?action=update` : `products.php?action=add`;
                const response = await fetch(`../api/${endpoint}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(id ? {
                        ...data,
                        id: parseInt(id)
                    } : data)
                });

                const result = await response.json();

                if (result.success) {
                    eco.Toast.success(id ? 'Product updated' : 'Product added');
                    eco.UI.hideModal('productModal');
                    document.getElementById('productImage').value = '';
                    clearImagePreview();
                    await loadProducts();
                }
            } catch (e) {
                eco.Toast.error(e.message);
            }
        }
        async function deleteProduct(id) {
            if (!confirm('Are you sure you want to delete this product?')) return;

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
            } catch (e) {
                eco.Toast.error(e.message);
            }
        }
    </script>
</body>

</html>