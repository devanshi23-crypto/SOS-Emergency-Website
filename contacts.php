<?php
// contacts.php - Manage Emergency Contacts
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
if (($_SESSION['user_role'] ?? '') === 'admin') {
    header("Location: admin.php");
    exit;
}

$userId = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle Add Contact Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['name'] ?? '');
    $relationship = trim($_POST['relationship'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $consentConfirmed = !empty($_POST['consent_confirmed']);

    // Extract digits only and handle 10-digit validation
    $digits = preg_replace('/\D+/', '', $phone);
    if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
        $digits = substr($digits, 2);
    } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
        $digits = substr($digits, 1);
    }

    if (empty($name) || empty($relationship) || empty($phone)) {
        $error = 'Please fill in all required fields (Name, Relationship, Phone).';
    } elseif (!preg_match('/^[0-9]{10}$/', $digits)) {
        $error = 'Phone number must be exactly 10 digits (e.g. 9876543210).';
    } elseif (!$consentConfirmed) {
        $error = 'Confirm that this person has agreed to receive emergency SOS alerts.';
    } else {
        $phone = $digits;
        try {
            $stmt = $pdo->prepare("INSERT INTO emergency_contacts (user_id, name, relationship, phone, email, consent_confirmed) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute([$userId, $name, $relationship, $phone, $email]);
            $success = 'Emergency contact added successfully.';
        } catch (PDOException $e) {
            $error = 'Database error adding contact.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm_consent') {
    $contactId = (int) ($_POST['contact_id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE emergency_contacts SET consent_confirmed = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$contactId, $userId]);
    $success = 'Contact permission confirmed.';
}

// Handle Delete Contact Action
if (isset($_GET['delete'])) {
    $deleteId = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM emergency_contacts WHERE id = ? AND user_id = ?");
        $stmt->execute([$deleteId, $userId]);
        $success = 'Emergency contact removed.';
    } catch (PDOException $e) {
        $error = 'Database error removing contact.';
    }
}

// Fetch all emergency contacts for current user
try {
    $stmt = $pdo->prepare("SELECT * FROM emergency_contacts WHERE user_id = ? ORDER BY name ASC");
    $stmt->execute([$userId]);
    $contacts = $stmt->fetchAll();
} catch (PDOException $e) {
    $contacts = [];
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
            <h3 style="font-weight: 700; font-size: 1.1rem;"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Protectee'); ?></h3>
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
                <a href="contacts.php" class="sidebar-link active">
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
        <div>
            <h1 style="font-size: 2rem; font-weight: 800; background: linear-gradient(135deg, white, var(--text-muted)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Emergency Contacts</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Manage trusted contacts who will receive emergency SOS Gmail notifications with live GPS location.</p>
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
            <!-- Add Contact Form -->
            <div class="glass-card">
                <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i data-feather="user-plus" style="stroke: var(--primary);"></i> Add Trusted Circle
                </h3>
                
                <form action="contacts.php" method="POST">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group">
                        <label class="form-label" for="name">Contact Name *</label>
                        <input type="text" id="name" name="name" class="form-control" placeholder="e.g. John Doe" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="relationship">Relationship *</label>
                        <select id="relationship" name="relationship" class="form-control" required style="background: rgba(15, 23, 42, 0.9); color: white;">
                            <option value="" disabled selected>Select connection type</option>
                            <option value="Spouse">Spouse</option>
                            <option value="Parent">Parent</option>
                            <option value="Sibling">Sibling</option>
                            <option value="Child">Child</option>
                            <option value="Friend">Friend</option>
                            <option value="Doctor/Medical">Doctor/Medical</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="phone">Phone Number (10 Digits) *</label>
                        <input type="tel" 
                               id="phone" 
                               name="phone" 
                               class="form-control" 
                               placeholder="e.g. 9876543210" 
                               pattern="[0-9]{10}" 
                               maxlength="10" 
                               minlength="10" 
                               inputmode="numeric"
                               oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);"
                               title="Please enter exactly 10 digits" 
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                               required>
                        <small style="color: var(--text-muted); font-size: 0.8rem; margin-top: 0.25rem; display: block;">Enter exactly 10-digit mobile number (e.g. 9876543210)</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="email">Email Address (Recommended for Gmail Alerts)</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="e.g. contact@gmail.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <label style="display: flex; gap: 0.6rem; align-items: flex-start; font-size: 0.85rem; color: var(--text-muted); cursor: pointer;">
                        <input type="checkbox" name="consent_confirmed" value="1" required style="margin-top: 0.2rem;">
                        <span>I confirm this person has agreed to receive emergency SOS alerts.</span>
                    </label>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">
                        Save Trusted Contact
                    </button>
                </form>
            </div>

            <!-- List Contacts -->
            <div style="display:flex; flex-direction:column; gap:1rem;">
                <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">My Trusted Circle (<?php echo count($contacts); ?>)</h3>
                
                <?php if (empty($contacts)): ?>
                    <div class="glass-card" style="text-align: center; padding: 3rem 1rem; border-style: dashed;">
                        <i data-feather="users" style="width: 48px; height: 48px; color: var(--text-muted); opacity: 0.5; margin-bottom: 1rem;"></i>
                        <p style="color: var(--text-muted);">No emergency contacts configured yet.</p>
                        <p style="font-size: 0.85rem; color: var(--text-muted); opacity: 0.7; margin-top: 0.25rem;">Add a contact to receive instant SOS notifications.</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem; max-height: 480px; overflow-y: auto; padding-right: 0.5rem;">
                        <?php foreach ($contacts as $contact): 
                            // Tailor relation badge styling
                            $badgeColor = 'var(--primary)';
                            $rel = $contact['relationship'];
                            if ($rel === 'Spouse') $badgeColor = '#c084fc';
                            if ($rel === 'Parent') $badgeColor = '#38bdf8';
                            if ($rel === 'Sibling') $badgeColor = '#34d399';
                            if ($rel === 'Doctor/Medical') $badgeColor = '#f87171';
                        ?>
                            <div class="glass-card" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 0.75rem; hover: transform none; transition: none;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                    <div>
                                        <h4 style="font-weight: 700; font-size: 1.1rem;"><?php echo htmlspecialchars($contact['name']); ?></h4>
                                        <span class="badge" style="background: rgba(255,255,255,0.05); color: <?php echo $badgeColor; ?>; border: 1px solid <?php echo $badgeColor; ?>; padding: 0.15rem 0.5rem; font-size: 0.75rem; margin-top: 0.25rem;">
                                            <?php echo htmlspecialchars($contact['relationship']); ?>
                                        </span>
                                    </div>
                                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                                        <?php if (!empty($contact['email'])): ?>
                                            <a href="mailto:<?php echo htmlspecialchars($contact['email']); ?>" class="btn btn-sm" style="background: rgba(234,67,53,0.15); border: 1px solid #ea4335; color: #fca5a5; display: inline-flex; align-items: center; gap: 0.3rem;" title="Send Email">
                                                <i data-feather="mail" style="width: 14px; height: 14px;"></i> Email
                                            </a>
                                        <?php endif; ?>
                                        <a href="contacts.php?delete=<?php echo $contact['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove contact?')" title="Delete Contact">
                                            <i data-feather="trash-2" style="width:14px; height:14px;"></i>
                                        </a>
                                    </div>
                                </div>
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem; border-top: 1px solid rgba(255,255,255,0.03); padding-top: 0.5rem;">
                                    <span style="display: flex; align-items: center; gap: 0.4rem;">
                                        <i data-feather="phone" style="width: 14px; height: 14px;"></i> <?php echo htmlspecialchars($contact['phone']); ?>
                                    </span>
                                    <span style="display: flex; align-items: center; gap: 0.4rem;" title="<?php echo htmlspecialchars($contact['email']); ?>">
                                        <i data-feather="mail" style="width: 14px; height: 14px;"></i> <?php echo htmlspecialchars($contact['email'] ?: 'No email'); ?>
                                    </span>
                                </div>
                                <?php if (!$contact['consent_confirmed']): ?>
                                    <form action="contacts.php" method="POST">
                                        <input type="hidden" name="action" value="confirm_consent">
                                        <input type="hidden" name="contact_id" value="<?php echo (int) $contact['id']; ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">Confirm permission before sending SOS</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once 'includes/footer.php'; ?>
