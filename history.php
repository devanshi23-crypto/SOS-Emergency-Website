<?php
// history.php - User Incident & SOS Log History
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

// Fetch SOS history
try {
    $sosStmt = $pdo->prepare("SELECT * FROM sos_alerts WHERE user_id = ? ORDER BY triggered_at DESC");
    $sosStmt->execute([$userId]);
    $sosLogs = $sosStmt->fetchAll();
} catch (PDOException $e) {
    $sosLogs = [];
}

// Fetch Incident history
try {
    $incStmt = $pdo->prepare("SELECT * FROM incidents WHERE user_id = ? ORDER BY reported_at DESC");
    $incStmt->execute([$userId]);
    $incLogs = $incStmt->fetchAll();
} catch (PDOException $e) {
    $incLogs = [];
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
                <a href="report.php" class="sidebar-link">
                    <i data-feather="alert-triangle"></i> Report Incident
                </a>
            </li>
            <li>
                <a href="history.php" class="sidebar-link active">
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
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
            <div>
                <h1 style="font-size: 2rem; font-weight: 800; background: linear-gradient(135deg, white, var(--text-muted)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">History & Reports</h1>
                <p style="color: var(--text-muted); font-size: 0.95rem;">Review your safety timelines, SOS event history, and submitted incident dispatch sheets.</p>
            </div>
            <div style="display:flex; gap:0.5rem;">
                <button onclick="window.print()" class="btn btn-outline" style="gap:0.4rem;">
                    <i data-feather="printer" style="width:16px; height:16px;"></i> Print List
                </button>
                <button onclick="exportHistoryCSV()" class="btn btn-primary" style="gap:0.4rem;">
                    <i data-feather="download" style="width:16px; height:16px;"></i> Export CSV
                </button>
            </div>
        </div>

        <!-- SOS Alerts History -->
        <div class="glass-card" style="display:flex; flex-direction:column; gap:1.25rem;">
            <h3 style="font-size: 1.25rem; font-weight: 700; display:flex; align-items:center; gap:0.5rem; color:#f87171;">
                <i data-feather="bell" style="stroke: #f87171;"></i> SOS Trigger History
            </h3>
            
            <?php if (empty($sosLogs)): ?>
                <p style="color: var(--text-muted); text-align:center; padding: 2rem 0;">No SOS events logged. You are safe.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="custom-table" id="sos-history-table">
                        <thead>
                            <tr>
                                <th>Alert ID</th>
                                <th>Coordinates</th>
                                <th>Triggered At</th>
                                <th>Resolved At</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sosLogs as $log): ?>
                                <tr>
                                    <td>#SOS-<?php echo $log['id']; ?></td>
                                    <td><?php echo number_format($log['latitude'], 5) . ", " . number_format($log['longitude'], 5); ?></td>
                                    <td><?php echo date('M d, Y H:i:s', strtotime($log['triggered_at'])); ?></td>
                                    <td><?php echo $log['resolved_at'] ? date('M d, Y H:i:s', strtotime($log['resolved_at'])) : '--'; ?></td>
                                    <td>
                                        <span class="badge <?php echo $log['status'] == 'active' ? 'badge-danger' : 'badge-success'; ?>">
                                            <?php echo $log['status']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Incident Reports History -->
        <div class="glass-card" style="display:flex; flex-direction:column; gap:1.25rem;">
            <h3 style="font-size: 1.25rem; font-weight: 700; display:flex; align-items:center; gap:0.5rem; color:var(--primary);">
                <i data-feather="alert-circle" style="stroke: var(--primary);"></i> Submitted Incident Forms
            </h3>
            
            <?php if (empty($incLogs)): ?>
                <p style="color: var(--text-muted); text-align:center; padding: 2rem 0;">No incident forms reported.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="custom-table" id="incident-history-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Incident Category</th>
                                <th>Description Summary</th>
                                <th>Coordinates</th>
                                <th>Filed Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($incLogs as $inc): ?>
                                <tr>
                                    <td>#INC-<?php echo $inc['id']; ?></td>
                                    <td style="font-weight:600;"><?php echo htmlspecialchars($inc['type']); ?></td>
                                    <td title="<?php echo htmlspecialchars($inc['description']); ?>" style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?php echo htmlspecialchars($inc['description']); ?>
                                    </td>
                                    <td><?php echo number_format($inc['latitude'], 4) . ", " . number_format($inc['longitude'], 4); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($inc['reported_at'])); ?></td>
                                    <td>
                                        <span class="badge <?php 
                                            if ($inc['status'] === 'pending') echo 'badge-danger';
                                            elseif ($inc['status'] === 'under_investigation') echo 'badge-warning';
                                            else echo 'badge-success';
                                        ?>">
                                            <?php echo $inc['status']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
    // JS Client-side table to CSV export utility
    function exportHistoryCSV() {
        let csvContent = "";
        
        // 1. Compile SOS Table
        const sosTable = document.getElementById('sos-history-table');
        if (sosTable) {
            csvContent += "=== SOS TRIGGERS HISTORY ===\n";
            csvContent += getTableData(sosTable);
            csvContent += "\n\n";
        }
        
        // 2. Compile Incidents Table
        const incTable = document.getElementById('incident-history-table');
        if (incTable) {
            csvContent += "=== INCIDENT DISPATCH REPORTS ===\n";
            csvContent += getTableData(incTable);
        }

        if (!sosTable && !incTable) {
            if (typeof showToast === 'function') {
                showToast("No data logs available to export", "warning");
            } else {
                alert("No data logs available to export");
            }
            return;
        }

        // Create Blob for better CSV handling
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        
        const link = document.createElement("a");
        link.setAttribute("href", url);
        link.setAttribute("download", "guardianNet_history.csv");
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        if (typeof showToast === 'function') {
            showToast("CSV Export successfully downloaded", "success");
        }
    }

    function getTableData(table) {
        let result = "";
        const rows = table.querySelectorAll('tr');
        rows.forEach(row => {
            const cols = row.querySelectorAll('td, th');
            const dataRow = [];
            cols.forEach(col => {
                // Escape commas, quotes, and line breaks properly for Excel
                let text = col.innerText || col.textContent;
                text = text.replace(/"/g, '""');
                dataRow.push(`"${text}"`);
            });
            result += dataRow.join(",") + "\n";
        });
        return result;
    }
</script>

<style>
    @media print {
        body {
            background: white !important;
            color: black !important;
        }
        .navbar, .dashboard-sidebar, .btn, footer, .toast-container {
            display: none !important;
        }
        .dashboard-grid {
            grid-template-columns: 1fr !important;
            padding: 0 !important;
        }
        .glass-card {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
        .custom-table th {
            background: #e2e8f0 !important;
            color: black !important;
        }
        .custom-table td {
            color: black !important;
            border-bottom: 1px solid #cbd5e1 !important;
        }
    }
</style>

<?php require_once 'includes/footer.php'; ?>
