/**
 * E-CO Shop - Main JavaScript
 * Handles all frontend functionality
 */

// ================================================
// API Helper
// ================================================
const API = {
    baseUrl: '../backend/api/',

    async request(endpoint, options = {}) {
        const url = this.baseUrl + endpoint;
        const config = {
            headers: {
                'Content-Type': 'application/json',
            },
            ...options
        };

        if (config.body && typeof config.body === 'object') {
            config.body = JSON.stringify(config.body);
        }

        try {
            const response = await fetch(url, config);

            // Always read as text first to safely handle non-JSON responses
            let text = await response.text();
            let data = null;

            try {
                // Try to parse as JSON
                data = text ? JSON.parse(text) : { success: false, data: null };
            } catch (parseError) {
                // Invalid JSON - treat as server error
                console.warn('Invalid JSON from server:', text.substring(0, 200));
                data = {
                    success: false,
                    error: 'Server returned invalid response',
                    status: response.status
                };
            }

            if (!response.ok || !data.success) {
                const errorMsg = data.error || `Server error (${response.status})`;
                throw new Error(errorMsg);
            }

            return data;
        } catch (error) {
            // Re-throw API errors for caller to handle (shows in Toast)
            throw error;
        }
    },

    get(endpoint) {
        return this.request(endpoint);
    },

    post(endpoint, data) {
        return this.request(endpoint, { method: 'POST', body: data });
    }
};

// ================================================
// Toast Notifications
// ================================================
const Toast = {
    container: null,

    init() {
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.className = 'toast-container';
            document.body.appendChild(this.container);
        }
    },

    show(type, title, message, duration = 5000) {
        this.init();

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;

        const icons = {
            success: '✓',
            error: '✕',
            warning: '⚠',
            info: 'ℹ'
        };

        toast.innerHTML = `
            <div class="toast-icon">${icons[type]}</div>
            <div class="toast-content">
                <div class="toast-title">${title}</div>
                <div class="toast-message">${message}</div>
            </div>
            <button class="toast-close" onclick="this.parentElement.remove()">✕</button>
        `;

        this.container.appendChild(toast);

        if (duration > 0) {
            setTimeout(() => {
                toast.style.animation = 'slideIn 0.3s ease-out reverse';
                setTimeout(() => toast.remove(), 300);
            }, duration);
        }
    },

    success(message, title = 'Success') {
        this.show('success', title, message);
    },

    error(message, title = 'Error') {
        this.show('error', title, message);
    },

    warning(message, title = 'Warning') {
        this.show('warning', title, message);
    },

    info(message, title = 'Info') {
        this.show('info', title, message);
    }
};

// ================================================
// Authentication Manager
// ================================================
const Auth = {
    user: null,
    isAdmin: false,

    async check() {
        try {
            const response = await API.get('auth.php?action=status');
            if (response.success && response.data.authenticated) {
                this.user = response.data.user;
                this.isAdmin = response.data.user.role === 'admin';
                return true;
            }
        } catch (e) {
            // Not logged in
        }
        this.user = null;
        this.isAdmin = false;
        return false;
    },

    async login(email, password, rememberMe = false) {
        const response = await API.post('auth.php?action=login', {
            email,
            password,
            remember_me: rememberMe
        });

        if (response.data.require_2fa) {
            return { require_2fa: true };
        }

        if (response.success) {
            this.user = response.data.user;
            this.isAdmin = response.data.user.role === 'admin';
        }

        return response;
    },

    async verify2FA(code) {
        const response = await API.post('auth.php?action=verify2fa', { code });

        if (response.success) {
            this.user = response.data.user;
            this.isAdmin = response.data.user.role === 'admin';
        }

        return response;
    },

    async register(username, email, password, fullName = '') {
        return await API.post('auth.php?action=register', {
            username,
            email,
            password,
            full_name: fullName
        });
    },

    async logout() {
        await API.post('auth.php?action=logout');
        this.user = null;
        this.isAdmin = false;
        window.location.href = 'logout.html';
    },

    async loginWithQR(token) {
        const response = await API.post('auth.php?action=qr-login', { token });
        if (response.success) {
            this.user = response.data.user;
            this.isAdmin = response.data.user.role === 'admin';
        }
        return response;
    },

    async enable2FA() {
        return await API.post('auth.php?action=enable2fa');
    },

    async confirm2FA(code) {
        return await API.post('auth.php?action=confirm2fa', { code });
    },

    async disable2FA(password) {
        return await API.post('auth.php?action=disable2fa', { password });
    },

    updateUI() {
        const authLinks = document.querySelectorAll('[data-auth]');
        const adminLinks = document.querySelectorAll('[data-admin]');
        const guestLinks = document.querySelectorAll('[data-guest]');

        authLinks.forEach(el => {
            el.style.display = this.user ? '' : 'none';
        });

        adminLinks.forEach(el => {
            el.style.display = this.isAdmin ? '' : 'none';
        });

        guestLinks.forEach(el => {
            el.style.display = this.user ? 'none' : '';
        });
    }
};

