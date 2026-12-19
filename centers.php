<?php
session_start();
require_once 'db.php';

$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['user_name'] : '';
$user_role = $is_logged_in ? $_SESSION['role'] : '';

// Fetch all distinct cities from database
$cities = ['All'];
if (isset($db)) {
    $cityRes = $db->query("SELECT DISTINCT city FROM users WHERE role IN ('bank', 'hospital') AND city IS NOT NULL AND city != '' ORDER BY city ASC");
    if ($cityRes) {
        while ($cRow = $cityRes->fetch_assoc()) {
            $cities[] = $cRow['city'];
        }
    }
}
if (count($cities) <= 1) {
    $cities = ['All', 'Ahmedabad', 'Amreli', 'Anand', 'Ankleshwar', 'Bharuch', 'Bhavnagar', 'Bhuj', 'Botad', 'Dahod', 'Gandhidham', 'Gandhinagar', 'Godhra', 'Himatnagar', 'Jamnagar', 'Junagadh', 'Mehsana', 'Morbi', 'Mumbai', 'Nadiad', 'Navsari', 'Palanpur', 'Patan', 'Porbandar', 'Rajkot', 'Surat', 'Surendranagar', 'Vadodara', 'Valsad', 'Vapi', 'Veraval'];
}

$validBloodTypes = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];
$initialCity = isset($_GET['city']) && in_array($_GET['city'], $cities, true) ? $_GET['city'] : 'All';
$initialBloodType = isset($_GET['blood_type']) && in_array($_GET['blood_type'], $validBloodTypes, true) ? $_GET['blood_type'] : '';

