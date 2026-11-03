<?php
require_once 'session_check.php';
requireLogin(['user', 'hospital', 'bank']);
$currentUser = getCurrentUser();
require_once 'db.php';
require_once 'config.php';

$requestId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($requestId <= 0) {
    die("Invalid request ID.");
}

$stmt = $db->prepare("
    SELECT r.*, 
           u.name as requester_user_name, u.email as requester_email,
           c.name as center_name, c.city as center_city, c.address as center_address, c.phone as center_phone
    FROM requests r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN users c ON r.center_id = c.id
    WHERE r.id = ?
");
$stmt->bind_param("i", $requestId);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    die("Blood request not found.");
}

$req = $res->fetch_assoc();

// Determine return link
$backUrl = 'index.html';
if ($currentUser['role'] === 'user') $backUrl = 'user.php';
elseif ($currentUser['role'] === 'hospital') $backUrl = 'hospital.php';
elseif ($currentUser['role'] === 'bank') $backUrl = 'bank.php';

// Strict Authorization Guard: Only the requester or assigned blood bank can view location and contact details
$isAuthorized = (
    (int)$currentUser['id'] === (int)$req['user_id'] || 
    (int)$currentUser['id'] === (int)$req['center_id']
);
if (!$isAuthorized) {
    die("Access denied: You are not authorized to view this request's emergency details.");
}

