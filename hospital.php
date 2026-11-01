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
    <link rel="stylesheet" href="style.css?v=20261101-ruby-glass-v2">
    <link rel="stylesheet" href="ruby-glass.css?v=8">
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
                        <input type="hidden" name="location_address" id="hosp_loc_addr" value="">
                        <input type="hidden" name="latitude" id="hosp_lat" value="">
                        <input type="hidden" name="longitude" id="hosp_lng" value="">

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
            <div class="logout-icon">!</div>
            <h2 id="actionConfirmTitle">Confirm action</h2>
            <p id="actionConfirmMessage"></p>
            <div class="logout-actions">
                <button type="button" class="logout-cancel" onclick="closeActionConfirm()">Cancel</button>
                <button type="button" class="logout-confirm" onclick="runConfirmedAction()">Confirm</button>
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

        window.alert = function(message) {
            const overlay = document.createElement('div');
            overlay.className = 'app-alert';
            overlay.innerHTML = `<div class="app-alert-dialog"><div class="app-alert-icon">!</div><h2>BloodSync Notice</h2><p></p><button type="button">Got it</button></div>`;
            overlay.querySelector('p').textContent = message;
            overlay.querySelector('button').onclick = () => overlay.remove();
            overlay.onclick = event => { if (event.target === overlay) overlay.remove(); };
            document.body.appendChild(overlay);
            overlay.querySelector('button').focus();
        };

        function openLogoutModal(event) {
            event.preventDefault();
            document.getElementById('logoutModal').classList.add('is-open');
            document.querySelector('.logout-cancel').focus();
        }
        function closeLogoutModal(event) {
            if (event && event.target !== event.currentTarget) return;
            document.getElementById('logoutModal').classList.remove('is-open');
        }
        function confirmLogout() { window.location.href = 'logout.php'; }
        document.addEventListener('keydown', event => { if (event.key === 'Escape') closeLogoutModal(); });
        let pendingAction = null;
        function openActionConfirm(message, action) {
            pendingAction = action;
            document.getElementById('actionConfirmMessage').textContent = message;
            document.getElementById('actionConfirmModal').classList.add('is-open');
            document.querySelector('#actionConfirmModal .logout-cancel').focus();
        }
        function closeActionConfirm(event) {
            if (event && event.target !== event.currentTarget) return;
            pendingAction = null;
            document.getElementById('actionConfirmModal').classList.remove('is-open');
        }
        function runConfirmedAction() {
            const action = pendingAction;
            closeActionConfirm();
            if (action) action();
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
                        let markReceivedBtn = req.status === 'completed' && req.requester_type === 'hospital' ? `<button class="btn btn-success btn-sm" style="margin-left:8px; width:auto; padding:4px 10px; font-size:12px;" onclick="markReceived(${parseInt(req.id)})">✓ Mark Received</button>` : '';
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
                        alert(res.message || 'Error acknowledging receipt.');
                    } else {
                        loadHospitalRequests();
                    }
                })
                .catch(err => {
                    alert('Network error: ' + err);
                    loadHospitalRequests();
                });
            });
        }

        loadHospitalRequests();
        // Pause polling when tab is hidden to save server and database load
        document.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'visible') loadHospitalRequests();
        });
        setInterval(function() {
            if (document.visibilityState === 'visible') loadHospitalRequests();
        }, 10000);

        // Google Maps Integration for Hospital Portal
        let hospMap = null;
        let hospMarker = null;
        const DEFAULT_HOSP_POS = { lat: 23.0531, lng: 72.5855 }; // Default: Ahmedabad Civil Hospital region

        window.gm_authFailure = function() {
            console.warn("Google Maps Authentication Failed on Hospital Portal.");
            showHospLocNotice("⚠️ Google Maps API Key issue. Address can still be entered manually.", "#fef2f2", "#991b1b");
            const loader = document.getElementById('hospMapLoader');
            if (loader) loader.innerHTML = '<div style="padding:15px; color:#64748b;">Map preview unavailable.</div>';
        };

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
            try {
                if (!window.google || !window.google.maps) {
                    throw new Error("Google Maps JS library not loaded");
                }

                const mapDiv = document.getElementById('hospMapContainer');
                hospMap = new google.maps.Map(mapDiv, {
                    center: DEFAULT_HOSP_POS,
                    zoom: 13,
                    mapTypeControl: false,
                    streetViewControl: false,
                    fullscreenControl: false
                });

                hospMarker = new google.maps.Marker({
                    position: DEFAULT_HOSP_POS,
                    map: hospMap,
                    draggable: true,
                    title: "Hospital Delivery Spot",
                    animation: google.maps.Animation.DROP
                });

                setHospLocationFields(DEFAULT_HOSP_POS.lat, DEFAULT_HOSP_POS.lng, "Hospital Default Pin (Drag or search)");

                // Marker Drag Event
                hospMarker.addListener('dragend', function(e) {
                    const pos = e.latLng;
                    reverseGeocodeHosp(pos.lat(), pos.lng());
                });

                // Map Click Event
                hospMap.addListener('click', function(e) {
                    const pos = e.latLng;
                    hospMarker.setPosition(pos);
                    hospMap.panTo(pos);
                    reverseGeocodeHosp(pos.lat(), pos.lng());
                });

                // Places Autocomplete
                const searchInput = document.getElementById('hosp_loc_search');
                if (window.google.maps.places) {
                    const autocomplete = new google.maps.places.Autocomplete(searchInput);
                    autocomplete.bindTo('bounds', hospMap);
                    autocomplete.addListener('place_changed', function() {
                        const place = autocomplete.getPlace();
                        if (!place.geometry || !place.geometry.location) {
                            showHospLocNotice("No location details found for this place.", "#fff7ed", "#c2410c");
                            return;
                        }

                        if (place.geometry.viewport) {
                            hospMap.fitBounds(place.geometry.viewport);
                        } else {
                            hospMap.setCenter(place.geometry.location);
                            hospMap.setZoom(15);
                        }

                        hospMarker.setPosition(place.geometry.location);
                        setHospLocationFields(place.geometry.location.lat(), place.geometry.location.lng(), place.formatted_address || place.name);
                        showHospLocNotice("📍 Hospital location selected: " + (place.name || place.formatted_address), "#f0fdf4", "#15803d");
                    });
                }

            } catch (e) {
                console.error("initHospMap error:", e);
                const loader = document.getElementById('hospMapLoader');
                if (loader) loader.innerHTML = '<div style="padding:15px; color:#64748b;">Google Maps preview unavailable.</div>';
            }
        }

        function reverseGeocodeHosp(lat, lng) {
            setHospLocationFields(lat, lng, `Pinned: ${lat.toFixed(5)}, ${lng.toFixed(5)}`);
            if (window.google && window.google.maps && window.google.maps.Geocoder) {
                const geocoder = new google.maps.Geocoder();
                geocoder.geocode({ location: { lat, lng } }, (results, status) => {
                    if (status === 'OK' && results[0]) {
                        setHospLocationFields(lat, lng, results[0].formatted_address);
                        showHospLocNotice("📍 Pinned: " + results[0].formatted_address, "#f0fdf4", "#15803d");
                    }
                });
            }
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
                    const pos = {
                        lat: position.coords.latitude,
                        lng: position.coords.longitude
                    };

                    if (hospMap && hospMarker) {
                        hospMap.setCenter(pos);
                        hospMap.setZoom(16);
                        hospMarker.setPosition(pos);
                    }
                    reverseGeocodeHosp(pos.lat, pos.lng);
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

        // Safety fallback timer
        setTimeout(() => {
            const loader = document.getElementById('hospMapLoader');
            if (loader && (!window.google || !window.google.maps)) {
                loader.innerHTML = '<div style="padding:15px; color:#64748b;">Google Maps not loaded. Form can still be submitted directly.</div>';
            }
        }, 3500);
    </script>
    <script src="mobile-nav.js?v=1" defer></script>
</body>
</html>
