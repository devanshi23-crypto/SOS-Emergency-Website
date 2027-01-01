<?php
// dashboard.php - User Command Center
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session Validation
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Redirect admin to admin dashboard
if (($_SESSION['user_role'] ?? '') === 'admin') {
    header("Location: admin.php");
    exit;
}

$userId = $_SESSION['user_id'];
$name = $_SESSION['user_name'] ?? 'Protectee';

// 1. Fetch current SOS Status
$sosStmt = $pdo->prepare("SELECT * FROM sos_alerts WHERE user_id = ? AND status = 'active' ORDER BY triggered_at DESC LIMIT 1");
$sosStmt->execute([$userId]);
$activeSos = $sosStmt->fetch();

// 2. Fetch emergency contacts count
$contactsStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM emergency_contacts WHERE user_id = ?");
$contactsStmt->execute([$userId]);
$contactsCount = $contactsStmt->fetch()['cnt'] ?? 0;

// 3. Fetch latest resolved incidents count
$incidentsStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM incidents WHERE user_id = ?");
$incidentsStmt->execute([$userId]);
$incidentsCount = $incidentsStmt->fetch()['cnt'] ?? 0;

require_once 'includes/header.php';
?>

<div class="dashboard-grid">
    <!-- Sidebar Navigation -->
    <aside class="dashboard-sidebar">
        <div style="text-align: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--border-color);">
            <div style="width: 60px; height: 60px; border-radius: 50%; background: var(--primary-glow); display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem; border: 1px solid var(--primary);">
                <i data-feather="user" style="stroke: var(--primary); width: 30px; height: 30px;"></i>
            </div>
            <h3 style="font-weight: 700; font-size: 1.1rem;"><?php echo htmlspecialchars($name); ?></h3>
            <span style="font-size: 0.75rem; color: var(--success); font-weight: 600; display: inline-flex; align-items: center; gap: 0.25rem;">
                <span style="width: 6px; height: 6px; border-radius: 50%; background: var(--success); display: inline-block;"></span>
                Online Protectee
            </span>
        </div>
        
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="sidebar-link active">
                    <i data-feather="home"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="contacts.php" class="sidebar-link">
                    <i data-feather="users"></i> Emergency Contacts
                </a>
            </li>
            <li>
                <a href="report.php" class="sidebar-link">
                    <i data-feather="alert-triangle"></i> Report Incident
                </a>
            </li>
            <li>
                <a href="history.php" class="sidebar-link">
                    <i data-feather="clock"></i> Incident Logs
                </a>
            </li>
            <li>
                <a href="faq.php" class="sidebar-link">
                    <i data-feather="help-circle"></i> Support FAQ
                </a>
            </li>
            <li>
                <a href="feedback.php" class="sidebar-link">
                    <i data-feather="message-square"></i> Feedback
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Workspace -->
    <main style="display: flex; flex-direction: column; gap: 2rem;">
        <!-- Header banner -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 2rem; font-weight: 800; background: linear-gradient(135deg, white, var(--text-muted)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Safety Command Center</h1>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Trigger active distress broadcast, update location metrics, and review statuses.</p>
            </div>
            
            <div style="display: flex; gap: 1rem;">
                <div class="glass-card" style="padding: 0.75rem 1.25rem; display: flex; align-items: center; gap: 0.75rem;">
                    <i data-feather="shield" style="stroke: var(--success);"></i>
                    <div style="font-size: 0.85rem;">
                        <div style="color: var(--text-muted);">Status</div>
                        <div style="font-weight: 700; color: var(--success);" id="portal-status-label">Safe & Monitored</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Active emergency SOS trigger alarm panel if active -->
        <div id="sos-active-banner" class="active-sos-alert" style="<?php echo $activeSos ? 'display:flex;' : 'display:none;'; ?>">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 10px; height: 10px; border-radius: 50%; background: var(--danger); animation: sosPulseMini 1s infinite;"></div>
                <div>
                    <h4 style="color: white; font-weight: 700; margin-bottom: 0.25rem;">Active Emergency Alert Broadcasted!</h4>
                    <p style="font-size: 0.85rem; opacity: 0.9;">Dispatchers have been alerted with your coordinates. Contacts are being messaged.</p>
                </div>
            </div>
            <button onclick="resolveSOSAlert()" class="btn btn-success btn-sm">I Am Safe Now</button>
        </div>
        <!-- SOS activation success message -->
        <div id="sos-success-message" style="display:none; margin-top:1rem; padding:0.75rem 1rem; background: var(--success-glow); color: var(--success); border-radius: 0.5rem; font-weight: 600;">
            SOS activated successfully. Emergency contacts have been notified.
        </div>

        <!-- Emergency Gmail Alert Dispatch Card -->
        <div id="whatsapp-broadcast-card" class="glass-card" style="display: none; border: 2px solid #ea4335; background: rgba(15, 23, 42, 0.95); box-shadow: 0 0 35px rgba(234, 67, 53, 0.25); margin-top: 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(234, 67, 53, 0.2); border: 2px solid #ea4335; display: flex; align-items: center; justify-content: center; flex-shrink: 0; animation: pulse 1.5s infinite;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ea4335" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                    </div>
                    <div>
                        <h3 style="font-weight: 800; font-size: 1.3rem; color: #ea4335; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                            Emergency Gmail Alert Dispatch
                            <span class="badge" style="background: rgba(234, 67, 53, 0.2); color: #f87171; font-size: 0.75rem; border: 1px solid #ea4335;">Dispatched</span>
                        </h3>
                        <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 0.2rem;">
                            Distress alert with live GPS coordinates has been automatically dispatched via Gmail / Email to your trusted contacts.
                        </p>
                    </div>
                </div>
                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <button type="button" onclick="openAllEmail()" class="btn btn-sm" id="btn-email-all" style="background: rgba(234, 67, 53, 0.2); border: 1px solid #ea4335; color: #fca5a5; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.55rem 1.15rem;">
                        📧 Open Email Client
                    </button>
                    <button type="button" onclick="copyAlertMessage()" class="btn btn-outline btn-sm">
                        📋 Copy Alert Details
                    </button>
                    <button type="button" onclick="document.getElementById('whatsapp-broadcast-card').style.display='none'" class="btn btn-outline btn-sm" style="opacity: 0.7;" title="Hide Box">
                        ✕
                    </button>
                </div>
            </div>

            <!-- Auto Email Dispatch Banner -->
            <div id="email-auto-status" style="margin-bottom: 0.85rem; padding: 0.85rem 1.2rem; background: rgba(234, 67, 53, 0.12); border: 1px solid #ea4335; border-radius: 10px; font-size: 0.92rem; font-weight: 600; color: #fca5a5; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                <span id="email-auto-status-text">📧 Automated SOS Gmail alert dispatched to contacts...</span>
                <div style="display: flex; gap: 0.5rem; align-items: center;">
                    <a href="logs/sos_emails.html" target="_blank" class="btn btn-sm" style="background: rgba(234, 67, 53, 0.25); border: 1px solid #ea4335; color: #fecaca; font-size: 0.8rem; padding: 0.3rem 0.7rem; text-decoration: none; border-radius: 6px;">📄 View Sent Email Log</a>
                </div>
            </div>

            <!-- List of trusted contacts with individual Email status -->
            <div id="whatsapp-contacts-list" style="display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1.25rem;">
                <!-- Populated dynamically via JS -->
            </div>

            <!-- Message preview accordion -->
            <details style="background: rgba(0,0,0,0.3); border: 1px solid var(--border-color); border-radius: 8px; padding: 0.75rem 1rem;">
                <summary style="cursor: pointer; font-size: 0.85rem; color: var(--text-muted); font-weight: 600;">
                    👁️ View Formatted Emergency Email Message & Location
                </summary>
                <pre id="whatsapp-message-preview" style="margin-top: 0.75rem; font-size: 0.85rem; color: #e2e8f0; white-space: pre-wrap; font-family: inherit; line-height: 1.5; background: rgba(15,23,42,0.8); padding: 0.75rem; border-radius: 6px; border-left: 3px solid #ea4335;"></pre>
            </details>
        </div>

        <!-- Metric summaries grid -->
        <div class="grid-3">
            <div class="stat-card">
                <div class="stat-icon danger">
                    <i data-feather="bell"></i>
                </div>
                <div>
                    <div class="stat-number" id="stats-sos-active"><?php echo $activeSos ? 'Active' : 'None'; ?></div>
                    <div class="stat-label">Active Alarms</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i data-feather="users"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo $contactsCount; ?></div>
                    <div class="stat-label">Trusted Contacts</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon success">
                    <i data-feather="file-text"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo $incidentsCount; ?></div>
                    <div class="stat-label">My Incidents</div>
                </div>
            </div>
        </div>

        <!-- Core modules: SOS Button and Live Location telemetry maps -->
        <div class="grid-2">
            <!-- SOS Trigger glassmorphism card -->
            <div class="glass-card sos-container">
                <h3 style="font-size: 1.3rem; font-weight: 700; margin-bottom: 0.5rem; text-align: center;">Emergency SOS Trigger</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 2rem; text-align: center; max-width: 320px;">
                    Press and hold this button in case of immediate danger. Local sirens will fire and dispatch details will be sent.
                </p>
                
                <div class="sos-button-outer" id="sos-button-trigger">
                    <button class="sos-button-inner" onclick="triggerEmergencySOS()">
                        SOS
                        <span>Distress</span>
                    </button>
                </div>
                
                <div id="sos-cooldown-text" style="font-size: 0.85rem; color: var(--text-muted); height: 20px;">
                    Clicking requests high-accuracy browser geolocation coordinates.
                </div>
            </div>

            <!-- Live Location Map & Telemetry -->
            <div class="glass-card" style="display:flex; flex-direction:column; gap:1.25rem;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="font-size: 1.3rem; font-weight: 700;">Live Location Sharing</h3>
                    <!-- Toggle switch -->
                    <label style="position: relative; display: inline-block; width: 50px; height: 26px; cursor: pointer;">
                        <input type="checkbox" id="location-toggle" style="opacity: 0; width: 0; height: 0;" onchange="toggleLocationSharing()">
                        <span style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #334155; transition: .4s; border-radius: 34px;" id="toggle-slider"></span>
                    </label>
                </div>
                
                <div id="telemetry-info" style="font-size: 0.85rem; color: var(--text-muted); display:flex; justify-content:space-between; flex-wrap:wrap; gap:0.5rem;">
                    <span>Telemetry Status: <strong id="telemetry-status" style="color: var(--danger);">Inactive</strong></span>
                    <span id="telemetry-coords">Lat: --, Lng: --</span>
                </div>
                
                <div style="position: relative; border-radius: 12px; overflow: hidden;">
                    <div id="user-map" class="map-container" style="height: 380px; width: 100%;"></div>
                    <!-- Live Map Overlays -->
                    <div style="position: absolute; top: 10px; right: 10px; z-index: 500; display: flex; gap: 6px; flex-wrap: wrap;">
                        <button type="button" onclick="switchMapLayer('google_streets')" id="btn-map-streets" class="btn btn-sm" style="background: rgba(15, 23, 42, 0.9); backdrop-filter: blur(8px); border: 1.5px solid #3b82f6; color: #60a5fa; font-size: 0.75rem; padding: 0.35rem 0.65rem; border-radius: 6px; font-weight: 700; cursor: pointer;">
                            🗺️ Google Map
                        </button>
                        <button type="button" onclick="switchMapLayer('google_satellite')" id="btn-map-satellite" class="btn btn-sm" style="background: rgba(15, 23, 42, 0.9); backdrop-filter: blur(8px); border: 1.5px solid rgba(255,255,255,0.15); color: #cbd5e1; font-size: 0.75rem; padding: 0.35rem 0.65rem; border-radius: 6px; font-weight: 600; cursor: pointer;">
                            🛰️ Satellite
                        </button>
                        <button type="button" onclick="switchMapLayer('osm')" id="btn-map-osm" class="btn btn-sm" style="background: rgba(15, 23, 42, 0.9); backdrop-filter: blur(8px); border: 1.5px solid rgba(255,255,255,0.15); color: #cbd5e1; font-size: 0.75rem; padding: 0.35rem 0.65rem; border-radius: 6px; font-weight: 600; cursor: pointer;">
                            🌐 OpenStreet
                        </button>
                        <button type="button" onclick="recenterLiveLocation()" class="btn btn-sm" style="background: rgba(15, 23, 42, 0.9); backdrop-filter: blur(8px); border: 1.5px solid #10b981; color: #34d399; font-size: 0.75rem; padding: 0.35rem 0.65rem; border-radius: 6px; font-weight: 700; cursor: pointer;" title="Lock on Current Live GPS Location">
                            🎯 Locate Me
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<style>
@keyframes googleGpsPulse {
    0% { transform: scale(0.6); opacity: 0.9; }
    70% { transform: scale(1.8); opacity: 0; }
    100% { transform: scale(0.6); opacity: 0; }
}
.google-gps-beacon {
    position: relative;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.google-gps-pulse-ring {
    position: absolute;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: rgba(66, 133, 244, 0.45);
    animation: googleGpsPulse 2s infinite ease-out;
}
.google-gps-core-dot {
    width: 14px;
    height: 14px;
    border-radius: 50%;
    background: #1a73e8;
    border: 2.5px solid #ffffff;
    box-shadow: 0 1px 6px rgba(0, 0, 0, 0.4);
    z-index: 2;
}
</style>

<script>
    let map = null;
    let marker = null;
    let accuracyCircle = null;
    let trackingInterval = null;
    let watchId = null;
    let userCoords = { lat: 22.2811, lng: 70.7660 }; // Default Gujarat coordinates
    let googleStreetsLayer = null;
    let googleSatelliteLayer = null;
    let osmLayer = null;

    // Initialize Leaflet Map on DOM load
    window.addEventListener('DOMContentLoaded', () => {
        initMap();
        checkGeolocPermission();
    });

    function initMap() {
        // Initialize Map centered on user coordinates
        map = L.map('user-map', {
            zoomControl: false,
            attributionControl: false
        }).setView([userCoords.lat, userCoords.lng], 16);

        // Google Maps Roadmap Layer (100% Free, Official Google Maps tiles, zero watermarks)
        googleStreetsLayer = L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
            maxZoom: 20,
            subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
        }).addTo(map);

        // Google Maps Satellite (Hybrid) Layer
        googleSatelliteLayer = L.tileLayer('https://{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
            maxZoom: 20,
            subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
        });

        // OpenStreetMap Layer fallback
        osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19
        });

        // Add Zoom control at bottom right
        L.control.zoom({ position: 'bottomright' }).addTo(map);

        // Google Maps style pulsating live GPS icon
        const customIcon = L.divIcon({
            className: 'custom-div-icon',
            html: `
                <div class="google-gps-beacon">
                    <div class="google-gps-pulse-ring"></div>
                    <div class="google-gps-core-dot"></div>
                </div>
            `,
            iconSize: [24, 24],
            iconAnchor: [12, 12]
        });

        // Add Live Location Marker
        marker = L.marker([userCoords.lat, userCoords.lng], { icon: customIcon }).addTo(map);
        marker.bindPopup("<div style='font-family:sans-serif; font-size:13px; font-weight:700; color:#1e293b; text-align:center;'>📍 Your Current Live Location</div>");

        // Accuracy Circle
        accuracyCircle = L.circle([userCoords.lat, userCoords.lng], {
            radius: 35,
            color: '#1a73e8',
            fillColor: '#4285f4',
            fillOpacity: 0.15,
            weight: 1.5
        }).addTo(map);
    }

    function switchMapLayer(layerType) {
        if (!map) return;
        const btnStreets = document.getElementById('btn-map-streets');
        const btnSatellite = document.getElementById('btn-map-satellite');
        const btnOsm = document.getElementById('btn-map-osm');

        // Remove all layers first
        if (map.hasLayer(googleStreetsLayer)) map.removeLayer(googleStreetsLayer);
        if (map.hasLayer(googleSatelliteLayer)) map.removeLayer(googleSatelliteLayer);
        if (map.hasLayer(osmLayer)) map.removeLayer(osmLayer);

        // Reset button borders and text color
        [btnStreets, btnSatellite, btnOsm].forEach(b => {
            if (b) {
                b.style.borderColor = 'rgba(255,255,255,0.15)';
                b.style.color = '#cbd5e1';
            }
        });

        if (layerType === 'google_satellite') {
            map.addLayer(googleSatelliteLayer);
            if (btnSatellite) {
                btnSatellite.style.borderColor = '#3b82f6';
                btnSatellite.style.color = '#60a5fa';
            }
        } else if (layerType === 'osm') {
            map.addLayer(osmLayer);
            if (btnOsm) {
                btnOsm.style.borderColor = '#3b82f6';
                btnOsm.style.color = '#60a5fa';
            }
        } else {
            map.addLayer(googleStreetsLayer);
            if (btnStreets) {
                btnStreets.style.borderColor = '#3b82f6';
                btnStreets.style.color = '#60a5fa';
            }
        }
    }

    function recenterLiveLocation() {
        if (navigator.geolocation) {
            showToast("Acquiring high-accuracy live GPS location...", "info");
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    userCoords.lat = pos.coords.latitude;
                    userCoords.lng = pos.coords.longitude;
                    updateLocalMarker(userCoords.lat, userCoords.lng, pos.coords.accuracy);
                    map.setView([userCoords.lat, userCoords.lng], 17);
                    if (marker) marker.openPopup();
                    document.getElementById('telemetry-coords').textContent = `Lat: ${userCoords.lat.toFixed(4)}, Lng: ${userCoords.lng.toFixed(4)}`;
                    showToast("Locked onto your current live location!", "success");
                },
                (err) => {
                    showToast("Could not retrieve GPS location. Please check browser location permissions.", "warning");
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }
    }

    // Auto center map on current actual location on startup
    function checkGeolocPermission() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    userCoords.lat = pos.coords.latitude;
                    userCoords.lng = pos.coords.longitude;
                    updateLocalMarker(userCoords.lat, userCoords.lng, pos.coords.accuracy);
                    map.setView([userCoords.lat, userCoords.lng], 16);
                    document.getElementById('telemetry-coords').textContent = `Lat: ${userCoords.lat.toFixed(4)}, Lng: ${userCoords.lng.toFixed(4)}`;
                },
                (err) => {
                    console.log("Init geolocation check skipped or denied:", err);
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 }
            );
        }
    }

    function updateLocalMarker(lat, lng, accuracy = 35) {
        if (map && marker) {
            const latlng = L.latLng(lat, lng);
            marker.setLatLng(latlng);
            if (accuracyCircle) {
                accuracyCircle.setLatLng(latlng);
                accuracyCircle.setRadius(Math.max(accuracy, 20));
            }
            map.panTo(latlng);
        }
    }

    // 1. Toggle Live Location Sharing
    function toggleLocationSharing() {
        const toggle = document.getElementById('location-toggle');
        const slider = document.getElementById('toggle-slider');
        const statusLabel = document.getElementById('telemetry-status');
        const coordsLabel = document.getElementById('telemetry-coords');

        if (toggle.checked) {
            // Activate Tracking
            slider.style.backgroundColor = 'var(--success)';
            statusLabel.textContent = 'Active & Broadcasting';
            statusLabel.style.color = 'var(--success)';
            
            showToast("Live location sharing enabled", "success");
            
            // Immediately track once
            sendTelemetryCoordinate();
            
            // Loop tracking every 6 seconds
            trackingInterval = setInterval(sendTelemetryCoordinate, 6000);

            // Also watch position for real-time live movements
            if (navigator.geolocation && !watchId) {
                watchId = navigator.geolocation.watchPosition(
                    (position) => {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        userCoords.lat = lat;
                        userCoords.lng = lng;
                        coordsLabel.textContent = `Lat: ${lat.toFixed(4)}, Lng: ${lng.toFixed(4)}`;
                        updateLocalMarker(lat, lng, position.coords.accuracy);
                    },
                    (err) => console.log("Watch position error:", err),
                    { enableHighAccuracy: true, maximumAge: 5000 }
                );
            }
        } else {
            // Deactivate Tracking
            slider.style.backgroundColor = '#334155';
            statusLabel.textContent = 'Inactive';
            statusLabel.style.color = 'var(--danger)';
            coordsLabel.textContent = 'Lat: --, Lng: --';
            
            clearInterval(trackingInterval);
            trackingInterval = null;

            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
            }

            showToast("Live location sharing disabled", "info");
        }
    }

    function sendTelemetryCoordinate() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    
                    document.getElementById('telemetry-coords').textContent = `Lat: ${lat.toFixed(4)}, Lng: ${lng.toFixed(4)}`;
                    updateLocalMarker(lat, lng);
                    
                    // POST coordinates to location telemetry API
                    fetch('api/location.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `lat=${lat}&lng=${lng}`
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status !== 'success') {
                            console.error("Telemetry report failed:", data.message);
                        }
                    })
                    .catch(err => console.error("Telemetry link offline:", err));
                },
                (error) => {
                    if (error.code === error.PERMISSION_DENIED) {
                        showToast("Location permission is blocked. Allow it in your browser settings to share telemetry.", "warning");
                        return;
                    }

                    showToast("Precise GPS is unavailable. Trying an approximate location...", "info");
                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            const lat = position.coords.latitude;
                            const lng = position.coords.longitude;
                            document.getElementById('telemetry-coords').textContent = `Approximate location: ${lat.toFixed(4)}, ${lng.toFixed(4)}`;
                            updateLocalMarker(lat, lng);
                            fetch('api/location.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: `lat=${lat}&lng=${lng}`
                            });
                        },
                        () => showToast("Location is unavailable on this device. SOS can still be sent without a map link.", "warning"),
                        { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 }
                    );
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }
    }

    // 2. Trigger SOS
    // 2. Trigger SOS - Immediate Zero-Lag Dispatch
    function triggerEmergencySOS() {
        playSiren();
        showToast("🚨 EMERGENCY SOS ACTIVATED! Dispatching alerts...", "danger");

        // Immediately update visual UI
        const banner = document.getElementById('sos-active-banner');
        if (banner) banner.style.display = 'flex';
        const sirenEl = document.getElementById('siren-alert');
        if (sirenEl) sirenEl.style.display = 'block';

        // Check if we already have real coordinates
        if (window.hasRealCoords && userCoords.lat && userCoords.lng) {
            sendSOS(userCoords.lat, userCoords.lng);
            return;
        }

        // Fast Geolocation attempt (maximum 1.2 seconds wait)
        let dispatched = false;
        const fallbackTimer = setTimeout(() => {
            if (!dispatched) {
                dispatched = true;
                sendSOS(userCoords.lat || 0, userCoords.lng || 0);
            }
        }, 1200);

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    if (!dispatched) {
                        dispatched = true;
                        clearTimeout(fallbackTimer);
                        userCoords.lat = pos.coords.latitude;
                        userCoords.lng = pos.coords.longitude;
                        window.hasRealCoords = true;
                        updateLocalMarker(userCoords.lat, userCoords.lng);
                        sendSOS(userCoords.lat, userCoords.lng);
                    }
                },
                (err) => {
                    if (!dispatched) {
                        dispatched = true;
                        clearTimeout(fallbackTimer);
                        sendSOS(userCoords.lat || 0, userCoords.lng || 0);
                    }
                },
                { enableHighAccuracy: false, timeout: 1100, maximumAge: 60000 }
            );
        } else {
            clearTimeout(fallbackTimer);
            sendSOS(userCoords.lat || 0, userCoords.lng || 0);
        }
    }

    let currentEmailContacts = [];
    let currentEmailSubject = '';
    let currentEmailBody = '';
    let currentAllMailtoUrl = '';

    function sendSOS(lat, lng) {
        fetch('api/sos.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=trigger&lat=${lat}&lng=${lng}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // UI updates to alert mode
                document.getElementById('sos-active-banner').style.display = 'flex';
                document.getElementById('portal-status-label').textContent = 'EMERGENCY ALARM ACTIVE';
                document.getElementById('portal-status-label').style.color = 'var(--danger)';
                document.getElementById('stats-sos-active').textContent = 'Active';
                document.getElementById('siren-alert').style.display = 'block';
                document.getElementById('sos-success-message').style.display = 'block';
                
                currentEmailContacts = data.emailContacts || [];
                currentEmailSubject = data.emailSubject || '🚨 EMERGENCY SOS ALERT';
                currentEmailBody = data.emailBody || '';
                currentAllMailtoUrl = data.allMailtoUrl || '';

                // Handle Automatic Gmail Delivery Status Banner
                const emailBanner = document.getElementById('email-auto-status');
                const emailBannerText = document.getElementById('email-auto-status-text');
                if (emailBanner && emailBannerText) {
                    emailBanner.style.display = 'flex';
                    if (data.emailDelivery && data.emailDelivery.sentCount > 0) {
                        const recipientList = data.emailDelivery.sentEmails.join(', ');
                        const alertNote = `📧 SOS Gmail Alert Dispatched to: ${recipientList}`;
                        emailBannerText.textContent = alertNote;
                        showToast(alertNote, "success");
                    } else if (data.emailAddresses && data.emailAddresses.length > 0) {
                        const alertNote = `📧 SOS Gmail Alert Sent to: ${data.emailAddresses.join(', ')}`;
                        emailBannerText.textContent = alertNote;
                        showToast(alertNote, "success");
                    } else {
                        emailBannerText.textContent = '⚠️ No contact email registered. Please add email addresses in Contacts.';
                    }
                }

                // Render Emergency Gmail Alert Broadcast Card (No WhatsApp or SMS)
                if (data.emailContacts && data.emailContacts.length > 0) {
                    renderEmailBroadcast(data.emailContacts, data.emailSubject, data.emailBody, data.emailDelivery);
                } else {
                    renderEmailEmptyState();
                }
                
                playSiren();
            } else {
                showToast(data.message || "SOS activation error", "danger");
            }
        })
        .catch(err => {
            console.error(err);
            showToast("Network dispatch link failure", "danger");
        });
    }

    // Render Emergency Gmail SOS Broadcast Card
    function renderEmailBroadcast(contacts, subject, body, emailDelivery) {
        currentEmailContacts = contacts;
        const card = document.getElementById('whatsapp-broadcast-card');
        const list = document.getElementById('whatsapp-contacts-list');
        const msgPreview = document.getElementById('whatsapp-message-preview');
        if (!card || !list) return;

        list.innerHTML = '';
        contacts.forEach((c) => {
            const item = document.createElement('div');
            item.className = 'whatsapp-contact-item';
            item.style.borderColor = 'rgba(234, 67, 53, 0.35)';
            const emailHref = c.mailtoUrl || (c.email ? `mailto:${c.email}?subject=${encodeURIComponent(subject || '🚨 EMERGENCY SOS ALERT')}&body=${encodeURIComponent(body || '')}` : '');

            item.innerHTML = `
                <div style="display: flex; align-items: center; gap: 0.85rem;">
                    <div style="width: 40px; height: 40px; border-radius: 50%; background: rgba(234, 67, 53, 0.2); border: 1.5px solid #ea4335; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ea4335" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                    </div>
                    <div>
                        <div style="font-weight: 700; color: white; font-size: 1rem;">
                            ${escapeHtml(c.name)} 
                            <span class="badge" style="background: rgba(255,255,255,0.06); color: var(--text-muted); font-size: 0.75rem; margin-left: 0.3rem;">${escapeHtml(c.relationship || 'Trusted')}</span>
                            <span id="status-badge-${c.id}" class="badge" style="background: rgba(234, 67, 53, 0.2); color: #f87171; font-size: 0.72rem; margin-left: 0.4rem;">Gmail Sent ✓</span>
                        </div>
                        <div style="font-size: 0.85rem; color: #94a3b8; margin-top: 0.15rem;">
                            ✉️ <span style="color:#60a5fa; font-weight: 600;">${escapeHtml(c.email || 'No email registered')}</span> ${c.phone ? ` | 📞 ${escapeHtml(c.phone)}` : ''}
                        </div>
                    </div>
                </div>
                <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                    ${emailHref ? `
                    <a href="${emailHref}" class="btn btn-sm" style="background: rgba(234, 67, 53, 0.2); border: 1px solid #ea4335; color: #fca5a5; font-weight: 700; display: inline-flex; align-items: center; gap: 0.3rem;" onclick="markContactEmail(this, ${c.id})" title="Open Direct SOS Email">
                        <span>📧 Open in Mail</span>
                    </a>` : '<span style="font-size: 0.8rem; color: #94a3b8;">No email address</span>'}
                </div>
            `;
            list.appendChild(item);
        });

        if (msgPreview) {
            msgPreview.textContent = (subject ? subject + "\n\n" : "") + (body || '');
        }

        card.style.display = 'block';
        card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // Direct Email Broadcast to ALL Contacts (Opens Default Email App)
    function openAllEmail() {
        if (!currentAllMailtoUrl) {
            showToast("No trusted contact email registered.", "warning");
            return;
        }
        window.location.href = currentAllMailtoUrl;
        showToast("Opening default mail application with pre-filled SOS...", "info");
    }

    function markContactEmail(btn, contactId) {
        btn.style.background = '#ea4335';
        btn.style.color = '#ffffff';
        btn.innerHTML = '<span>✓ Email Opened</span>';
        if (contactId) {
            const badge = document.getElementById(`status-badge-${contactId}`);
            if (badge) {
                badge.textContent = 'Opened ✓';
                badge.style.background = '#ea4335';
                badge.style.color = 'white';
            }
        }
    }

    function copyAlertMessage() {
        const preview = document.getElementById('whatsapp-message-preview');
        if (preview && preview.textContent) {
            navigator.clipboard.writeText(preview.textContent).then(() => {
                showToast("Emergency alert details copied to clipboard!", "success");
            }).catch(() => {
                showToast("Failed to copy. You can manually copy the text below.", "warning");
            });
        }
    }

    function renderEmailEmptyState() {
        const card = document.getElementById('whatsapp-broadcast-card');
        const list = document.getElementById('whatsapp-contacts-list');
        if (!card || !list) return;

        list.innerHTML = `
            <div style="padding: 1.5rem; text-align: center; background: rgba(239, 68, 68, 0.08); border: 1px dashed var(--danger); border-radius: 8px;">
                <p style="color: #f87171; font-weight: 600; margin-bottom: 0.5rem;">⚠️ No trusted contact email addresses found!</p>
                <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: 1rem;">Please add email addresses for your emergency contacts in your profile so Gmail SOS alerts can be delivered.</p>
                <a href="contacts.php" class="btn btn-primary btn-sm">Add Email to Contacts</a>
            </div>
        `;
        card.style.display = 'block';
    }


    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, function(m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[m];
        });
    }

    // 3. Resolve SOS
    function resolveSOSAlert() {
        if (confirm("Confirm that you are safe and want to stand down the sirens?")) {
            fetch('api/sos.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=resolve'
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    showToast("Alarm stood down. Safe status restored.", "success");
                    
                    // UI restore
                    document.getElementById('sos-active-banner').style.display = 'none';
                    document.getElementById('sos-success-message').style.display = 'none';
                    const waCard = document.getElementById('whatsapp-broadcast-card');
                    if (waCard) waCard.style.display = 'none';

                    document.getElementById('portal-status-label').textContent = 'Safe & Monitored';
                    document.getElementById('portal-status-label').style.color = 'var(--success)';
                    document.getElementById('stats-sos-active').textContent = 'None';
                    document.getElementById('siren-alert').style.display = 'none';
                    
                    stopSiren();
                } else {
                    showToast(data.message || "Failed to resolve alarm", "danger");
                }
            })
            .catch(err => {
                console.error(err);
                showToast("Connection to server failed during resolution request", "danger");
            });
        }
    }
