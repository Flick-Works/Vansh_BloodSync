<?php
require_once 'session_check.php';
requireLogin(['hospital']);
$user = getCurrentUser();
$csrfToken = generateCsrfToken();
require_once 'db.php';
require_once 'config.php';
$banks = [];
$res = $db->query("SELECT id, name, city FROM users WHERE role = 'bank' ORDER BY city ASC, name ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $banks[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Portal — BloodSync</title>
    <link rel="stylesheet" href="ruby-glass.css?v=15">
    <script src="mobile-nav.js?v=3"></script>
    <!-- Leaflet OpenStreetMap (100% Free, Zero Watermark, No API Key Required) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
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
            <span class="nav-btn" style="color: var(--text-muted); cursor: default;">🚑 <?php echo htmlspecialchars($user['name']); ?></span>
            <a href="logout.php" id="logoutLink" class="nav-btn nav-btn-ghost" onclick="openLogoutModal(event);">Logout</a>
        </div>
    </nav>

    <div class="page-wrapper animate-in">
        <div class="page-header">
            <h1>🚑 Hospital Portal</h1>
            <p>Submit blood supply requests for <?php echo htmlspecialchars($user['name']); ?> and track their status.</p>
        </div>

        <div class="grid-2">
            <div class="card delay-1">
                <div class="card-header">
                    <h2><span class="card-header-icon">🚑</span> Request Blood Supply</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="request.php">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="requester_type" value="hospital">
                        <div class="form-group">
                            <label class="form-label">Hospital Name</label>
                            <input type="text" name="requester_name" class="form-input" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Contact Phone</label>
                            <input type="text" name="phone" class="form-input" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Blood Type Needed</label>
                            <select name="blood_type" class="form-select" required>
                                <option value="">Select Blood Type</option>
                                <option value="O+">O+</option><option value="A+">A+</option>
                                <option value="B+">B+</option><option value="AB+">AB+</option>
                                <option value="O-">O-</option><option value="A-">A-</option>
                                <option value="B-">B-</option><option value="AB-">AB-</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Units Needed</label>
                            <input type="number" name="units" class="form-input" placeholder="Number of units" min="1" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Target Blood Bank</label>
                            <select name="center_id" class="form-select" required>
                                <option value="">Choose a blood bank...</option>
                                <?php foreach($banks as $b): ?>
                                    <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['name'] . ' (' . $b['city'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Hospital Delivery Location (Leaflet / OpenStreetMap) -->
                        <div class="form-group" style="margin-top:16px; border-top:1px solid var(--border); padding-top:16px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; flex-wrap:wrap; gap:8px;">
                                <label class="form-label" style="margin-bottom:0;">📍 Delivery Location</label>
                                <button type="button" class="btn btn-sm btn-outline" id="btnHospCurrentLoc" onclick="getHospCurrentLocation()" style="min-height:38px; padding:6px 14px; font-size:12px; display:inline-flex; align-items:center; gap:6px; font-weight:700;">
                                    🎯 Use Current Location
                                </button>
                            </div>
                            <div style="margin-bottom:8px;">
                                <input type="text" id="hosp_loc_search" class="form-input" placeholder="Search address, landmark, or area in Gujarat...">
                            </div>
                            <div id="hospMapContainer" style="width:100%; height:220px; border-radius:var(--radius); border:1px solid var(--border); overflow:hidden; position:relative; background:#f1f5f9;">
                                <div id="hospMapLoader" style="display:flex; align-items:center; justify-content:center; height:100%; color:var(--text-muted); font-size:0.85rem; padding:12px; text-align:center;">
                                    Loading Live Map...
                                </div>
                            </div>
                            <div id="hospLocNotice" style="display:none; font-size:11px; padding:8px 12px; border-radius:6px; margin-top:8px; line-height:1.4;"></div>
                            <div style="margin-top:8px;">
                                <input type="text" name="location_address" id="hosp_loc_addr" class="form-input" placeholder="Hospital delivery pin address" style="font-size:12px; background:#f8fafc;" readonly>
                                <input type="hidden" name="latitude" id="hosp_lat" value="">
                                <input type="hidden" name="longitude" id="hosp_lng" value="">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="urgent-toggle">
                                <input type="checkbox" name="is_urgent" value="1">
                                <span>⚠ Emergency / Urgent Request</span>
                            </label>
                        </div>
                        <button type="submit" class="btn btn-primary">🚑 Submit Hospital Request</button>
                    </form>
                </div>
            </div>

            <div class="card delay-2">
                <div class="card-header">
                    <h2><span class="card-header-icon">⏳</span> Active Requests</h2>
                </div>
                <div class="card-body">
                    <div id="requests-active" class="list-container" aria-live="polite" aria-busy="true">
                        <div class="content-state is-loading" role="status"><span class="content-state-icon"><span class="state-spinner"></span></span><strong>Loading active requests</strong><p>Refreshing your requests.</p></div>
                    </div>
                </div>
            </div>

            <div class="card delay-3">
                <div class="card-header">
                    <h2><span class="card-header-icon">✅</span> Past Requests</h2>
                </div>
                <div class="card-body">
                    <div id="requests-completed" class="list-container" aria-live="polite" aria-busy="true">
                        <div class="content-state is-loading" role="status"><span class="content-state-icon"><span class="state-spinner"></span></span><strong>Loading past requests</strong><p>Refreshing your requests.</p></div>
                    </div>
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
        // CSRF token for authenticated requests
        const CSRF_TOKEN = '<?php echo htmlspecialchars($csrfToken, ENT_QUOTES); ?>';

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

        function setRequestState(containerId, type, title, detail) {
            const container = document.getElementById(containerId);
            const icon = type === 'loading' ? '<span class="state-spinner"></span>' : (type === 'error' ? '!' : '♡');
            container.innerHTML = `<div class="content-state is-${type}" role="status"><span class="content-state-icon">${icon}</span><strong>${title}</strong><p>${detail}</p></div>`;
        }

        function loadHospitalRequests() {
            fetch('get_requests.php?scope=mine')
                .then(r => {
                    if (!r.ok) throw new Error(`Request refresh failed (${r.status})`);
                    return r.json();
                })
                .then(data => {
                    if (!Array.isArray(data)) throw new Error('Unexpected request response');
                    let activeHtml = '';
                    let completedHtml = '';
                    data.forEach(req => {
                        let badgeClass = req.status==='pending'?'badge-pending':(req.status==='completed'?'badge-completed':'badge-received');
                        let urgentClass = req.is_urgent == 1 ? 'urgent-item' : '';
                        let markReceivedBtn = req.status === 'completed' && req.requester_type === 'hospital' ? `<button class="btn btn-success btn-sm" style="min-height:38px; padding:6px 14px; font-weight:700;" onclick="markReceived(${parseInt(req.id)})">✓ Mark Received</button>` : '';
                        let locBadge = (req.latitude && req.longitude) 
                            ? `<a href="request_details.php?id=${parseInt(req.id)}" target="_blank" class="badge" style="background:#e0f2fe; color:#0369a1; text-decoration:none; margin-left:6px; font-weight:600;" title="${escapeHtml(req.location_address || 'View on Map')}">📍 Map</a>` 
                            : '';

                        let itemHtml = `
                            <div class="list-item ${urgentClass}">
                                <div class="list-item-left">
                                    <div class="blood-badge blood-badge-default">${escapeHtml(req.blood_type)}</div>
                                    <div class="list-item-info">
                                        <h4>${escapeHtml(req.requester_name)} ${req.is_urgent==1?'<span class="badge badge-urgent">URGENT</span>':''}</h4>
                                        <p class="timestamp">Requested: ${escapeHtml(req.created_at)}</p>
                                    </div>
                                </div>
                                <div class="list-item-right">
                                    <span class="units-pill">${escapeHtml(String(req.units))} units</span>
                                    <span class="badge ${badgeClass}">${escapeHtml(req.status)}</span>
                                    ${locBadge}
                                    ${markReceivedBtn}
                                </div>
                            </div>`;
                            
                        if (req.status === 'pending') {
                            activeHtml += itemHtml;
                        } else {
                            completedHtml += itemHtml;
                        }
                    });
                    document.getElementById('requests-active').innerHTML = activeHtml || '<div class="content-state" role="status"><span class="content-state-icon">♡</span><strong>You are all caught up</strong><p>New active requests will appear here.</p></div>';
                    document.getElementById('requests-completed').innerHTML = completedHtml || '<div class="content-state" role="status"><span class="content-state-icon">✓</span><strong>No past requests yet</strong><p>Completed requests will be listed here.</p></div>';
                    document.getElementById('requests-active').setAttribute('aria-busy', 'false');
                    document.getElementById('requests-completed').setAttribute('aria-busy', 'false');
                })
                .catch(error => {
                    console.error('Unable to refresh hospital requests:', error);
                    ['requests-active', 'requests-completed'].forEach(id => {
                        setRequestState(id, 'error', 'Requests are temporarily unavailable', 'We will try again shortly.');
                        document.getElementById(id).setAttribute('aria-busy', 'false');
                    });
                });
        }

        function markReceived(id) {
            openActionConfirm('Confirm receipt of these blood units at your hospital?', () => {
                fetch('update_request_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `id=${id}&status=received&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
                })
                .then(r => r.json())
                .then(res => {
                    if (res.status === 'error' || (res.message && res.message.includes('Error'))) {
                        showRubyAlert(res.message || 'Error acknowledging receipt.', 'Notice', '⚠️');
                    } else {
                        showRubyToast('Receipt of blood units acknowledged!', 'success');
                        loadHospitalRequests();
                    }
                })
                .catch(err => {
                    showRubyAlert('Network error: ' + err, 'Connection Error', '⚠️');
                    loadHospitalRequests();
                });
            });
        }
        window.markHospitalReceived = markReceived;

        loadHospitalRequests();
        // Pause polling when tab is hidden to save server and database load
        document.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'visible') loadHospitalRequests();
        });
        setInterval(function() {
            if (document.visibilityState === 'visible') loadHospitalRequests();
        }, 10000);

        // Leaflet Integration for Hospital Portal (100% Free, No Watermark)
        let hospMap = null;
        let hospMarker = null;
        const DEFAULT_HOSP_POS = [23.0531, 72.5855]; // Default: Ahmedabad Civil Hospital region

        function showHospLocNotice(msg, bg, color) {
            const notice = document.getElementById('hospLocNotice');
            if (notice) {
                notice.style.display = 'block';
                notice.style.background = bg;
                notice.style.color = color;
                notice.innerHTML = msg;
            }
        }

        function setHospLocationFields(lat, lng, address) {
            document.getElementById('hosp_lat').value = lat.toFixed(6);
            document.getElementById('hosp_lng').value = lng.toFixed(6);
            if (address) {
                document.getElementById('hosp_loc_addr').value = address;
            } else {
                document.getElementById('hosp_loc_addr').value = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
            }
        }

        function initHospMap() {
            if (hospMap) return;
            const container = document.getElementById('hospMapContainer');
            if (!container) return;
            if (typeof L === 'undefined') {
                setTimeout(initHospMap, 100);
                return;
            }
            try {
                const loader = document.getElementById('hospMapLoader');
                if (loader) loader.style.display = 'none';

                hospMap = L.map('hospMapContainer', {
                    center: DEFAULT_HOSP_POS,
                    zoom: 13,
                    zoomControl: true
                });

                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap contributors'
                }).addTo(hospMap);

                setTimeout(() => { if (hospMap) hospMap.invalidateSize(); }, 250);
                window.addEventListener('resize', () => { if (hospMap) hospMap.invalidateSize(); });
                window.addEventListener('orientationchange', () => { setTimeout(() => { if (hospMap) hospMap.invalidateSize(); }, 200); });

                const hospIcon = L.divIcon({
                    className: 'custom-hosp-marker',
                    html: '<div style="background:#2563eb; color:white; border-radius:50%; width:34px; height:34px; display:grid; place-items:center; font-size:16px; box-shadow:0 0 14px rgba(37,99,235,0.7); border:2px solid white; cursor:pointer;">🏥</div>',
                    iconSize: [34, 34],
                    iconAnchor: [17, 17]
                });

                hospMarker = L.marker(DEFAULT_HOSP_POS, {
                    icon: hospIcon,
                    draggable: true,
                    title: "Hospital Delivery Spot"
                }).addTo(hospMap);

                setHospLocationFields(DEFAULT_HOSP_POS[0], DEFAULT_HOSP_POS[1], "Hospital Delivery Pin (Drag or search)");

                // Marker Drag Event
                hospMarker.on('dragend', function(e) {
                    const pos = e.target.getLatLng();
                    reverseGeocodeHosp(pos.lat, pos.lng);
                });

                // Map Click Event
                hospMap.on('click', function(e) {
                    const pos = e.latlng;
                    hospMarker.setLatLng(pos);
                    hospMap.panTo(pos);
                    reverseGeocodeHosp(pos.lat, pos.lng);
                });

                // Address Search via OpenStreetMap Nominatim
                const searchInput = document.getElementById('hosp_loc_search');
                if (searchInput) {
                    let searchTimer = null;
                    const searchLoc = function() {
                        const query = searchInput.value.trim();
                        if (!query) return;

                        showHospLocNotice("🔍 Searching address...", "#eff6ff", "#1d4ed8");
                        fetch(`https://nominatim.openstreetmap.org/search?format=json&countrycodes=in&q=${encodeURIComponent(query)}`)
                            .then(r => r.json())
                            .then(data => {
                                if (data && data.length > 0) {
                                    const best = data[0];
                                    const pLat = parseFloat(best.lat);
                                    const pLng = parseFloat(best.lon);
                                    hospMarker.setLatLng([pLat, pLng]);
                                    hospMap.setView([pLat, pLng], 15);
                                    setHospLocationFields(pLat, pLng, best.display_name);
                                    showHospLocNotice("📍 Selected: " + best.display_name.split(',')[0], "#f0fdf4", "#15803d");
                                } else {
                                    showHospLocNotice("⚠️ No matching location found. Please click directly on the map to pin.", "#fff7ed", "#c2410c");
                                }
                            })
                            .catch(err => {
                                console.warn("Search error:", err);
                            });
                    };

                    searchInput.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            searchLoc();
                        }
                    });

                    searchInput.addEventListener('input', function() {
                        clearTimeout(searchTimer);
                        if (searchInput.value.trim().length >= 3) {
                            searchTimer = setTimeout(searchLoc, 800);
                        }
                    });
                }

            } catch (e) {
                console.error("initHospMap error:", e);
                const loader = document.getElementById('hospMapLoader');
                if (loader) loader.innerHTML = '<div style="padding:15px; color:#64748b;">Map preview unavailable.</div>';
            }
        }

        function reverseGeocodeHosp(lat, lng) {
            setHospLocationFields(lat, lng, `Pinned: ${lat.toFixed(5)}, ${lng.toFixed(5)}`);
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}`)
                .then(r => r.json())
                .then(data => {
                    if (data && data.display_name) {
                        setHospLocationFields(lat, lng, data.display_name);
                        showHospLocNotice("📍 Pinned: " + data.display_name, "#f0fdf4", "#15803d");
                    }
                })
                .catch(err => {
                    console.warn("Reverse geocode fallback:", err);
                });
        }

        function getHospCurrentLocation() {
            const btn = document.getElementById('btnHospCurrentLoc');
            if (!navigator.geolocation) {
                showHospLocNotice("❌ Browser Geolocation is not supported by this device.", "#fef2f2", "#991b1b");
                return;
            }

            btn.innerText = "⌛ Detecting...";
            btn.disabled = true;

            navigator.geolocation.getCurrentPosition(
                function(position) {
                    btn.innerText = "🎯 Use Current Location";
                    btn.disabled = false;
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    if (hospMap && hospMarker) {
                        hospMarker.setLatLng([lat, lng]);
                        hospMap.setView([lat, lng], 15);
                    }
                    reverseGeocodeHosp(lat, lng);
                    showHospLocNotice("✅ Detected device location.", "#f0fdf4", "#15803d");
                },
                function(err) {
                    btn.innerText = "🎯 Use Current Location";
                    btn.disabled = false;
                    let msg = "Could not obtain location.";
                    if (err.code === 1) msg = "Location permission denied.";
                    else if (err.code === 2) msg = "Position unavailable.";
                    else if (err.code === 3) msg = "Detection timed out.";
                    showHospLocNotice("⚠️ " + msg, "#fff7ed", "#c2410c");
                },
                { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 }
            );
        }

        // Initialize Leaflet map immediately
        document.addEventListener('DOMContentLoaded', function() {
            initHospMap();
        });
        if (document.readyState === 'complete' || document.readyState === 'interactive') {
            initHospMap();
        }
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