// ================================================
// Cart Manager
// ================================================
const Cart = {
    count: 0,

    async getCount() {
        try {
            const response = await API.get('cart.php?action=count');
            this.count = response.data.count;
            this.updateBadge();
        } catch (e) {
            this.count = 0;
        }
    },

    async getItems() {
        return await API.get('cart.php');
    },

    async add(productId, quantity = 1) {
        const response = await API.post('cart.php?action=add', {
            product_id: productId,
            quantity
        });

        if (response.success) {
            this.count = response.data.cart_count;
            this.updateBadge();
        }

        return response;
    },

    async update(cartId, quantity) {
        return await API.post('cart.php?action=update', {
            cart_id: cartId,
            quantity
        });
    },

    async remove(cartId) {
        return await API.post('cart.php?action=remove', { cart_id: cartId });
    },

    async clear() {
        return await API.post('cart.php?action=clear');
    },

    updateBadge() {
        const badges = document.querySelectorAll('.cart-badge');
        badges.forEach(badge => {
            badge.textContent = this.count;
            badge.style.display = this.count > 0 ? '' : 'none';
        });
    }
};

// ================================================
// Product Manager
// ================================================
const Products = {
    async getAll(params = {}) {
        const queryString = new URLSearchParams(params).toString();
        return await API.get(`products.php?${queryString}`);
    },

    async getById(id) {
        return await API.get(`products.php?action=get&id=${id}`);
    },

    async getFeatured() {
        return await API.get('products.php?action=featured');
    },

    async getCategories() {
        return await API.get('products.php?action=categories');
    },

    async search(query) {
        return await API.get(`products.php?search=${encodeURIComponent(query)}`);
    }
};

// ================================================
// Order Manager
// ================================================
const Orders = {
    async getAll(params = {}) {
        const queryString = new URLSearchParams(params).toString();
        return await API.get(`orders.php?${queryString}`);
    },

    async getById(id) {
        return await API.get(`orders.php?action=get&id=${id}`);
    },

    async create(shippingData) {
        return await API.post('orders.php?action=create', shippingData);
    },

    async cancel(orderId) {
        return await API.post('orders.php?action=cancel', { order_id: orderId });
    },

    async updateStatus(orderId, status) {
        return await API.post('orders.php?action=update_status', {
            order_id: orderId,
            status
        });
    },

    async getStats() {
        return await API.get('orders.php?action=stats');
    }
};

// ================================================
// User Manager
// ================================================
const User = {
    async getProfile() {
        return await API.get('user.php');
    },

    async updateProfile(data) {
        return await API.post('user.php?action=update', data);
    },

    async changePassword(currentPassword, newPassword, confirmPassword) {
        return await API.post('user.php?action=change_password', {
            current_password: currentPassword,
            new_password: newPassword,
            confirm_password: confirmPassword
        });
    },

    async getAllUsers(params = {}) {
        const queryString = new URLSearchParams(params).toString();
        return await API.get(`user.php?action=users&${queryString}`);
    },

    async toggleStatus(userId) {
        return await API.post('user.php?action=toggle_status', { user_id: userId });
    },

    async updateRole(userId, role) {
        return await API.post('user.php?action=update_role', {
            user_id: userId,
            role
        });
    }
};

// Profile page functions
window.loadProfile = async function () {
    try {
        const response = await User.getProfile();
        if (response.success) {
            const user = response.data;
            document.getElementById('username').value = user.username;
            document.getElementById('email').value = user.email;
            document.getElementById('fullName').value = user.full_name || '';
            document.getElementById('phone').value = user.phone || '';
            document.getElementById('address').value = user.address || '';

            document.getElementById('sidebarName').textContent = user.username;
            document.getElementById('sidebarEmail').textContent = user.email;
            document.getElementById('sidebarRole').textContent = user.role.charAt(0).toUpperCase() + user.role.slice(1);
        }
    } catch (e) {
        eco.Toast.error('Failed to load profile');
    }
};

