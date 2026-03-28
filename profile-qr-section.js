// QR Login Section for Profile - Add to profile.html script section

// Add new tab for QR Login
const qrTabLink = document.querySelector('[data-tab="qr-login"]') || document.createElement('a');
qrTabLink.href = '#';
qrTabLink.className = 'dropdown-item tab-link';
qrTabLink.dataset.tab = 'qr-login';
qrTabLink.innerHTML = '<i class="fas fa-qrcode"></i> QR Login';
document.querySelector('.card-body[style="padding: 0;"]').appendChild(qrTabLink);

// QR Login Tab Content
const qrTabContent = `
<div class="tab-content" id="tab-qr-login" style="display: none;">
    <div class="card">
        <div class="card-header" style="padding: 1.25rem; border-bottom: 1px solid var(--border-light);">
            <h4 style="margin: 0;"><i class="fas fa-qrcode"></i> QR Login Code</h4>
        </div>
        <div class="card-body">
            <div id="qrLoginStatus">
                <div class="flex justify-between items-center" style="margin-bottom: 1rem;">
                    <div>
                        <h5 style="margin: 0;">Quick Login QR Code</h5>
                        <p style="color: var(--text-secondary); margin: 0.25rem 0 0;">Scan with mobile for instant login (expires in 30min)</p>
                    </div>
                    <span class="badge badge-primary" id="qrStatusBadge">Generate New</span>
                </div>
                <button class="btn btn-primary" id="generateQRBtn">
                    <i class="fas fa-qrcode"></i> Generate QR Code
                </button>
            </div>
            <div id="qrLoginGenerated" style="display: none;">
                <div class="two-fa-qr">
                    <img id="qrLoginImage" alt="QR Login Code" style="max-width: 250px; border-radius: var(--radius);">
                </div>
                <div class="flex gap-2 justify-center flex-wrap">
                    <button class="btn btn-primary btn-sm" onclick="copyQRToken()">
                        <i class="fas fa-copy"></i> Copy Token
                    </button>
                    <button class="btn btn-ghost btn-sm" id="regenerateQRBtn">
                        <i class="fas fa-sync-alt"></i> New Code
                    </button>
                </div>
                <div class="qr-token-container" style="margin-top: 1rem;">
                    <strong>Token:</strong> <code id="qrTokenDisplay"></code>
                    <div style="font-size: 0.875rem; color: var(--text-secondary); margin-top: 0.5rem;">
                        Expires: <span id="qrExpiry"></span>
                    </div>
                </div>
                <div class="alert alert-info" style="margin-top: 1rem;">
                    <i class="fas fa-mobile-alt"></i>
                    <strong>Instructions:</strong> Open login page on mobile > QR tab > scan this code
                </div>
            </div>
        </div>
    </div>
</div>
`;

document.querySelector('#tab-security').insertAdjacentHTML('afterend', qrTabContent);

// Event Listeners
document.getElementById('generateQRBtn').onclick = async () => generateQRLogin();
document.getElementById('regenerateQRBtn').onclick = () => generateQRLogin();

// QR Functions
async function generateQRLogin() {
    try {
        const btn = event.target;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';

        const response = await eco.API.post('auth.php?action=generate-qr', {});

        if (response.success) {
            document.getElementById('qrLoginStatus').style.display = 'none';
            document.getElementById('qrLoginGenerated').style.display = 'block';

            document.getElementById('qrLoginImage').src = response.data.qr_code_url;
            document.getElementById('qrTokenDisplay').textContent = response.data.qr_token;
            document.getElementById('qrExpiry').textContent = new Date(response.data.expires).toLocaleString();

            // Expiry timer
            setTimeout(() => {
                eco.Toast.warning('QR code expired. Generate new one.');
                document.getElementById('qrLoginStatus').style.display = 'block';
                document.getElementById('qrLoginGenerated').style.display = 'none';
            }, 29 * 60 * 1000); // 29min
        }
    } catch (e) {
        eco.Toast.error('Failed to generate QR: ' + e.message);
    } finally {
        const btn = document.getElementById('generateQRBtn');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-qrcode"></i> Generate QR Code';
    }
}

function copyQRToken() {
    const token = document.getElementById('qrTokenDisplay').textContent;
    navigator.clipboard.writeText(token).then(() => {
        eco.Toast.success('Token copied!');
    });
}

// Tab switching (add to existing tab logic)
document.querySelector('[data-tab="qr-login"]').onclick = (e) => {
    e.preventDefault();
    document.querySelectorAll('.tab-link').forEach(link => link.classList.remove('active'));
    e.target.classList.add('active');
    document.querySelectorAll('.tab-content').forEach(content => content.style.display = 'none');
    document.getElementById('tab-qr-login').style.display = 'block';
};

