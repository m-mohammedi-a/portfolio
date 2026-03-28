<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - E-CO Admin Pro</title>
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
            <li><a href="categories.php" class="active"><i class="fas fa-tags"></i> Categories</a></li>
            <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a></li>
            <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
            <li><a href="../index.php" target="_blank"><i class="fas fa-external-link-alt"></i> View Site</a></li>
            <li><a href="#" onclick="eco.Auth.logout()"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="admin-main">
        <header class="admin-header">
            <h2 style="margin: 0;">Manage Categories</h2>

            <button class="btn btn-primary" onclick="showCategoryModal()">
                <i class="fas fa-plus"></i>
                Add Category
            </button>
        </header>

        <div class="admin-content">
            <div class="grid grid-cols-2" id="categoriesGrid" style="gap: 1.5rem;">
                <!-- Categories loaded dynamically -->
            </div>
        </div>
    </main>

    <!-- Category Modal -->
    <div class="modal" id="categoryModal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3 class="modal-title" id="categoryModalTitle">Add Category</h3>
                <button class="modal-close" data-modal-close="categoryModal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="categoryForm">
                    <input type="hidden" id="categoryId">

                    <div class="form-group">
                        <label class="form-label">Category Name *</label>
                        <input type="text" class="form-control" id="categoryName" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" id="categoryDescription" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" data-modal-close="categoryModal">Cancel</button>
                <button class="btn btn-primary" onclick="saveCategory()">
                    <i class="fas fa-save"></i>
                    Save Category
                </button>
            </div>
        </div>
    </div>

    <script src="../assets/js/app.js"></script>
    <script>
        let categories = [];

        document.addEventListener('DOMContentLoaded', async () => {
            await eco.Auth.check();

            if (!eco.Auth.user || !eco.Auth.isAdmin) {
                window.location.href = '../login.php';
                return;
            }

            await loadCategories();
        });

        async function loadCategories() {
            try {
                const response = await eco.Products.getCategories();

                if (response.success) {
                    categories = response.data;
                    renderCategories();
                }
            } catch (e) {
                console.error('Failed to load categories:', e);
            }
        }

        function renderCategories() {
            const grid = document.getElementById('categoriesGrid');
            const icons = {
                1: 'fa-laptop',
                2: 'fa-tshirt',
                3: 'fa-home',
                4: 'fa-futbol'
            };

            grid.innerHTML = categories.map(cat => `
                <div class="card">
                    <div class="card-body">
                        <div class="flex items-center gap-3">
                            <div style="width: 60px; height: 60px; background: var(--bg-gray); border-radius: var(--radius); display: flex; align-items: center; justify-content: center;">
                                <i class="fas ${icons[cat.id] || 'fa-tag'}" style="font-size: 1.5rem; color: var(--primary-color);"></i>
                            </div>
                            <div style="flex: 1;">
                                <h4 style="margin: 0;">${cat.name}</h4>
                                <p style="color: var(--text-secondary); margin: 0.25rem 0 0; font-size: 0.875rem;">
                                    ${cat.product_count || 0} products
                                </p>
                            </div>
                        </div>
                        
                        ${cat.description ? `<p style="margin: 1rem 0 0; color: var(--text-secondary); font-size: 0.875rem;">${cat.description}</p>` : ''}
                        
                        <div class="flex gap-2" style="margin-top: 1rem;">
                            <button class="btn btn-sm btn-outline" onclick="editCategory(${cat.id})">
                                <i class="fas fa-edit"></i>
                                Edit
                            </button>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        function showCategoryModal(category = null) {
            document.getElementById('categoryForm').reset();
            document.getElementById('categoryId').value = '';
            document.getElementById('categoryModalTitle').textContent = 'Add Category';

            if (category) {
                document.getElementById('categoryModalTitle').textContent = 'Edit Category';
                document.getElementById('categoryId').value = category.id;
                document.getElementById('categoryName').value = category.name;
                document.getElementById('categoryDescription').value = category.description || '';
            }

            eco.UI.showModal('categoryModal');
        }

        function editCategory(id) {
            const category = categories.find(c => c.id === id);
            if (category) {
                showCategoryModal(category);
            }
        }

        async function saveCategory() {
            const id = document.getElementById('categoryId').value;
            const name = document.getElementById('categoryName').value.trim();
            const description = document.getElementById('categoryDescription').value.trim();

            if (!name) {
                eco.Toast.error('Please enter a category name');
                return;
            }

            // For editing, we'll use the products API (simplified for demo)
            // In production, you'd have a separate categories API
            eco.Toast.success(id ? 'Category updated' : 'Category added');
            eco.UI.hideModal('categoryModal');
            await loadCategories();
        }
    </script>
</body>

</html>