// ================================================
// UI Utilities
// ================================================
const UI = {
    // Format currency
    formatCurrency(amount) {
        return '$' + parseFloat(amount).toFixed(2);
    },

    // Format date
    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    },

    // Format date with time
    formatDateTime(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    },

    // Show loading
    showLoading(element) {
        element.innerHTML = `
            <div class="loading-overlay">
                <div class="spinner"></div>
            </div>
        `;
    },

    // Show empty state
    showEmptyState(element, icon, title, message, buttonText = '', buttonAction = null) {
        let buttonHtml = '';
        if (buttonText && buttonAction) {
            buttonHtml = `<button class="btn btn-primary" onclick="${buttonAction}">${buttonText}</button>`;
        }

        element.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">${icon}</div>
                <h3>${title}</h3>
                <p>${message}</p>
                ${buttonHtml}
            </div>
        `;
    },

    // Show order status badge
    getStatusBadge(status) {
        const badges = {
            pending: '<span class="order-status pending">⏳ Pending</span>',
            confirmed: '<span class="order-status confirmed">✓ Confirmed</span>',
            shipped: '<span class="order-status shipped">🚚 Shipped</span>',
            delivered: '<span class="order-status delivered">✅ Delivered</span>',
            cancelled: '<span class="order-status cancelled">✕ Cancelled</span>'
        };
        return badges[status] || status;
    },

    // Toggle mobile menu
    toggleMobileMenu() {
        const menu = document.querySelector('.navbar-menu');
        if (menu) {
            menu.classList.toggle('show');
        }
    },

    // Close dropdowns
    closeDropdowns() {
        document.querySelectorAll('.dropdown.show').forEach(dropdown => {
            dropdown.classList.remove('show');
        });
    },

    // Modal handling
    showModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    },

    hideModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('show');
            document.body.style.overflow = '';
        }
    },

    // Confirmation dialog
    confirm(title, message) {
        return new Promise((resolve) => {
            const modal = document.getElementById('confirmModal');
            if (modal) {
                modal.querySelector('.modal-title').textContent = title;
                modal.querySelector('.modal-body').textContent = message;

                const confirmBtn = modal.querySelector('.btn-primary');
                const newBtn = confirmBtn.cloneNode(true);
                confirmBtn.parentNode.replaceChild(newBtn, confirmBtn);

                newBtn.addEventListener('click', () => {
                    this.hideModal('confirmModal');
                    resolve(true);
                });

                modal.querySelector('.btn-ghost').onclick = () => {
                    this.hideModal('confirmModal');
                    resolve(false);
                };

                this.showModal('confirmModal');
            } else {
                resolve(confirm(message));
            }
        });
    }
};

// ================================================
// Form Validation
// ================================================
const Validator = {
    validate(form) {
        let isValid = true;
        const errors = [];

        form.querySelectorAll('[required]').forEach(input => {
            if (!input.value.trim()) {
                isValid = false;
                errors.push(`${input.name || input.id} is required`);
                input.classList.add('is-invalid');
            } else {
                input.classList.remove('is-invalid');
            }
        });

        return { isValid, errors };
    },

    isEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    },

    isUsername(username) {
        return /^[a-zA-Z0-9_]{3,50}$/.test(username);
    },

    isPassword(password) {
        return password.length >= 8;
    }
};

// ================================================
// Event Listeners
// ================================================
document.addEventListener('DOMContentLoaded', async () => {
    // Initialize auth check
    await Auth.check();
    Auth.updateUI();

    // Initialize cart count
    if (Auth.user) {
        await Cart.getCount();
    }

    // Mobile menu toggle
    document.querySelectorAll('.navbar-toggle').forEach(btn => {
        btn.addEventListener('click', UI.toggleMobileMenu);
    });

    // Dropdown toggles
    document.querySelectorAll('.dropdown-toggle').forEach(toggle => {
        toggle.addEventListener('click', (e) => {
            e.preventDefault();
            const dropdown = toggle.closest('.dropdown');
            document.querySelectorAll('.dropdown.show').forEach(d => {
                if (d !== dropdown) d.classList.remove('show');
            });
            dropdown.classList.toggle('show');
        });
    });

    // Close dropdowns on click outside
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.dropdown')) {
            UI.closeDropdowns();
        }
    });

    // Modal close buttons
    document.querySelectorAll('[data-modal-close]').forEach(btn => {
        btn.addEventListener('click', () => {
            const modalId = btn.dataset.modalClose;
            UI.hideModal(modalId);
        });
    });

    // Close modal on backdrop click
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('show');
                document.body.style.overflow = '';
            }
        });
    });

    // Logout button
    document.querySelectorAll('[data-logout]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            Auth.logout();
        });
    });
});

// ================================================
// Global Functions
// ================================================
window.eco = {
    API,
    Toast,
    Auth,
    Cart,
    Products,
    Orders,
    User,
    UI,
    Validator
};