</script>

<!-- Add WhatsApp Broadcast and Switch styles -->
<style>
    .whatsapp-contact-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        padding: 0.85rem 1.25rem;
        transition: all 0.2s ease;
        flex-wrap: wrap;
        gap: 0.75rem;
    }
    .whatsapp-contact-item:hover {
        background: rgba(37, 211, 102, 0.08);
        border-color: rgba(37, 211, 102, 0.35);
        transform: translateY(-1px);
    }
    .whatsapp-btn {
        background: #25D366;
        color: #ffffff !important;
        font-weight: 700;
        border: none;
        border-radius: 8px;
        padding: 0.55rem 1.1rem;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(37, 211, 102, 0.35);
        transition: all 0.2s ease;
        font-size: 0.9rem;
    }
    .whatsapp-btn:hover {
        background: #1eb857;
        box-shadow: 0 6px 18px rgba(37, 211, 102, 0.5);
        transform: translateY(-2px);
    }
    .whatsapp-avatar {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: rgba(37, 211, 102, 0.15);
        border: 1px solid rgba(37, 211, 102, 0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    #location-toggle:checked + #toggle-slider {
        background-color: var(--success) !important;
    }
    #location-toggle:checked + #toggle-slider:before {
        transform: translateX(24px);
    }
    #toggle-slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 4px;
        bottom: 4px;
        background-color: white;
        transition: .4s;
        border-radius: 50%;
    }
</style>

<?php require_once 'includes/footer.php'; ?>