function getDashboardLink($role) {
    if ($role === 'user') return 'user.php';
    if ($role === 'hospital') return 'hospital.php';
    if ($role === 'bank') return 'bank.php';
    return 'login.html';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Blood Centers — BloodSync</title>
    <link rel="stylesheet" href="style.css?v=20261101-ruby-glass-v2">
    <link rel="stylesheet" href="ruby-glass.css?v=15">
    <script src="mobile-nav.js?v=3"></script>
    <style>
        .centers-hero-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.88), rgba(255, 255, 255, 0.48)) !important;
            border: 1px solid rgba(255, 255, 255, 0.94) !important;
            border-radius: 26px !important;
            padding: 24px 28px !important;
            box-shadow: 0 14px 34px rgba(76, 43, 47, 0.07), inset 0 1px 0 rgba(255, 255, 255, 0.96) !important;
            backdrop-filter: blur(20px) saturate(140%) !important;
            -webkit-backdrop-filter: blur(20px) saturate(140%) !important;
            margin-bottom: 24px !important;
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            flex-wrap: wrap !important;
            gap: 16px !important;
        }

        /* Custom UI Enhancements for Find Centers */
        .filter-container {
            background: rgba(255, 255, 255, 0.76);
            border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 24px;
            padding: 18px 22px;
            box-shadow: 0 12px 32px rgba(76, 43, 47, 0.06), inset 0 1px 0 rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px) saturate(140%);
            -webkit-backdrop-filter: blur(20px) saturate(140%);
            margin-bottom: 28px;
        }
        .filter-main-row {
            display: grid;
            grid-template-columns: 2fr 1.2fr 1.2fr auto;
            gap: 12px;
            align-items: center;
        }
        @media (max-width: 900px) {
            .filter-main-row {
                grid-template-columns: 1fr 1fr;
            }
            .filter-main-row .search-field {
                grid-column: span 2;
            }
            .filter-main-row .filter-submit-btn {
                grid-column: span 2;
            }
        }
        @media (max-width: 540px) {
            .filter-main-row {
                grid-template-columns: 1fr;
            }
            .filter-main-row .search-field,
            .filter-main-row .filter-submit-btn {
                grid-column: span 1;
            }
        }
        .filter-chips-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px solid rgba(226, 232, 240, 0.8);
            overflow-x: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
            padding-bottom: 2px;
        }
        .filter-chips-row::-webkit-scrollbar {
            display: none;
        }
        .filter-chip-label {
            font-size: 0.74rem;
            font-weight: 700;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
            margin-right: 4px;
        }
        .quick-city-chip {
            border: 1px solid rgba(226, 232, 240, 0.9);
            background: white;
            color: var(--text-secondary);
            padding: 5px 14px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.18s ease;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }
        .quick-city-chip:hover {
            border-color: #dc2626;
            color: #dc2626;
            transform: translateY(-1px);
        }
        .quick-city-chip.is-active {
            background: #dc2626;
            border-color: #dc2626;
            color: white;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.25);
        }
        .center-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.88), rgba(255, 255, 255, 0.45));
            border: 1px solid rgba(255, 255, 255, 0.92);
            border-radius: 26px !important;
            padding: 24px;
            box-shadow: 0 14px 34px rgba(76, 43, 47, 0.07), inset 0 1px 0 rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(20px) saturate(140%);
            -webkit-backdrop-filter: blur(20px) saturate(140%);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 16px;
            transition: transform 0.24s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.24s ease, border-color 0.24s ease;
            height: 100%;
        }
        .center-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 42px rgba(188, 24, 53, 0.12), inset 0 1px 0 rgba(255, 255, 255, 1);
            border-color: rgba(220, 38, 38, 0.24);
        }
        .center-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
        }
        .center-title {
            font-size: 1.12rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.35;
            margin: 0;
            flex: 1;
        }
        .center-role {
            font-size: 0.72rem;
            padding: 4px 11px;
            border-radius: 999px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            white-space: nowrap;
            flex-shrink: 0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }
        .role-bank {
            background: #fef3c7 !important;
            color: #92400e !important;
            border: 1px solid #fde68a !important;
        }
        .role-hospital {
            background: #eff6ff !important;
            color: #1d4ed8 !important;
            border: 1px solid #bfdbfe !important;
        }
        .center-info {
            display: flex;
            flex-direction: column;
            gap: 10px;
            font-size: 0.88rem;
            color: var(--text-secondary);
        }
        .info-row {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            line-height: 1.45;
        }
        .info-icon {
            font-size: 1rem;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .blood-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 999px;
            margin: 2px 4px 2px 0;
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            box-shadow: 0 1px 2px rgba(185, 28, 28, 0.08);
            transition: all 0.15s ease;
        }
        .blood-chip:hover {
            transform: scale(1.08);
            background: #dc2626;
            color: #fff;
        }
        .stock-empty-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 999px;
            background: #f8fafc;
            color: #64748b;
            border: 1px solid #e2e8f0;
        }
        .center-footer {
            margin-top: auto;
            padding-top: 16px;
            border-top: 1px solid rgba(226, 232, 240, 0.8);
            display: flex;
            gap: 8px;
            align-items: center;
        }
        .whatsapp-btn {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 8px !important;
            flex: 1 !important;
            min-height: 42px !important;
            background: #25D366 !important;
            background-image: linear-gradient(135deg, #25D366 0%, #128C7E 100%) !important;
            color: #ffffff !important;
            border: 0 !important;
            border-radius: 999px !important;
            font-size: 0.88rem !important;
            font-weight: 700 !important;
            text-decoration: none !important;
            box-shadow: 0 8px 18px rgba(37, 211, 102, 0.3) !important;
            transition: all 0.2s ease !important;
            cursor: pointer !important;
            letter-spacing: 0.2px !important;
        }
        .whatsapp-btn:hover {
            background-image: linear-gradient(135deg, #2ae26f 0%, #0e7b6e 100%) !important;
            box-shadow: 0 10px 24px rgba(37, 211, 102, 0.45) !important;
            transform: translateY(-2px) !important;
            color: #ffffff !important;
        }
        .whatsapp-btn svg {
            fill: #ffffff !important;
            width: 17px !important;
            height: 17px !important;
            flex-shrink: 0 !important;
        }
        .call-btn {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 5px !important;
            padding: 0 16px !important;
            min-height: 42px !important;
            background: #ffffff !important;
            color: #0f172a !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 999px !important;
            font-size: 0.84rem !important;
            font-weight: 600 !important;
            text-decoration: none !important;
            transition: all 0.18s ease !important;
            box-shadow: 0 2px 6px rgba(0,0,0,0.04) !important;
        }
        .call-btn:hover {
            background: #f8fafc !important;
            border-color: #94a3b8 !important;
            color: #b91c1c !important;
            transform: translateY(-2px) !important;
        }
        .map-directions-link {
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.82rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-top: 3px;
        }
        .map-directions-link:hover {
            text-decoration: underline;
            color: #1d4ed8;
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
            <?php if ($is_logged_in): ?>
                <a href="<?php echo getDashboardLink($user_role); ?>" class="nav-btn nav-btn-primary">Dashboard</a>
            <?php else: ?>
                <a href="login.html" class="nav-btn nav-btn-ghost">Sign In</a>
                <a href="register.html" class="nav-btn nav-btn-primary">Sign Up</a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="page-wrapper animate-in" style="max-width:1200px; margin:0 auto; padding:32px 20px;">
        <div class="centers-hero-card">
            <div style="flex:1; min-width:260px;">
                <div style="display:inline-flex; align-items:center; gap:8px; margin-bottom:6px;">
                    <span style="background:rgba(220,38,38,0.12); color:#dc2626; border-radius:10px; display:inline-grid; place-items:center; width:30px; height:30px; font-size:1.05rem;">🩸</span>
                    <span style="font-size:0.75rem; font-weight:800; color:#b91c1c; text-transform:uppercase; letter-spacing:0.8px;">VERIFIED BLOOD NETWORK</span>
                </div>
                <h1 style="font-size:clamp(1.5rem, 3vw, 1.95rem); font-weight:800; color:#0f172a; margin:0 0 6px 0; letter-spacing:-0.03em; line-height:1.2;">
                    Find Blood Centers
                </h1>
                <p style="margin:0; color:#475569; font-size:0.95rem; line-height:1.55; max-width:680px;">
                    Locate nearby hospitals and verified blood banks to donate or request blood in real-time.
                </p>
            </div>
            <div id="centersCountBadge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; font-size:0.84rem; padding:8px 18px; border-radius:999px; font-weight:700; display:inline-flex; align-items:center; gap:8px; box-shadow:0 2px 8px rgba(220,38,38,0.08); white-space:nowrap;">
                <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#22c55e;"></span>
                <span id="centersCountText">Finding Centers...</span>
            </div>
        </div>

        <div class="filter-container">
            <div class="filter-main-row">
                <div class="search-field">
                    <input type="text" id="searchInput" class="form-input" placeholder="Search center name, hospital, area..." aria-label="Search centers by name or area">
                </div>
                <div>
                    <select id="cityFilter" class="form-select" aria-label="Filter centers by city" onchange="syncCityChips(this.value)">
                        <?php foreach ($cities as $cOption): ?>
                            <option value="<?php echo htmlspecialchars($cOption, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $initialCity === $cOption ? 'selected' : ''; ?>>
                                <?php echo $cOption === 'All' ? 'All Cities' : htmlspecialchars($cOption, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <select id="bloodTypeFilter" class="form-select" aria-label="Filter centers by available blood type">
                        <option value="">Any blood type</option>
                        <?php foreach ($validBloodTypes as $bloodType): ?>
                            <option value="<?php echo htmlspecialchars($bloodType, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $initialBloodType === $bloodType ? 'selected' : ''; ?>>
                                Group <?php echo htmlspecialchars($bloodType, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-primary filter-submit-btn" id="searchButton" type="button" onclick="loadCenters()" style="height:44px; padding:0 24px; display:inline-flex; align-items:center; justify-content:center; gap:6px; font-weight:700;">
                    🔍 Search
                </button>
            </div>

            <!-- Quick City Chips for 1-click filtering -->
            <div class="filter-chips-row">
                <span class="filter-chip-label">Quick City:</span>
                <?php 
                    $popularCities = ['All', 'Ahmedabad', 'Surat', 'Vadodara', 'Rajkot', 'Bhavnagar', 'Jamnagar', 'Gandhinagar'];
                    foreach ($popularCities as $pCity):
                        $activeCls = ($initialCity === $pCity) ? 'is-active' : '';
                ?>
                    <button type="button" class="quick-city-chip <?php echo $activeCls; ?>" data-city="<?php echo htmlspecialchars($pCity); ?>" onclick="selectQuickCity('<?php echo htmlspecialchars($pCity); ?>')">
                        <?php echo $pCity === 'All' ? '🌟 All Cities' : htmlspecialchars($pCity); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="grid-3" id="centersGrid" aria-live="polite" aria-busy="true">
            <div class="content-state is-loading" role="status"><span class="content-state-icon"><span class="state-spinner"></span></span><strong>Finding nearby centers</strong><p>Gathering verified blood banks and hospitals for you.</p></div>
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

        // Utility: safely escape text before inserting into innerHTML
        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        let latestCenterRequest = 0;

        function setCentersState(type, title, detail) {
            const grid = document.getElementById('centersGrid');
            const icons = { loading: '<span class="state-spinner"></span>', empty: '🔍', error: '⚠️' };
            const retry = type === 'error' 
                ? '<button type="button" class="btn btn-sm btn-primary" style="margin-top:12px;" onclick="loadCenters()">Try again</button>' 
                : (type === 'empty' ? '<button type="button" class="btn btn-sm btn-outline" style="margin-top:12px; background:white;" onclick="resetCenterFilters()">Clear Filters</button>' : '');
            grid.innerHTML = `<div class="content-state is-${type}" role="status" style="grid-column: 1 / -1; padding: 48px 24px;"><span class="content-state-icon">${icons[type]}</span><strong>${title}</strong><p>${detail}</p>${retry}</div>`;
        }

        function resetCenterFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('cityFilter').value = 'All';
            document.getElementById('bloodTypeFilter').value = '';
            syncCityChips('All');
            loadCenters();
        }

        function selectQuickCity(cityName) {
            document.getElementById('cityFilter').value = cityName;
            syncCityChips(cityName);
            loadCenters();
        }

        function syncCityChips(activeCity) {
            document.querySelectorAll('.quick-city-chip').forEach(chip => {
                if (chip.getAttribute('data-city') === activeCity) {
                    chip.classList.add('is-active');
                } else {
                    chip.classList.remove('is-active');
                }
            });
        }

        function loadCenters() {
            const city = document.getElementById('cityFilter').value;
            const bloodType = document.getElementById('bloodTypeFilter').value;
            const search = document.getElementById('searchInput').value;
            const requestId = ++latestCenterRequest;
            const searchButton = document.getElementById('searchButton');
            const countBadge = document.getElementById('centersCountBadge');

            searchButton.disabled = true;
            searchButton.setAttribute('aria-busy', 'true');
            document.getElementById('centersGrid').setAttribute('aria-busy', 'true');
            setCentersState('loading', 'Finding nearby centers', 'Gathering blood banks and hospitals for you.');
            
            fetch(`get_centers.php?city=${encodeURIComponent(city)}&blood_type=${encodeURIComponent(bloodType)}&search=${encodeURIComponent(search)}`)
                .then(r => {
                    if (!r.ok) throw new Error(`Center search failed (${r.status})`);
                    return r.json();
                })
                .then(data => {
                    if (!Array.isArray(data)) throw new Error('Unexpected center search response');
                    if (requestId !== latestCenterRequest) return;
                    const grid = document.getElementById('centersGrid');
                    
                    if (data.length === 0) {
                        const textEl = document.getElementById('centersCountText'); if(textEl) textEl.innerText = '0 Centers Found'; else countBadge.innerText = '0 Centers Found';
                        setCentersState('empty', 'No blood centers found', 'Try searching another city, removing the blood group filter, or clearing keywords.');
                        return;
                    }
                    
                    const textEl = document.getElementById('centersCountText'); if(textEl) textEl.innerText = `${data.length} Centers Verified`; else countBadge.innerText = `${data.length} Centers Verified`;
                    let html = '';
                    data.forEach(c => {
                        let isBank = c.role === 'bank';
                        let roleLabel = isBank ? 'Blood Bank' : 'Hospital';
                        let roleClass = isBank ? 'role-bank' : 'role-hospital';
                        
                        let cleanPhone = c.phone ? c.phone.replace(/[^0-9]/g,'') : '';
                        if (cleanPhone.length === 10) cleanPhone = '91' + cleanPhone;
                        let waLogo = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157.1zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg>`;
                        let msg = encodeURIComponent(`Hello ${c.name || ''}, I found your center on BloodSync and would like to inquire about blood donation and availability.`);
                        let waLink = cleanPhone ? `https://wa.me/${cleanPhone}?text=${msg}` : '#';
                        let callPhone = c.phone ? c.phone.replace(/[^0-9+]/g,'') : cleanPhone;
                        let callBtn = callPhone 
                            ? `<a href="tel:${callPhone}" class="call-btn" title="Call ${escapeHtml(c.name)}">📞 Call</a>` 
                            : '';
                        
                        let mapQuery = encodeURIComponent(`${c.name}, ${c.address || c.city || ''}`);
                        let mapUrl = `https://www.google.com/maps/search/?api=1&query=${mapQuery}`;

                        let groupsHtml = '';
                        if (c.available_groups) {
                            let groups = c.available_groups.split(',');
                            groups.forEach(g => {
                                groupsHtml += `<span class="blood-chip">${escapeHtml(g.trim())}</span>`;
                            });
                        } else {
                            groupsHtml = '<span class="stock-empty-badge">⚠️ Stock update pending</span>';
                        }
                        
                        let cardDelay = ((parseInt(c.id) || 0) % 5) + 1;
                        html += `
                            <div class="center-card delay-${cardDelay}">
                                <div>
                                    <div class="center-header">
                                        <h3 class="center-title">${escapeHtml(c.name)}</h3>
                                        <span class="center-role ${roleClass}">${roleLabel}</span>
                                    </div>
                                    <div class="center-info" style="margin-top:14px;">
                                        <div class="info-row">
                                            <span class="info-icon">📍</span>
                                            <div>
                                                <strong style="color:#0f172a;">${escapeHtml(c.city)}</strong><br>
                                                <span style="font-size:0.85rem; color:#64748b;">${escapeHtml(c.address || 'Address not provided')}</span><br>
                                                <a href="${mapUrl}" target="_blank" rel="noopener" class="map-directions-link">🗺️ View Map & Directions</a>
                                            </div>
                                        </div>
                                        <div class="info-row">
                                            <span class="info-icon">📞</span>
                                            <div>
                                                ${cleanPhone ? `<a href="tel:${cleanPhone}" style="color:#2563eb; font-weight:600; text-decoration:none;">${escapeHtml(c.phone)}</a>` : '<span style="color:#94a3b8;">Phone not listed</span>'}
                                            </div>
                                        </div>
                                        <div class="info-row" style="margin-top:4px;">
                                            <span class="info-icon">🩸</span>
                                            <div style="font-size:0.85rem; flex:1;">
                                                <strong style="color:#475569; display:block; margin-bottom:4px;">Available Groups:</strong>
                                                <div style="display:flex; flex-wrap:wrap; gap:2px;">${groupsHtml}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="center-footer">
                                    <a href="${waLink}" target="_blank" rel="noopener" class="whatsapp-btn">
                                        ${waLogo} Chat on WhatsApp
                                    </a>
                                    ${callBtn}
                                </div>
                            </div>
                        `;
                    });
                    grid.innerHTML = html;
                })
                .catch(error => {
                    if (requestId !== latestCenterRequest) return;
                    console.error('Unable to load blood centers:', error);
                    const textEl = document.getElementById('centersCountText'); if(textEl) textEl.innerText = 'Search Error'; else countBadge.innerText = 'Search Error';
                    setCentersState('error', 'We could not load centers', 'Check your connection or try another search.');
                    showRubyToast('Unable to load blood centers. Check your connection.', 'warning');
                })
                .finally(() => {
                    if (requestId !== latestCenterRequest) return;
                    searchButton.disabled = false;
                    searchButton.removeAttribute('aria-busy');
                    document.getElementById('centersGrid').setAttribute('aria-busy', 'false');
                });
        }

        // Add event listeners for enter key on search input
        document.getElementById('searchInput').addEventListener('keyup', function(e) {
            if (e.key === 'Enter') loadCenters();
        });
        
        // Load initially
        loadCenters();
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