$hasCoordinates = ($req['latitude'] !== null && $req['longitude'] !== null && is_numeric($req['latitude']) && is_numeric($req['longitude']));
$lat = $hasCoordinates ? (float)$req['latitude'] : null;
$lng = $hasCoordinates ? (float)$req['longitude'] : null;
$directionsUrl = $hasCoordinates ? "https://www.google.com/maps/dir/?api=1&destination={$lat},{$lng}" : "#";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Request #<?php echo $req['id']; ?> Location — BloodSync</title>
    <link rel="stylesheet" href="style.css?v=20261101-ruby-glass-v2">
    <link rel="stylesheet" href="ruby-glass.css?v=8">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1.4fr;
            gap: 24px;
            margin-top: 24px;
        }
        .details-grid .card-body {
            max-height: none;
            overflow: visible;
        }
        @media (max-width: 900px) {
            .details-grid {
                grid-template-columns: 1fr;
            }
        }
        .map-container {
            width: 100%;
            height: 380px;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            overflow: hidden;
            background: #f5f1eb;
            position: relative;
        }
        .map-error-banner {
            display: none;
            background: var(--danger-bg);
            color: var(--danger);
            border: 1px solid var(--danger-border);
            border-radius: var(--radius-sm);
            padding: 12px 16px;
            font-size: 0.9rem;
            margin-bottom: 12px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table tr td {
            padding: 10px 0;
            border-bottom: 1px solid var(--border);
            font-size: 0.95rem;
        }
        .meta-table tr:last-child td {
            border-bottom: none;
        }
        .meta-table td:first-child {
            color: var(--text-secondary);
            font-weight: 500;
            width: 38%;
        }
        .meta-table td:last-child {
            font-weight: 600;
            color: var(--text);
        }
        .location-fallback {
            border: 1px solid rgba(255, 255, 255, 0.84) !important;
            border-radius: 34px !important;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.76), rgba(255, 255, 255, 0.34)) !important;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.92);
        }
        .request-heading-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 6px;
        }
        .request-heading-row h1 {
            flex: 0 0 auto;
        }
        .request-statuses {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .request-details-page .blood-badge {
            width: auto !important;
            min-width: 44px;
            padding: 0 14px;
            border-radius: 999px !important;
            flex: 0 0 auto;
        }
        @media (max-width: 620px) {
            .details-grid {
                gap: 16px;
            }
            .request-details-page {
                padding: 24px 16px 40px;
            }
            .request-details-navbar .navbar-actions {
                grid-template-columns: minmax(0, 1fr) auto;
                width: 100%;
                overflow: visible;
            }
            .request-details-navbar .navbar-actions .nav-btn {
                width: auto;
                white-space: nowrap;
            }
            .request-details-navbar .navbar-actions .nav-btn:first-child {
                justify-content: center;
                padding-right: 12px !important;
                padding-left: 12px !important;
            }
            .page-header.request-page-header {
                display: block !important;
                padding: 18px !important;
                margin-bottom: 18px;
            }
            .request-heading-row {
                align-items: flex-start;
                flex-direction: column;
                gap: 10px;
            }
            .request-heading-row h1 {
                font-size: 1.65rem;
                line-height: 1.15;
            }
            .request-statuses {
                gap: 6px;
            }
            .request-statuses .badge {
                max-width: 100%;
                white-space: normal;
                line-height: 1.25;
            }
            .request-submitted {
                font-size: 0.88rem !important;
                line-height: 1.5;
            }
            .meta-table tr td {
                padding: 12px 0;
                font-size: 0.88rem;
            }
            .meta-table td:first-child {
                width: 40%;
            }
            .location-fallback {
                border-radius: 28px !important;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar request-details-navbar">
        <a href="index.html" class="navbar-brand">
            <div class="logo">🩸</div>
            BloodSync
        </a>
        <button class="mobile-nav-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false" aria-controls="mainNavActions">
            <span class="mobile-nav-toggle-icon" aria-hidden="true">☰</span>
        </button>
        <div class="navbar-actions" id="mainNavActions">
            <a href="<?php echo htmlspecialchars($backUrl); ?>" class="nav-btn nav-btn-ghost">← Back to Dashboard</a>
            <a href="logout.php" class="nav-btn nav-btn-ghost">Logout</a>
        </div>
    </nav>

    <div class="page-wrapper request-details-page animate-in">
        <div class="page-header request-page-header" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px;">
            <div class="request-heading-group">
                <div class="request-heading-row">
                    <h1 style="margin:0;">Request #<?php echo $req['id']; ?></h1>
                    <div class="request-statuses">
                    <?php if ($req['is_urgent']): ?>
                        <span class="badge badge-urgent">EMERGENCY / URGENT</span>
                    <?php endif; ?>
                    <?php 
                        $statusClass = $req['status'] === 'pending' ? 'badge-pending' : ($req['status'] === 'completed' ? 'badge-completed' : 'badge-received');
                    ?>
                    <span class="badge <?php echo $statusClass; ?>"><?php echo strtoupper($req['status']); ?></span>
                    </div>
                </div>
                <p class="request-submitted" style="margin:0; color:var(--text-muted);">Submitted by <?php echo htmlspecialchars($req['requester_name']); ?> (<?php echo strtoupper($req['requester_type']); ?>) on <?php echo date('M d, Y H:i', strtotime($req['created_at'])); ?></p>
            </div>
        </div>

        <div class="details-grid">
            <!-- LEFT: REQUEST SPECIFICATIONS -->
            <div class="card delay-1">
                <div class="card-header" style="display:flex; align-items:center; justify-content:space-between;">
                    <h2><span class="card-header-icon">📋</span> Request Details</h2>
                    <div class="blood-badge blood-badge-default" style="font-size:1.1rem; width:44px; height:44px;"><?php echo htmlspecialchars($req['blood_type']); ?></div>
                </div>
                <div class="card-body">
                    <table class="meta-table">
                        <tr>
                            <td>Requester</td>
                            <td><?php echo htmlspecialchars($req['requester_name']); ?></td>
                        </tr>
                        <tr>
                            <td>Category</td>
                            <td><span class="badge" style="background:#f1f5f9; color:#475569;"><?php echo strtoupper($req['requester_type']); ?></span></td>
                        </tr>
                        <tr>
                            <td>Blood Group</td>
                            <td><strong style="color:var(--primary); font-size:1.1rem;"><?php echo htmlspecialchars($req['blood_type']); ?></strong></td>
                        </tr>
                        <tr>
                            <td>Units Needed</td>
                            <td><span class="units-pill"><?php echo (int)$req['units']; ?> Units</span></td>
                        </tr>
                        <tr>
                            <td>Phone Contact</td>
                            <td>
                                <?php if (!empty($req['phone'])): ?>
                                    <a href="tel:<?php echo htmlspecialchars($req['phone']); ?>" style="color:var(--text); text-decoration:none;">📞 <?php echo htmlspecialchars($req['phone']); ?></a>
                                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $req['phone']); ?>" target="_blank" style="margin-left:6px; font-size:12px; color:#16a34a; font-weight:bold;">[WhatsApp]</a>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);">Not provided</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td>Assigned Center</td>
                            <td>
                                <strong><?php echo htmlspecialchars($req['center_name'] ?: 'Not Assigned'); ?></strong><br>
                                <span style="font-size:0.85rem; color:var(--text-secondary);"><?php echo htmlspecialchars($req['center_address'] . ' (' . $req['center_city'] . ')'); ?></span>
                            </td>
                        </tr>
                        <tr>
                            <td>Target Location</td>
                            <td>
                                <?php echo htmlspecialchars($req['location_address'] ?: 'Standard Center Fulfillment'); ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- RIGHT: GOOGLE MAPS LOCATION & DIRECTIONS -->
            <div class="card delay-2">
                <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                    <h2><span class="card-header-icon">📍</span> Request Location</h2>
                    <?php if ($hasCoordinates): ?>
                        <a href="<?php echo htmlspecialchars($directionsUrl); ?>" target="_blank" class="btn btn-primary" style="width:auto; padding:8px 16px; font-size:0.85rem; display:inline-flex; align-items:center; gap:6px;">
                            🗺️ Get Directions
                        </a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div id="mapErrorBanner" class="map-error-banner">
                        ⚠️ <strong>Google Maps Notice:</strong> Live map rendering is unavailable (API key not configured or offline). You can still navigate directly using the <strong>Get Directions</strong> button below.
                    </div>

                    <?php if ($hasCoordinates): ?>
                        <div id="requestMap" class="map-container">
                            <div id="mapLoader" style="display:flex; align-items:center; justify-content:center; height:100%; color:var(--text-muted);">
                                Loading Google Map...
                            </div>
                        </div>
                        <div style="margin-top:14px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                            <div style="font-size:0.85rem; color:var(--text-secondary);">
                                <strong>Coordinates:</strong> <code><?php echo number_format($lat, 6); ?>, <?php echo number_format($lng, 6); ?></code><br>
                                <strong>Place:</strong> <?php echo htmlspecialchars($req['location_address'] ?: 'Point on Map'); ?>
                            </div>
                            <a href="<?php echo htmlspecialchars($directionsUrl); ?>" target="_blank" class="btn btn-outline" style="width:auto; padding:8px 14px; font-size:0.85rem;">
                                ↗ Open in Google Maps
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="location-fallback" style="text-align:center; padding:50px 20px;">
                            <div style="font-size:2.5rem; margin-bottom:12px;">📍</div>
                            <h3 style="font-size:1.1rem; margin-bottom:6px;">No Exact Coordinates Attached</h3>
                            <p style="color:var(--text-muted); font-size:0.9rem; max-width:400px; margin:0 auto 16px;">This request was submitted without GPS/map pin. Fulfilled at the designated center: <strong><?php echo htmlspecialchars($req['center_name']); ?></strong> (<?php echo htmlspecialchars($req['center_city']); ?>).</p>
                            <?php if (!empty($req['center_address'])): ?>
                                <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($req['center_name'] . ' ' . $req['center_address'] . ' ' . $req['center_city']); ?>" target="_blank" class="btn btn-outline" style="width:auto;">
                                    🗺️ Search Center Location
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($hasCoordinates): ?>
    <script>
        // Global auth failure handler called automatically by Google Maps JS API if key fails
        window.gm_authFailure = function() {
            console.warn("Google Maps authentication failed. Showing fallback notice.");
            const banner = document.getElementById('mapErrorBanner');
            if (banner) banner.style.display = 'block';
            const loader = document.getElementById('mapLoader');
            if (loader) loader.innerHTML = '<div style="padding:20px; text-align:center; color:#64748b;">Interactive map preview unavailable.<br><small>Direct navigation link remains fully functional.</small></div>';
        };

        let mapInitialized = false;

        function loadLeafletFallback() {
            if (mapInitialized) return;
            try {
                const loader = document.getElementById('mapLoader');
                if (loader) loader.style.display = 'none';
                const mapElement = document.getElementById('requestMap');
                if (!mapElement) return;
                mapElement.style.display = 'block';

                const reqPos = [<?php echo $lat; ?>, <?php echo $lng; ?>];
                const leafletMap = L.map('requestMap').setView(reqPos, 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap'
                }).addTo(leafletMap);

                const bloodIcon = L.divIcon({
                    className: 'custom-leaflet-marker',
                    html: '<div style="background:#dc2626; color:white; border-radius:50%; width:34px; height:34px; display:grid; place-items:center; font-size:16px; box-shadow:0 0 14px rgba(220,38,38,0.7); border:2px solid white;">🩸</div>',
                    iconSize: [34, 34],
                    iconAnchor: [17, 17]
                });

                L.marker(reqPos, { icon: bloodIcon }).addTo(leafletMap)
                    .bindPopup(`<div style="font-family:sans-serif; padding:4px;"><strong style="color:#dc2626;"><?php echo htmlspecialchars($req['blood_type'], ENT_QUOTES, 'UTF-8'); ?> Blood Needed</strong><br><span><?php echo htmlspecialchars($req['requester_name'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo (int)$req['units']; ?> Units</span><br><small style="color:#64748b;"><?php echo htmlspecialchars($req['location_address'] ?: 'Emergency Location', ENT_QUOTES, 'UTF-8'); ?></small></div>`)
                    .openPopup();
                mapInitialized = true;
            } catch(e) {
                console.warn("Leaflet map initialization:", e);
            }
        }

        function initRequestMap() {
            try {
                if (!window.google || !window.google.maps) {
                    throw new Error("Google Maps API library not available");
                }

                const reqPos = { lat: <?php echo $lat; ?>, lng: <?php echo $lng; ?> };
                const mapElement = document.getElementById('requestMap');

                const map = new google.maps.Map(mapElement, {
                    center: reqPos,
                    zoom: 15,
                    mapTypeControl: true,
                    streetViewControl: false,
                    fullscreenControl: true,
                    styles: [
                        { featureType: "poi.medical", elementType: "geometry", stylers: [{ color: "#fee2e2" }] }
                    ]
                });

                const marker = new google.maps.Marker({
                    position: reqPos,
                    map: map,
                    title: <?php echo json_encode("Blood Requirement: " . $req['requester_name']); ?>,
                    animation: google.maps.Animation.DROP
                });

                const infoWindow = new google.maps.InfoWindow({
                    content: `
                        <div style="padding:6px; font-family:sans-serif;">
                            <strong style="color:#dc2626;"><?php echo htmlspecialchars($req['blood_type'], ENT_QUOTES, 'UTF-8'); ?> Blood Needed</strong><br>
                            <span style="font-size:12px; color:#334155;"><?php echo htmlspecialchars($req['requester_name'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo (int)$req['units']; ?> Units</span><br>
                            <span style="font-size:11px; color:#64748b;"><?php echo htmlspecialchars($req['location_address'] ?: 'Emergency Location', ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    `
                });

                marker.addListener('click', () => {
                    infoWindow.open(map, marker);
                });

                // Open info window by default
                infoWindow.open(map, marker);
                mapInitialized = true;

            } catch (err) {
                console.warn("Falling back to OpenStreetMap / Leaflet:", err);
                loadLeafletFallback();
            }
        }

        // Automatic fallback if Google Maps API key is unconfigured or blocked
        setTimeout(() => {
            if (!mapInitialized) {
                loadLeafletFallback();
            }
        }, 1800);
    </script>
    <?php echo renderGoogleMapsScript('initRequestMap'); ?>
    <?php endif; ?>
    <script>
        if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
        window.scrollTo(0, 0);
    </script>
    <script src="mobile-nav.js?v=1" defer></script>
</body>
</html>
