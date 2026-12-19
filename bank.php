<?php
require_once 'session_check.php';
requireLogin(['bank']);
$user = getCurrentUser();
$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Bank Dashboard — BloodSync</title>
    <link rel="stylesheet" href="style.css?v=20261101-ruby-glass-v2">
    <link rel="stylesheet" href="ruby-glass.css?v=15">
    <script src="mobile-nav.js?v=3"></script>
    <style>
        body:has(.bank-dashboard) { background: var(--bg); }
        .bank-dashboard { max-width: 1320px; padding-top: 40px; padding-bottom: 56px; }
        .bank-dashboard .page-header {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 24px;
            padding: 26px 30px;
            border: 1px solid var(--border);
            border-radius: 18px;
            background: linear-gradient(120deg, #fffefa 0%, #f7f3eb 56%, #f7ecee 100%);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }
        .bank-dashboard .page-header::after {
            content: '✚';
            position: absolute;
            right: 34px;
            bottom: -28px;
            color: rgba(156, 52, 68, 0.08);
            font-size: 9rem;
            line-height: 1;
        }
        .bank-dashboard .page-header h1,
        .bank-dashboard .page-header p,
        .bank-dashboard .page-header .dashboard-eyebrow { position: relative; z-index: 1; }
        .bank-dashboard .page-header h1 { margin-bottom: 8px; font-size: 2rem; }
        .bank-dashboard .page-header p { margin: 0; font-size: 0.98rem; }
        .bank-dashboard .dashboard-eyebrow {
            display: block;
            margin-bottom: 8px;
            color: var(--accent);
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.12em;
        }
        .bank-dashboard .dashboard-status {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
            padding: 9px 13px;
            border: 1px solid var(--info-border);
            border-radius: 999px;
            background: var(--info-bg);
            color: var(--info);
            font-size: 0.78rem;
            font-weight: 700;
        }
        .bank-dashboard .dashboard-status span { width: 7px; height: 7px; border-radius: 50%; background: var(--info); box-shadow: 0 0 0 4px rgba(83, 111, 120, 0.12); }
        .bank-dashboard .stats-row { grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px; }
        .bank-dashboard .stats-feedback { margin: -12px 0 20px; color: var(--danger); font-size: 0.85rem; font-weight: 600; }
        .bank-dashboard .stat-card {
            min-height: 92px;
            border-radius: 14px;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.05);
        }
        .bank-dashboard .grid-2 { gap: 24px; }
        .bank-dashboard .grid-2 > .card { min-width: 0; border-radius: 18px; box-shadow: 0 10px 24px rgba(15, 23, 42, 0.055); transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .bank-dashboard .grid-2 > .card:hover { transform: translateY(-2px); box-shadow: 0 18px 34px rgba(15, 23, 42, 0.1); }
        .bank-dashboard .grid-2 > .card:nth-child(1) { border-top: 3px solid var(--accent); }
        .bank-dashboard .grid-2 > .card:nth-child(2) { border-top: 3px solid var(--primary); }
        .bank-dashboard .grid-2 > .card:nth-child(3) { border-top: 3px solid var(--success); }
        .bank-dashboard .grid-2 > .card:nth-child(4),
        .bank-dashboard .grid-2 > .card:nth-child(5) { border-top: 3px solid var(--accent); }
        .bank-dashboard .card-header { padding: 18px 22px; background: linear-gradient(120deg, #fffefa 0%, #fbf8f3 100%); }
        .bank-dashboard .card-header h2 { font-size: 1rem; }
        .bank-dashboard .card-body { padding: 22px; }
        .bank-dashboard .list-container > p { min-height: 74px; display: grid; place-items: center; margin: 0; padding: 18px 12px !important; border: 1px dashed #ded8ce; border-radius: 12px; background: #faf8f4; color: var(--text-muted) !important; font-size: 0.85rem; }
        .bank-dashboard .form-input, .bank-dashboard .form-select { min-height: 42px; border-radius: 10px; background: #fffefa; }
        .bank-dashboard .controls-bar { align-items: center; }
        @media (max-width: 768px) {
            .bank-dashboard { padding-top: 24px; }
            .bank-dashboard .page-header { align-items: flex-start; flex-direction: column; padding: 20px; }
            .bank-dashboard .page-header h1 { font-size: 1.55rem; }
            .bank-dashboard .stats-row { grid-template-columns: 1fr; }
        }
        body:has(.bank-dashboard) { background: radial-gradient(ellipse at 90% 0, rgba(184, 141, 83, 0.08), transparent 30rem), var(--bg); }
        .bank-dashboard .page-header {
            border-color: rgba(255, 255, 255, 0.82);
            background: linear-gradient(120deg, rgba(255, 254, 250, 0.82), rgba(247, 241, 231, 0.76));
            box-shadow: 0 16px 38px rgba(48, 41, 34, 0.07), inset 0 1px 0 rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }
        .bank-dashboard .stat-card,
        .bank-dashboard .grid-2 > .card {
            border-color: rgba(255, 255, 255, 0.86);
            background: rgba(255, 254, 250, 0.77);
            box-shadow: 0 12px 30px rgba(48, 41, 34, 0.065), inset 0 1px 0 rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }
        .bank-dashboard .card-header {
            border-bottom-color: rgba(224, 216, 205, 0.72);
            background: linear-gradient(120deg, rgba(255, 254, 250, 0.86), rgba(247, 243, 235, 0.68));
        }
        .bank-dashboard .card-body { background: rgba(255, 254, 250, 0.44); }
        .bank-dashboard .form-input,
        .bank-dashboard .form-select { border-color: #ded8ce; background: rgba(255, 254, 250, 0.84); }
        .bank-dashboard .list-item {
            border-color: rgba(232, 225, 215, 0.9);
            background: rgba(250, 248, 243, 0.78);
        }
    </style>
</head>
<body>
    <nav class="navbar" aria-label="Main navigation">
        <a href="index.html" class="navbar-brand">
            <div class="logo">🩸</div>
            BloodSync
        </a>
        <button class="mobile-nav-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="mainNavActions">
            <span class="mobile-nav-toggle-icon" aria-hidden="true">☰</span>
        </button>
        <div class="navbar-actions" id="mainNavActions">
            <a href="centers.php" class="nav-btn nav-btn-highlight">📍 Find Centers</a>
            <span class="nav-btn" style="color: var(--text-muted); cursor: default;">🏥 <?php echo htmlspecialchars($user['name']); ?></span>
            <a href="export_csv.php" class="nav-btn nav-btn-success">📥 Export CSV</a>
            <a href="logout.php" id="logoutLink" class="nav-btn nav-btn-ghost" onclick="openLogoutModal(event);">Logout</a>
        </div>
    </nav>

    <div class="page-wrapper bank-dashboard animate-in">
        <div class="page-header">
            <div>
                <span class="dashboard-eyebrow">OPERATIONS CENTER</span>
                <h1>Good to see you, <?php echo htmlspecialchars($user['name']); ?></h1>
                <p>Monitor inventory, manage requests, and keep donor activity moving.</p>
            </div>
            <div class="dashboard-status"><span></span> Center online</div>
        </div>

        <!-- STATS -->
        <div class="stats-row delay-1">
            <div class="stat-card">
                <div class="stat-icon stat-icon-blood">🩸</div>
                <div class="stat-info"><h4>Total Blood</h4><div class="stat-value" id="stat-blood">0</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon stat-icon-requests">📋</div>
                <div class="stat-info"><h4>Requests</h4><div class="stat-value" id="stat-requests">0</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon stat-icon-donations">💉</div>
                <div class="stat-info"><h4>Donations</h4><div class="stat-value" id="stat-donations">0</div></div>
            </div>
        </div>
        <p id="stats-feedback" class="stats-feedback" role="status" aria-live="polite" hidden></p>

        <div class="grid-2">
            <!-- INVENTORY -->
            <div class="card delay-2">
                <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                    <h2 style="margin:0;"><span class="card-header-icon">📦</span> Inventory</h2>
                    <button class="btn btn-sm btn-outline" onclick="openInventoryModal()">✏️ Update</button>
                </div>
                <div class="card-body"><div id="inventory" class="list-container" aria-live="polite" aria-busy="true"><div class="content-state is-loading" role="status"><span class="content-state-icon"><span class="state-spinner"></span></span><strong>Loading inventory</strong></div></div></div>
            </div>
            
            <!-- DONOR REQUESTS -->
            <div class="card delay-2">
                <div class="card-header"><h2><span class="card-header-icon">⏳</span> Donor Requests</h2></div>
                <div class="card-body">
                    <div class="controls-bar">
                        <div class="search-field">
                            <input type="text" id="donorSearchBox" class="form-input" placeholder="Search donors..." onkeyup="filterDonors()">
                        </div>
                        <select id="donorFilterType" class="form-select" onchange="filterDonors()">
                            <option value="all">All</option>
                            <option value="O+">O+</option><option value="A+">A+</option>
                            <option value="B+">B+</option><option value="AB+">AB+</option>
                            <option value="O-">O-</option><option value="A-">A-</option>
                            <option value="B-">B-</option><option value="AB-">AB-</option>
                        </select>
                    </div>
                    <div id="donor-requests" class="list-container" aria-live="polite" aria-busy="true"><div class="content-state is-loading" role="status"><span class="content-state-icon"><span class="state-spinner"></span></span><strong>Loading donor requests</strong></div></div>
                </div>
            </div>

            <!-- DONORS -->
            <div class="card delay-3">
                <div class="card-header"><h2><span class="card-header-icon">💉</span> Donor Records</h2></div>
                <div class="card-body"><div id="donors" class="list-container" aria-live="polite" aria-busy="true"><div class="content-state is-loading" role="status"><span class="content-state-icon"><span class="state-spinner"></span></span><strong>Loading donor records</strong></div></div></div>
            </div>
            <!-- REQUESTS -->
            <div class="card delay-4">
                <div class="card-header">
                    <h2><span class="card-header-icon">📋</span> Active Blood Requests</h2>
                    <button type="button" id="soundStatus" class="sound-status" onclick="enableUrgentSound()" title="Enable urgent request sound">🔔 Enable sound</button>
                </div>
                <div class="card-body">
                    <div class="controls-bar">
                        <div class="search-field">
                            <input type="text" id="searchBox" class="form-input" placeholder="Search..." onkeyup="filterRequests()">
                        </div>
                        <select id="filterType" class="form-select" onchange="filterRequests()">
                            <option value="all">All</option>
                            <option value="O+">O+</option><option value="A+">A+</option>
                            <option value="B+">B+</option><option value="AB+">AB+</option>
                            <option value="O-">O-</option><option value="A-">A-</option>
                            <option value="B-">B-</option><option value="AB-">AB-</option>
                        </select>
                    </div>
                    <div id="requests-pending" class="list-container" aria-live="polite" aria-busy="true"><div class="content-state is-loading" role="status"><span class="content-state-icon"><span class="state-spinner"></span></span><strong>Loading active requests</strong></div></div>
                </div>
            </div>

            <!-- COMPLETED REQUESTS -->
            <div class="card delay-4">
                <div class="card-header"><h2><span class="card-header-icon">✅</span> Completed Requests</h2></div>
                <div class="card-body">
                    <div id="requests-completed" class="list-container" aria-live="polite" aria-busy="true"><div class="content-state is-loading" role="status"><span class="content-state-icon"><span class="state-spinner"></span></span><strong>Loading completed requests</strong></div></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Inventory Modal -->
    <div id="inventoryModal" class="modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;" onclick="if(event.target===this) closeInventoryModal()">
        <div class="card animate-in" style="width: 500px; max-width: 92%; max-height: 85vh; display: flex; flex-direction: column; background: var(--bg); margin:auto; overflow: hidden;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; padding: 15px 24px; flex-shrink: 0;">
                <h2 style="margin:0;"><span class="card-header-icon" style="display:inline-flex;">✏️</span> Update Inventory</h2>
                <button type="button" onclick="closeInventoryModal()" style="background:none; border:none; cursor:pointer; font-size:1.5rem; color:var(--text-muted);">&times;</button>
            </div>
            <div class="card-body" style="padding: 20px 24px; overflow-y: auto; max-height: calc(85vh - 120px);">
                <form id="inventoryForm" onsubmit="submitInventory(event)">
                    <div id="inventoryInputs" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <!-- Inputs populated via JS -->
                    </div>
                    <div style="margin-top: 24px; text-align: right;">
                        <button type="submit" class="btn btn-primary" style="min-height: 44px; width:auto; padding:10px 24px;">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Request Approval & Notification Modal -->
    <div id="approvalModal" class="modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.55); z-index:1001; align-items:center; justify-content:center;" onclick="if(event.target===this) closeApprovalModal()">
        <div class="card animate-in" style="width: 520px; max-width: 92%; max-height: 85vh; display: flex; flex-direction: column; background: var(--bg); margin:auto; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2); overflow: hidden;">
            <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; padding: 16px 24px; border-bottom:1px solid var(--border); flex-shrink: 0;">
                <h2 style="margin:0; font-size:1.15rem; color:#15803d; display:flex; align-items:center; gap:8px;">
                    <span>🎉</span> Request Approved Successfully!
                </h2>
                <button type="button" onclick="closeApprovalModal()" style="background:none; border:none; cursor:pointer; font-size:1.5rem; color:var(--text-muted);">&times;</button>
            </div>
            <div class="card-body" style="padding: 20px 24px; overflow-y: auto; max-height: calc(85vh - 120px);">
                <div id="approvalModalBody">
                    <!-- Dynamic details populated in JS -->
                </div>
                <div style="margin-top: 20px; display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn btn-outline" style="min-height: 44px; width:auto; padding:8px 22px;" onclick="closeApprovalModal()">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div id="logoutModal" class="logout-modal" role="dialog" aria-modal="true" aria-labelledby="logoutTitle" onclick="closeLogoutModal(event)">
        <div class="logout-dialog" onclick="event.stopPropagation()">
            <div class="logout-icon">↪</div>
            <h2 id="logoutTitle">Leave BloodSync?</h2>
            <p>Your session will end and you will need to sign in again to access your dashboard.</p>
            <div class="logout-actions">
                <button type="button" class="logout-cancel" onclick="closeLogoutModal()">Stay signed in</button>
                <button type="button" class="logout-confirm" onclick="confirmLogout()">Log out</button>
            </div>
        </div>
    </div>
    <div id="actionConfirmModal" class="logout-modal" role="dialog" aria-modal="true" aria-labelledby="actionConfirmTitle" onclick="closeActionConfirm(event)">
        <div class="logout-dialog" onclick="event.stopPropagation()">
            <div class="logout-icon" id="actionConfirmIcon">✓</div>
            <h2 id="actionConfirmTitle">Confirm Action</h2>
            <p id="actionConfirmMessage"></p>
            <div class="logout-actions">
                <button type="button" class="logout-cancel" onclick="closeActionConfirm()">Cancel</button>
                <button type="button" class="logout-confirm" id="actionConfirmBtn" onclick="runConfirmedAction()">✓ Confirm</button>
            </div>
        </div>
    </div>

    <script>
        // CSRF token for all authenticated POST requests
        const CSRF_TOKEN = '<?php echo htmlspecialchars($csrfToken, ENT_QUOTES); ?>';

        // Utility: safely escape text before inserting into innerHTML
        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g,  '&amp;')
                .replace(/</g,  '&lt;')
                .replace(/>/g,  '&gt;')
                .replace(/"/g,  '&quot;')
                .replace(/'/g,  '&#039;');
        }

        // In-UI Ruby Glass Alert Modal (Replaces native browser alert on all platforms)
        window.showRubyAlert = function(message, title, icon, onOk) {
            document.querySelectorAll('.app-alert').forEach(a => a.remove());

            const overlay = document.createElement('div');
            overlay.className = 'app-alert ruby-glass-alert is-open';
            overlay.setAttribute('role', 'alertdialog');
            overlay.setAttribute('aria-modal', 'true');
            const alertIcon = icon || '🩸';
            const alertTitle = title || 'BloodSync Notice';
            overlay.innerHTML = `
                <div class="app-alert-dialog" onclick="event.stopPropagation()">
                    <div class="app-alert-icon">${alertIcon}</div>
                    <h2>${escapeHtml(alertTitle)}</h2>
                    <p></p>
                    <div style="margin-top:16px;">
                        <button type="button" class="btn btn-primary app-alert-btn">Got it</button>
                    </div>
                </div>
            `;
            overlay.querySelector('p').textContent = String(message !== undefined && message !== null ? message : '');
            
            function dismiss() {
                overlay.remove();
                if (typeof onOk === 'function') onOk();
            }

            const btn = overlay.querySelector('.app-alert-btn');
            btn.onclick = dismiss;
            overlay.onclick = (e) => { if (e.target === overlay) dismiss(); };
            document.body.appendChild(overlay);
            btn.focus();
        };

        window.alert = function(message) {
            window.showRubyAlert(message);
        };

        window.confirm = function(message, onConfirm) {
            console.warn('Native confirm() intercepted to prevent Android system popup: ' + message);
            if (typeof onConfirm === 'function') {
                openActionConfirm(message, onConfirm);
            } else {
                openActionConfirm(message, null);
            }
            return false;
        };

        window.prompt = function(message) {
            console.warn('Native prompt() intercepted: ' + message);
            window.showRubyToast(message || 'Prompts are not supported.', 'warning');
            return null;
        };

        window.showRubyToast = function(message, type = 'info', duration = 3500) {
            if (!message) return;
            let container = document.getElementById('rubyToastContainer');
            if (!container) {
                container = document.createElement('div');
                container.id = 'rubyToastContainer';
                container.className = 'ruby-toast-container';
                document.body.appendChild(container);
            }
            const toast = document.createElement('div');
            toast.className = `ruby-toast ruby-toast-${type}`;
            toast.setAttribute('role', 'status');
            toast.setAttribute('aria-live', 'polite');
            const icons = { success: '✓', warning: '⚠️', error: '!', info: '🩸' };
            const icon = icons[type] || '🩸';
            toast.innerHTML = `<span class="ruby-toast-icon">${icon}</span><span class="ruby-toast-msg"></span>`;
            toast.querySelector('.ruby-toast-msg').textContent = String(message || '');
            toast.onclick = () => {
                toast.classList.add('is-leaving');
                setTimeout(() => toast.remove(), 220);
            };
            container.appendChild(toast);
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.classList.add('is-leaving');
                    setTimeout(() => toast.remove(), 220);
                }
            }, duration);
        };

        function openLogoutModal(event) {
            if (event) event.preventDefault();
            const m = document.getElementById('logoutModal');
            if (m) {
                m.classList.add('is-open');
                document.body.classList.add('has-ruby-modal-open');
                const cancelBtn = m.querySelector('.logout-cancel');
                if (cancelBtn) cancelBtn.focus();
            }
        }
        function closeLogoutModal(event) {
            if (event && event.target !== event.currentTarget) return;
            const m = document.getElementById('logoutModal');
            if (m) m.classList.remove('is-open');
            if (!document.querySelector('.logout-modal.is-open, .app-alert.is-open')) {
                document.body.classList.remove('has-ruby-modal-open');
            }
        }
        function confirmLogout() { window.location.href = 'logout.php'; }
        
        function openActionConfirm(message, action, options) {
            if (typeof window.openActionConfirm === 'function' && window.openActionConfirm !== openActionConfirm) {
                return window.openActionConfirm(message, action, options);
            }
            window.pendingAction = action;
            const msgEl = document.getElementById('actionConfirmMessage');
            if (msgEl) msgEl.textContent = message || '';
            const modal = document.getElementById('actionConfirmModal');
            if (modal) {
                modal.classList.add('is-open');
                document.body.classList.add('has-ruby-modal-open');
                const cancelBtn = modal.querySelector('.logout-cancel');
                if (cancelBtn) cancelBtn.focus();
            }
        }
        function closeActionConfirm(event) {
            if (typeof window.closeActionConfirm === 'function' && window.closeActionConfirm !== closeActionConfirm) {
                return window.closeActionConfirm(event);
            }
            if (event && event.target !== event.currentTarget) return;
            window.pendingAction = null;
            const modal = document.getElementById('actionConfirmModal');
            if (modal) modal.classList.remove('is-open');
            if (!document.querySelector('.logout-modal.is-open, .app-alert.is-open')) {
                document.body.classList.remove('has-ruby-modal-open');
            }
        }
        function runConfirmedAction() {
            if (typeof window.runConfirmedAction === 'function' && window.runConfirmedAction !== runConfirmedAction) {
                return window.runConfirmedAction();
            }
            const action = window.pendingAction;
            window.pendingAction = null;
            closeActionConfirm();
            if (typeof action === 'function') action();
        }

        let allRequests = [];
        let allDonors = [];
        let currentInventory = {};
        let urgentSoundTimer = null;
        let urgentSoundContext = null;
        let urgentSoundEnabled = false;

        function enableUrgentSound() {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (!AudioContextClass) return;
            if (!urgentSoundContext) urgentSoundContext = new AudioContextClass();
            if (urgentSoundContext.state === 'suspended') urgentSoundContext.resume();
            urgentSoundEnabled = true;
            const status = document.getElementById('soundStatus');
            if (status) {
                status.textContent = '🔔 Sound enabled';
                status.classList.add('is-enabled');
            }
            updateUrgentSound();
        }

        function playUrgentBeep() {
            if (!urgentSoundEnabled || !urgentSoundContext) return;
            const oscillator = urgentSoundContext.createOscillator();
            const gain = urgentSoundContext.createGain();
            oscillator.type = 'sine';
            oscillator.frequency.setValueAtTime(1046, urgentSoundContext.currentTime);
            oscillator.frequency.setValueAtTime(784, urgentSoundContext.currentTime + 0.12);
            oscillator.frequency.setValueAtTime(1046, urgentSoundContext.currentTime + 0.24);
            gain.gain.setValueAtTime(0.0001, urgentSoundContext.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.12, urgentSoundContext.currentTime + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, urgentSoundContext.currentTime + 0.42);
            oscillator.connect(gain);
            gain.connect(urgentSoundContext.destination);
            oscillator.start();
            oscillator.stop(urgentSoundContext.currentTime + 0.44);
        }

        function updateUrgentSound() {
            const hasPendingUrgent = allRequests.some(request => request.status === 'pending' && Number(request.is_urgent) === 1);
            if (hasPendingUrgent && urgentSoundEnabled) {
                if (!urgentSoundTimer) {
                    playUrgentBeep();
                    urgentSoundTimer = setInterval(playUrgentBeep, 1000);
                }
            } else if ((!hasPendingUrgent || !urgentSoundEnabled) && urgentSoundTimer) {
                clearInterval(urgentSoundTimer);
                urgentSoundTimer = null;
            }
        }

        document.addEventListener('pointerdown', enableUrgentSound, { once: true });
        document.addEventListener('keydown', enableUrgentSound, { once: true });

        function bankState(title, detail, isError) {
            return `<div class="content-state${isError ? ' is-error' : ''}" role="status"><span class="content-state-icon">${isError ? '!' : '♡'}</span><strong>${title}</strong><p>${detail}</p></div>`;
        }

        function loadData() {
            fetch('get_stats.php').then(r => {
                if (!r.ok) throw new Error(`Stats refresh failed (${r.status})`);
                return r.json();
            }).then(d => {
                document.getElementById('stat-blood').innerText = d.total_blood + ' Units';
                document.getElementById('stat-requests').innerText = d.total_requests;
                document.getElementById('stat-donations').innerText = d.total_donations;
                const feedback = document.getElementById('stats-feedback');
                feedback.hidden = true;
                feedback.textContent = '';
            }).catch(error => {
                console.error('Unable to refresh blood bank stats:', error);
                const feedback = document.getElementById('stats-feedback');
                feedback.textContent = 'Live statistics are temporarily unavailable. We will retry shortly.';
                feedback.hidden = false;
            });

            fetch('get_inventory.php').then(r => {
                if (!r.ok) throw new Error(`Inventory refresh failed (${r.status})`);
                return r.json();
            }).then(data => {
                currentInventory = data;
                let html = '';
                for (let type in data) {
                    let units = parseInt(data[type]);
                    let critical = units < 5;
                    html += `<div class="list-item ${critical?'critical-item':''}"><div class="list-item-left"><div class="blood-badge blood-badge-default">${type}</div><div class="list-item-info"><h4>${type} ${critical?'<span class="badge badge-critical">CRITICAL</span>':''}</h4><p>${units<5?'Low stock':'Healthy stock'}</p></div></div><span class="units-pill">${units} units</span></div>`;
                }
                document.getElementById('inventory').innerHTML = html || bankState('Inventory is empty', 'Available blood units will appear here.');
                document.getElementById('inventory').setAttribute('aria-busy', 'false');
            }).catch(error => {
                console.error('Unable to load inventory:', error);
                document.getElementById('inventory').innerHTML = bankState('Inventory is temporarily unavailable', 'We will try again shortly.', true);
                document.getElementById('inventory').setAttribute('aria-busy', 'false');
            });

            fetch('get_donors.php').then(r => {
                if (!r.ok) throw new Error(`Donor refresh failed (${r.status})`);
                return r.json();
            }).then(data => {
                if (!Array.isArray(data)) throw new Error('Unexpected donor response');
                allDonors = data;
                filterDonors();
                ['donor-requests', 'donors'].forEach(id => document.getElementById(id).setAttribute('aria-busy', 'false'));
            }).catch(error => {
                console.error('Unable to load donors:', error);
                allDonors = [];
                ['donor-requests', 'donors'].forEach(id => {
                    document.getElementById(id).innerHTML = bankState('Donor records are temporarily unavailable', 'We will try again shortly.', true);
                    document.getElementById(id).setAttribute('aria-busy', 'false');
                });
            });

            fetch('get_requests.php').then(r => {
                if (!r.ok) throw new Error(`Request refresh failed (${r.status})`);
                return r.json();
            }).then(data => {
                if (!Array.isArray(data)) throw new Error('Unexpected request response');
                allRequests = data;
                filterRequests();
                updateUrgentSound();
                ['requests-pending', 'requests-completed'].forEach(id => document.getElementById(id).setAttribute('aria-busy', 'false'));
            }).catch(error => {
                console.error('Unable to load blood requests:', error);
                ['requests-pending', 'requests-completed'].forEach(id => {
                    document.getElementById(id).innerHTML = bankState('Requests are temporarily unavailable', 'We will try again shortly.', true);
                    document.getElementById(id).setAttribute('aria-busy', 'false');
                });
            });
        }

        function filterDonors() {
            let search = document.getElementById('donorSearchBox').value.toLowerCase();
            let bType = document.getElementById('donorFilterType').value;
            let filtered = allDonors.filter(d => d.name.toLowerCase().includes(search) && (bType==='all'||d.blood_type===bType));
            
            let pendingHtml = '';
            let completedHtml = '';
            
            let bankName = "<?php echo addslashes($user['name']); ?>";
            
            filtered.forEach(d => {
                let cleanPhone = d.phone ? d.phone.replace(/[^0-9]/g,'') : '';
                if (cleanPhone.length === 10) cleanPhone = '91' + cleanPhone;
                
                let waLogo = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" style="width:12px; height:12px; fill:currentColor; margin-right:4px; vertical-align:middle; position:relative; top:-1px;"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157.1zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg>`;

                if (d.status === 'pending') {
                    let msg = encodeURIComponent(`Hi ${d.name}, we received your pledge to donate blood at ${bankName}. Please visit us soon! 🩸`);
                    let waBtn = d.phone ? `<a href="https://wa.me/${cleanPhone}?text=${msg}" target="_blank" style="display:inline-flex; align-items:center; background-color:#25D366; color:white; border-radius:999px; padding:4px 10px; text-decoration:none; font-size:11px; font-weight:700; min-height:30px;">${waLogo}WhatsApp</a>` : '';
                    let phoneText = d.phone ? `<span style="white-space:nowrap; color:var(--text-secondary);">📱 ${escapeHtml(d.phone)}</span>` : '';
                    let statusHtml = `<div class="list-item-right"><span class="units-pill">${escapeHtml(String(d.units))} units</span><button class="btn btn-success btn-sm" style="min-height:38px; padding:6px 14px; font-weight:700;" onclick="confirmDonation(${d.id})">Confirm</button></div>`;
                    let metaInfo = `<div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px 8px; font-size:13px; margin-top:4px;">${phoneText} ${waBtn} <span style="white-space:nowrap; color:var(--text-muted);">· ${escapeHtml(d.created_at)}</span></div>`;
                    pendingHtml += `<div class="list-item"><div class="list-item-left"><div class="blood-badge blood-badge-default">${escapeHtml(d.blood_type)}</div><div class="list-item-info"><h4 style="margin-bottom:0;">${escapeHtml(d.name)}</h4>${metaInfo}</div></div>${statusHtml}</div>`;
                } else {
                    let msg = encodeURIComponent(`Dear ${d.name}, thank you for donating blood at ${bankName}! Your contribution saves lives. 🩸 You can now download your Official Certificate of Appreciation from your BloodSync dashboard!`);
                    let waBtn = d.phone ? `<a href="https://wa.me/${cleanPhone}?text=${msg}" target="_blank" style="display:inline-flex; align-items:center; background-color:#25D366; color:white; border-radius:999px; padding:4px 10px; text-decoration:none; font-size:11px; font-weight:700; min-height:30px;">${waLogo}WhatsApp</a>` : '';
                    let phoneText = d.phone ? `<span style="white-space:nowrap; color:var(--text-secondary);">📱 ${escapeHtml(d.phone)}</span>` : '';
                    let statusHtml = `<div class="list-item-right"><span class="badge badge-success">+${escapeHtml(String(d.units))} units</span></div>`;
                    let metaInfo = `<div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px 8px; font-size:13px; margin-top:4px;">${phoneText} ${waBtn} <span style="white-space:nowrap; color:var(--text-muted);">· ${escapeHtml(d.created_at)}</span></div>`;
                    completedHtml += `<div class="list-item"><div class="list-item-left"><div class="blood-badge blood-badge-default">${escapeHtml(d.blood_type)}</div><div class="list-item-info"><h4 style="margin-bottom:0;">${escapeHtml(d.name)}</h4>${metaInfo}</div></div>${statusHtml}</div>`;
                }
            });
            
            document.getElementById('donor-requests').innerHTML = pendingHtml || bankState('No pending donor requests', 'New donation pledges will appear here.');
            document.getElementById('donors').innerHTML = completedHtml || bankState('No completed donors yet', 'Confirmed donation records will appear here.');
        }

        function filterRequests() {
            let search = document.getElementById('searchBox').value.toLowerCase();
            let bType = document.getElementById('filterType').value;
            let filtered = allRequests.filter(r => r.requester_name.toLowerCase().includes(search) && (bType==='all'||r.blood_type===bType));
            
            let pendingHtml = '';
            let completedHtml = '';

            filtered.forEach(req => {
                let badgeClass = req.status==='pending'?'badge-pending':(req.status==='completed'?'badge-completed':'badge-received');
                let reqPhone = req.phone ? req.phone.replace(/[^0-9]/g,'') : '';
                if (reqPhone.length === 10) reqPhone = '91' + reqPhone;
                let waLink = reqPhone ? `<a href="https://wa.me/${reqPhone}" target="_blank" class="wa-link">📱${escapeHtml(req.phone)}</a>` : '';
                let locBadge = (req.latitude && req.longitude) 
                    ? `<a href="request_details.php?id=${req.id}" target="_blank" class="badge" style="background:#e0f2fe; color:#0369a1; text-decoration:none; margin-left:4px; font-weight:600;" title="${escapeHtml(req.location_address || 'View on Map')}">📍 Map</a>` 
                    : '';
                let locText = req.location_address ? ` · 📍 <span style="color:var(--text-secondary);">${escapeHtml(req.location_address)}</span>` : '';
                
                let itemHtml = `<div class="list-item ${req.is_urgent==1?'urgent-item':''}"><div class="list-item-left"><div class="blood-badge blood-badge-default">${escapeHtml(req.blood_type)}</div><div class="list-item-info"><h4>${escapeHtml(req.requester_name)} ${req.is_urgent==1?'<span class="badge badge-urgent">URGENT</span>':''}</h4><p>${escapeHtml(req.requester_type.toUpperCase())} · ${waLink} · ${escapeHtml(req.created_at)}${locText}</p></div></div><div class="list-item-right"><span class="units-pill">${escapeHtml(String(req.units))} units</span><span class="badge ${badgeClass}">${escapeHtml(req.status)}</span>${locBadge}${req.status==='pending'?`<button class="btn btn-success btn-sm" style="min-height:38px; padding:6px 14px; font-weight:700;" onclick="markCompleted(${req.id},'${escapeHtml(req.blood_type)}',${req.units})">Approve</button>`:''}</div></div>`;
                
                if (req.status === 'pending') {
                    pendingHtml += itemHtml;
                } else {
                    completedHtml += itemHtml;
                }
            });

            document.getElementById('requests-pending').innerHTML = pendingHtml || bankState('No active requests', 'Requests that need attention will appear here.');
            document.getElementById('requests-completed').innerHTML = completedHtml || bankState('No completed requests yet', 'Resolved requests will be listed here.');
            updateUrgentSound();
        }

        function markCompleted(id, bloodType, units) {
            openActionConfirm(`Approve emergency blood request #${id}? This will deduct ${units} units of ${bloodType} from inventory.`, () => {
            fetch('update_request_status.php', {
                method: 'POST', 
                headers: {'Content-Type': 'application/x-www-form-urlencoded'}, 
                body: `id=${id}&status=completed&deduct_blood=${encodeURIComponent(bloodType)}&deduct_units=${units}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}` 
            })
            .then(r => r.json())
            .then(res => {
                if(res.status === 'error' || (res.message && res.message.includes('Error'))) {
                    showRubyAlert(res.message || 'Error processing approval.', 'Approval Error', '⚠️');
                } else {
                    loadData();
                    showApprovalModal(res, bloodType, units);
                }
            })
            .catch(err => {
                console.error("markCompleted parse error:", err);
                showRubyAlert('Network error processing approval: ' + err, 'Approval Error', '⚠️');
                loadData();
            });
            });
        }

        function showApprovalModal(data, bloodType, units) {
            const notif = data.notification || {};
            let emailStatus = '';
            if (notif.recipient_email) {
                if (notif.email_status === 'sent') {
                    emailStatus = `<div style="display:flex; align-items:center; gap:8px; padding:10px 12px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:6px; margin-top:10px;">
                      <span style="font-size:18px;">📧</span>
                      <div style="font-size:12px; color:#166534;">
                        <strong>Email Notification Dispatched:</strong><br>
                        <span style="color:#14532d; word-break:break-all;">${notif.recipient_email}</span>
                        <span style="font-size:10px; color:#15803d; display:block;">(Accepted by ${notif.email_gateway ? notif.email_gateway.toUpperCase() : 'SMTP'} gateway for delivery)</span>
                      </div>
                    </div>`;
                } else {
                    emailStatus = `<div style="display:flex; align-items:center; gap:8px; padding:10px 12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; margin-top:10px;">
                      <span style="font-size:18px;">📧</span>
                      <div style="font-size:12px; color:#334155;">
                        <strong>Email Notification Logged:</strong><br>
                        <span style="color:#1e293b; word-break:break-all;">${notif.recipient_email}</span>
                        <span style="font-size:10px; color:#64748b; display:block;">(Local simulation mode — Configure SMTP in .env for live internet delivery.)</span>
                      </div>
                    </div>`;
                }
            } else {
                emailStatus = `<div style="font-size:12px; color:#64748b; margin-top:6px;">No email on record.</div>`;
            }

            let smsStatus = notif.recipient_phone
                ? `<div style="display:flex; align-items:flex-start; gap:8px; padding:10px 12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; margin-top:8px;">
                     <span style="font-size:18px;">📱</span>
                     <div style="font-size:12px; color:#334155;">
                       <strong>SMS Notification Logged:</strong> ${notif.recipient_phone}<br>
                       <span style="color:#64748b; font-size:11px; display:inline-block; margin-top:2px;">"${notif.sms_message || ''}"</span>
                     </div>
                   </div>`
                : '';

            let waLogo = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" style="width:14px; height:14px; fill:currentColor; margin-right:6px;"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157.1zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg>`;
            let waAction = notif.whatsapp_url 
                ? `<div style="margin-top:16px; padding:12px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; text-align:center;">
                     <div style="font-size:12px; color:#166534; margin-bottom:8px; font-weight:600;">Optional: Send direct WhatsApp message to requester</div>
                     <a href="${notif.whatsapp_url}" target="_blank" style="display:inline-flex; align-items:center; justify-content:center; text-decoration:none; background:#25D366; color:white; font-weight:700; padding:9px 18px; border-radius:8px; font-size:13px;">
                       ${waLogo} Open WhatsApp Alert
                     </a>
                   </div>`
                : '';

            let html = `
                <div style="font-size:14px; margin-bottom:12px; line-height:1.5;">
                    Successfully allocated & deducted <strong>${units} units</strong> of <span class="badge" style="background:#fee2e2; color:#b91c1c; font-weight:700;">${bloodType}</span> from center inventory.
                </div>
                <div style="font-size:13px; color:#1e293b; background:#f8fafc; padding:10px 12px; border-radius:6px; border:1px solid var(--border);">
                    <div><strong>Requester:</strong> ${notif.recipient_name || 'Requester'}</div>
                    ${notif.recipient_phone ? `<div><strong>Phone:</strong> ${notif.recipient_phone}</div>` : ''}
                </div>
                <div>
                    ${emailStatus}
                    ${smsStatus}
                    ${waAction}
                </div>
            `;

            document.getElementById('approvalModalBody').innerHTML = html;
            document.getElementById('approvalModal').style.display = 'flex';
        }

        function closeApprovalModal() {
            document.getElementById('approvalModal').style.display = 'none';
        }

        function confirmDonation(id) {
            openActionConfirm('Confirm that this user has successfully donated? This will increment your inventory.', () => {
                fetch('update_donation_status.php', { 
                    method:'POST', 
                    headers:{'Content-Type':'application/x-www-form-urlencoded'}, 
                    body:`donation_id=${id}&action=confirm&csrf_token=${encodeURIComponent(CSRF_TOKEN)}` 
                })
                .then(r=>r.json()).then(d => { 
                    if(!d.success) showRubyAlert(d.error || 'Unknown error', 'Donation Error', '⚠️'); 
                    else {
                        showRubyToast('Donation confirmed successfully!', 'success');
                        loadData(); 
                    }
                })
                .catch(err => {
                    console.error("confirmDonation error:", err);
                    showRubyAlert('Network error confirming donation: ' + err, 'Connection Error', '⚠️');
                });
            });
        }

        function openInventoryModal() {
            let html = '';
            let types = ['O+', 'A+', 'B+', 'AB+', 'O-', 'A-', 'B-', 'AB-'];
            types.forEach(t => {
                let val = currentInventory[t] || 0;
                html += `<div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">${t}</label>
                            <input type="number" class="form-input inv-input" data-type="${t}" value="${val}" min="0" required>
                         </div>`;
            });
            document.getElementById('inventoryInputs').innerHTML = html;
            document.getElementById('inventoryModal').style.display = 'flex';
        }

        function closeInventoryModal() {
            document.getElementById('inventoryModal').style.display = 'none';
        }

        function submitInventory(e) {
            e.preventDefault();
            let payload = {};
            document.querySelectorAll('.inv-input').forEach(input => {
                payload[input.getAttribute('data-type')] = input.value;
            });
            fetch('update_inventory.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({...payload, csrf_token: CSRF_TOKEN})
            }).then(r=>r.json()).then(res => {
                if(res.success) {
                    closeInventoryModal();
                    showRubyToast('Inventory updated successfully!', 'success');
                    loadData();
                } else {
                    showRubyAlert('Error updating inventory: ' + (res.error || 'Unknown error'), 'Inventory Error', '⚠️');
                }
            }).catch(e => showRubyAlert('Error: ' + e, 'Error', '⚠️'));
        }

        loadData();
        // Pause polling when the tab is not visible to reduce server load
        document.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'visible') loadData();
        });
        setInterval(function() {
            if (document.visibilityState === 'visible') loadData();
        }, 10000);
    </script>
    <script src="mobile-nav.js?v=3" defer></script>
    <footer class="bloodsync-footer">
        <div class="bloodsync-footer-pill">
            <span>Made with &#10084;&#65039; by <strong>Vansh</strong></span>
            <span>&middot;</span>
            <a href="https://github.com/Flick-Works" target="_blank" rel="noopener noreferrer">GitHub @Flick-Works</a>
        </div>
    </footer>
</body>
</html>
