<?php
// faq.php - FAQ Accordion and Contact Support Form
require_once 'includes/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_id']);
$error = '';
$success = '';

// Handle Simulated Support Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'support') {
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($email) || empty($subject) || empty($message)) {
        $error = 'Please fill in all support fields.';
    } else {
        $success = 'Thank you! Your inquiry has been logged. Support ID: #' . rand(1000, 9999) . '. We will contact you soon.';
    }
}

require_once 'includes/header.php';
?>

<div class="container" style="padding-top: 3rem; padding-bottom: 5rem;">
    <div style="text-align: center; margin-bottom: 4rem;">
        <h1 style="font-size: 2.5rem; font-weight: 800; background: linear-gradient(135deg, white, var(--text-muted)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Help Desk & FAQs</h1>
        <p style="color: var(--text-muted); font-size: 1.1rem; max-width: 600px; margin: 0.5rem auto 1.5rem;">Have questions about how GuardianNet keeps you safe? Browse our resources or contact our dispatch support desk below.</p>
        
        <!-- Live FAQ Search Filter -->
        <div style="max-width: 500px; margin: 0 auto; position: relative;">
            <input type="text" id="faq-search" onkeyup="filterFAQs()" class="form-control" placeholder="Search FAQs by keywords..." style="padding-left: 2.5rem; border-radius: 30px;">
            <i data-feather="search" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; color: var(--text-muted);"></i>
        </div>
    </div>

    <?php if (!empty($success)): ?>
        <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid var(--success); color: #34d399; padding: 1rem; border-radius: 12px; margin-bottom: 2rem; max-width: 800px; margin-left: auto; margin-right: auto;">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <div class="grid-2" style="grid-template-columns: 1.5fr 1fr; align-items: start; max-width: 1000px; margin: 0 auto; gap: 3rem;">
        
        <!-- FAQ Accordion section -->
        <div style="display:flex; flex-direction:column; gap:1rem;">
            <h3 style="font-size: 1.4rem; font-weight: 700; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                <i data-feather="help-circle" style="stroke: var(--primary);"></i> Frequently Asked Questions
            </h3>

            <div id="faq-list">
                <div class="faq-item" data-search="how does sos alert work trigger dispatch contacts">
                    <div class="faq-question" onclick="toggleAccordion(this)">
                        <span>How does the emergency SOS module work?</span>
                        <i data-feather="chevron-down" class="faq-icon"></i>
                    </div>
                    <div class="faq-answer">
                        When you press the SOS button, GuardianNet instantly accesses your high-accuracy GPS coordinates, updates your live safety status in the database, starts local audio warning alarms on your device, and broadcasts alerts to all dispatch command panels. Simultaneously, trusted contacts are messaged with your coordinates.
                    </div>
                </div>

                <div class="faq-item" data-search="live location sharing coordinates background update toggle privacy">
                    <div class="faq-question" onclick="toggleAccordion(this)">
                        <span>Is my live location tracked continuously?</span>
                        <i data-feather="chevron-down" class="faq-icon"></i>
                    </div>
                    <div class="faq-answer">
                        No. Tracking only triggers when you explicitly toggle the "Live Location Sharing" button ON or activate the SOS alarm. Once disabled, tracking instantly cuts off to ensure complete protectee privacy.
                    </div>
                </div>

                <div class="faq-item" data-search="add edit remove contacts phone sms notifications circle">
                    <div class="faq-question" onclick="toggleAccordion(this)">
                        <span>How do I configure my Emergency Contacts?</span>
                        <i data-feather="chevron-down" class="faq-icon"></i>
                    </div>
                    <div class="faq-answer">
                        Once logged in, navigate to the "Emergency Contacts" section using the left sidebar. There, you can input a contact's name, relationship, phone number, and email. You can register as many contacts as you require, and run simulation alert checks.
                    </div>
                </div>

                <div class="faq-item" data-search="report incident categories accident hazard map pinpoint dispatch">
                    <div class="faq-question" onclick="toggleAccordion(this)">
                        <span>What is the difference between SOS and Incident Reporting?</span>
                        <i data-feather="chevron-down" class="faq-icon"></i>
                    </div>
                    <div class="faq-answer">
                        <strong>SOS</strong> is for immediate, direct personal danger where you require instantaneous help and local siren sounds. <strong>Incident Reporting</strong> is for detailing external road crashes, fire hazards, or suspicious activity on an interactive selector map so other users and administrative officers are updated.
                    </div>
                </div>

                <div class="faq-item" data-search="browser permission gps location block deny allow reset">
                    <div class="faq-question" onclick="toggleAccordion(this)">
                        <span>What if I accidentally block browser location permissions?</span>
                        <i data-feather="chevron-down" class="faq-icon"></i>
                    </div>
                    <div class="faq-answer">
                        You can reset the permissions by clicking the padlock icon in your browser address bar next to the website URL, changing "Location" to "Allow", and refreshing the page. If blocked, GuardianNet falls back to zero-location broadcast to alert supervisors of local activation.
                    </div>
                </div>
            </div>
        </div>

        <!-- Support Ticket Form -->
        <div class="glass-card" style="display: flex; flex-direction: column; gap: 1.25rem;">
            <h3 style="font-size: 1.3rem; font-weight: 700; display: flex; align-items: center; gap: 0.5rem;">
                <i data-feather="mail" style="stroke: var(--primary);"></i> Contact Support Desk
            </h3>
            <p style="color: var(--text-muted); font-size: 0.9rem; line-height: 1.4;">
                Can't find what you need? Send a direct dispatch inquiry to our service supervisors.
            </p>

            <form action="faq.php" method="POST">
                <input type="hidden" name="action" value="support">
                
                <div class="form-group">
                    <label class="form-label" for="support-email">Email Address</label>
                    <input type="email" id="support-email" name="email" class="form-control" placeholder="name@domain.com" required value="<?php echo isLoggedIn ? htmlspecialchars($_SESSION['user_email']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="support-subject">Subject</label>
                    <input type="text" id="support-subject" name="subject" class="form-control" placeholder="Brief summary" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="support-message">Message / Question</label>
                    <textarea id="support-message" name="message" class="form-control" rows="4" placeholder="Detail your issue..." required></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                    Submit Help Ticket
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    // Accordion click controller
    function toggleAccordion(element) {
        const item = element.parentElement;
        const isActive = item.classList.contains('active');
        
        // Close all items
        document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('active'));
        
        // If it wasn't active, open it
        if (!isActive) {
            item.classList.add('active');
        }
    }

    // Live search FAQs
    function filterFAQs() {
        const query = document.getElementById('faq-search').value.toLowerCase();
        const items = document.querySelectorAll('.faq-item');
        
        items.forEach(item => {
            const searchText = item.getAttribute('data-search');
            const questionText = item.querySelector('.faq-question').innerText.toLowerCase();
            const answerText = item.querySelector('.faq-answer').innerText.toLowerCase();
            
            if (searchText.includes(query) || questionText.includes(query) || answerText.includes(query)) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    }
</script>
<?php require_once 'includes/footer.php'; ?>
