<?php
// report.php - Incident Reporting Panel
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Redirect admin
if ($_SESSION['user_role'] === 'admin') {
    header("Location: admin.php");
    exit;
}

$userId = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle Incident Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'report') {
    $type = trim($_POST['type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $lat = floatval($_POST['lat'] ?? 0);
    $lng = floatval($_POST['lng'] ?? 0);

    if (empty($type) || empty($description) || $lat === 0.0 || $lng === 0.0) {
        $error = 'Please select incident type, write a description, and select a location on the map.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO incidents (user_id, type, description, latitude, longitude, status) VALUES (?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$userId, $type, $description, $lat, $lng]);
            $success = 'Incident reported successfully. Dispatch team has been notified.';
        } catch (PDOException $e) {
            $error = 'Database error submitting report: ' . $e->getMessage();
        }
    }
}

// Fetch user's reported incidents
try {
    $stmt = $pdo->prepare("SELECT * FROM incidents WHERE user_id = ? ORDER BY reported_at DESC");
    $stmt->execute([$userId]);
    $myIncidents = $stmt->fetchAll();
} catch (PDOException $e) {
    $myIncidents = [];
}

require_once 'includes/header.php';
?>

<div class="dashboard-grid">
    <!-- Sidebar Navigation -->
    <aside class="dashboard-sidebar">
        <div style="text-align: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--border-color);">
            <div style="width: 60px; height: 60px; border-radius: 50%; background: var(--primary-glow); display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem; border: 1px solid var(--primary);">
                <i data-feather="user" style="stroke: var(--primary); width: 30px; height: 30px;"></i>
            </div>
            <h3 style="font-weight: 700; font-size: 1.1rem;"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h3>
            <span style="font-size: 0.75rem; color: var(--success); font-weight: 600; display: inline-flex; align-items: center; gap: 0.25rem;">
                <span style="width: 6px; height: 6px; border-radius: 50%; background: var(--success); display: inline-block;"></span>
                Online Protectee
            </span>
        </div>
        
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="sidebar-link">
                    <i data-feather="home"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="contacts.php" class="sidebar-link">
                    <i data-feather="users"></i> Emergency Contacts
                </a>
            </li>
            <li>
                <a href="report.php" class="sidebar-link active">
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
        <div>
            <h1 style="font-size: 2rem; font-weight: 800; background: linear-gradient(135deg, white, var(--text-muted)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Report Incident</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">File a safety or health hazard report. Map coordinates will lock onto the selected area.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid var(--danger); color: #f87171; padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.9rem;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid var(--success); color: #34d399; padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.9rem;">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <div class="grid-2">
            <!-- Incident Report Form -->
            <div class="glass-card" style="display: flex; flex-direction: column; gap: 1rem;">
                <h3 style="font-size: 1.25rem; font-weight: 700; display: flex; align-items: center; gap: 0.5rem;">
                    <i data-feather="edit-3" style="stroke: var(--primary);"></i> File Incident
                </h3>
                
                <form action="report.php" method="POST" id="incident-form">
                    <input type="hidden" name="action" value="report">
                    <input type="hidden" id="incident-lat" name="lat" value="40.7128">
                    <input type="hidden" id="incident-lng" name="lng" value="-74.0060">
                    
                    <div class="form-group">
                        <label class="form-label" for="type">Incident Type *</label>
                        <select id="type" name="type" class="form-control" required style="background: rgba(15, 23, 42, 0.9); color: white;">
                            <option value="" disabled selected>Select incident category</option>
                            <option value="Medical Emergency">Medical Emergency</option>
                            <option value="Accident / Crash">Accident / Crash</option>
                            <option value="Fire Hazard">Fire Hazard</option>
                            <option value="Theft / Burglary">Theft / Burglary</option>
                            <option value="Harassment / Assault">Harassment / Assault</option>
                            <option value="Suspicious Activity">Suspicious Activity</option>
                            <option value="Road Block / Hazard">Road Block / Hazard</option>
                            <option value="Other Safety Issue">Other Safety Issue</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="description">Detailed Description *</label>
                        <textarea id="description" name="description" class="form-control" rows="4" placeholder="Describe what is happening, approximate severity, and if any support team is needed immediately..." required></textarea>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 0.5rem;">
                        <span class="form-label" style="margin-bottom:0;">Pick Location on Map *</span>
                        <button type="button" class="btn btn-outline btn-sm" onclick="locateUserForIncident()" style="gap:0.25rem;">
                            <i data-feather="map-pin" style="width:12px; height:12px;"></i> Get GPS
                        </button>
                    </div>
                    
                    <div id="incident-map" class="map-container" style="height: 250px;"></div>
                    
                    <p style="font-size:0.75rem; color:var(--text-muted); margin-bottom: 1.5rem; text-align:center;">
                        Selected Coords: <span id="coords-text" style="color:var(--primary); font-weight:600;">40.7128, -74.0060</span>
                    </p>

                    <button type="submit" class="btn btn-danger" style="width: 100%;">
                        Submit Incident Dispatch
                    </button>
                </form>
            </div>

            <!-- List User's Submitted Incidents -->
            <div style="display:flex; flex-direction:column; gap:1.25rem;">
                <h3 style="font-size: 1.25rem; font-weight: 700;">My Reported Logs (<?php echo count($myIncidents); ?>)</h3>
                
                <div style="display: flex; flex-direction: column; gap: 1rem; max-height: 580px; overflow-y: auto; padding-right: 0.5rem;">
                    <?php if (empty($myIncidents)): ?>
                        <div class="glass-card" style="text-align: center; padding: 3rem 1rem; border-style: dashed;">
                            <i data-feather="file-text" style="width: 48px; height: 48px; color: var(--text-muted); opacity: 0.5; margin-bottom: 1rem;"></i>
                            <p style="color: var(--text-muted);">No reports created yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($myIncidents as $report): 
                            // Set status badges
                            $badgeClass = 'badge-warning';
                            $statusLabel = 'Pending';
                            if ($report['status'] === 'under_investigation') {
                                $badgeClass = 'badge-warning';
                                $statusLabel = 'Investigating';
                            } elseif ($report['status'] === 'resolved') {
                                $badgeClass = 'badge-success';
                                $statusLabel = 'Resolved';
                            }
                        ?>
                            <div class="glass-card" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 0.75rem;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                    <div>
                                        <h4 style="font-weight:700; color:white;"><?php echo htmlspecialchars($report['type']); ?></h4>
                                        <span style="font-size: 0.75rem; color: var(--text-muted);">
                                            Reported: <?php echo date('M d, Y H:i', strtotime($report['reported_at'])); ?>
                                        </span>
                                    </div>
                                    <span class="badge <?php echo $badgeClass; ?>"><?php echo $statusLabel; ?></span>
                                </div>
                                <p style="font-size: 0.9rem; color: var(--text-muted); line-height: 1.4;">
                                    <?php echo htmlspecialchars($report['description']); ?>
                                </p>
                                <div style="font-size: 0.8rem; color: var(--primary); display: flex; align-items: center; gap: 0.25rem;">
                                    <i data-feather="map-pin" style="width:12px; height:12px;"></i>
                                    Coordinates: <?php echo number_format($report['latitude'], 4); ?>, <?php echo number_format($report['longitude'], 4); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
    let incMap = null;
    let incMarker = null;
    let selectedCoords = { lat: 22.2811, lng: 70.7660 }; // Default Gujarat coordinates

    window.addEventListener('DOMContentLoaded', () => {
        initIncidentMap();
        locateUserForIncident();
    });

    function initIncidentMap() {
        incMap = L.map('incident-map', {
            zoomControl: false,
            attributionControl: false
        }).setView([selectedCoords.lat, selectedCoords.lng], 14);

        // Google Maps Roadmap Layer (100% clean, no API key watermark)
        L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
            maxZoom: 20,
            subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
        }).addTo(incMap);

        incMarker = L.marker([selectedCoords.lat, selectedCoords.lng], { draggable: true }).addTo(incMap);

        // Update inputs when marker drag ends
        incMarker.on('dragend', function (event) {
            const marker = event.target;
            const position = marker.getLatLng();
            updateFormCoords(position.lat, position.lng);
        });

        // Click on map to move marker
        incMap.on('click', function (e) {
            const lat = e.latlng.lat;
            const lng = e.latlng.lng;
            incMarker.setLatLng(e.latlng);
            updateFormCoords(lat, lng);
        });
    }

    function updateFormCoords(lat, lng) {
        selectedCoords.lat = lat;
        selectedCoords.lng = lng;
        document.getElementById('incident-lat').value = lat;
        document.getElementById('incident-lng').value = lng;
        document.getElementById('coords-text').textContent = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
    }

    function locateUserForIncident() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    const latlng = L.latLng(lat, lng);
                    incMarker.setLatLng(latlng);
                    incMap.setView(latlng, 15);
                    updateFormCoords(lat, lng);
                    showToast("GPS position imported", "success");
                },
                (err) => {
                    console.log("Geolocation import failed or rejected");
                }
            );
        }
    }
</script>

<?php require_once 'includes/footer.php'; ?>
