<?php
// feedback.php - Interactive Star Rating & Reviews System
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

// Handle Feedback Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = intval($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $error = 'Please select a star rating between 1 and 5.';
    } else {
        try {
            // Check if user already submitted feedback to update it or insert new
            $check = $pdo->prepare("SELECT id FROM feedback WHERE user_id = ?");
            $check->execute([$userId]);
            $existing = $check->fetch();

            if ($existing) {
                $stmt = $pdo->prepare("UPDATE feedback SET rating = ?, comment = ?, submitted_at = NOW() WHERE user_id = ?");
                $stmt->execute([$rating, $comment, $userId]);
                $success = 'Thank you! Your feedback has been updated.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO feedback (user_id, rating, comment) VALUES (?, ?, ?)");
                $stmt->execute([$userId, $rating, $comment]);
                $success = 'Thank you! Your rating and comments have been registered.';
            }
        } catch (PDOException $e) {
            $error = 'Database error submitting review.';
        }
    }
}

// Fetch average ratings
try {
    $avgRating = $pdo->query("SELECT AVG(rating) as avg, COUNT(*) as cnt FROM feedback")->fetch();
    $averageStars = number_format($avgRating['avg'] ?? 0, 1);
    $feedbackCount = $avgRating['cnt'] ?? 0;
} catch (PDOException $e) {
    $averageStars = 0;
    $feedbackCount = 0;
}

// Fetch latest public feedbacks
try {
    $stmt = $pdo->query("SELECT f.*, u.name FROM feedback f JOIN users u ON f.user_id = u.id ORDER BY submitted_at DESC LIMIT 5");
    $reviews = $stmt->fetchAll();
} catch (PDOException $e) {
    $reviews = [];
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
                <a href="feedback.php" class="sidebar-link active">
                    <i data-feather="message-square"></i> Feedback
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Workspace -->
    <main style="display: flex; flex-direction: column; gap: 2rem;">
        <div>
            <h1 style="font-size: 2rem; font-weight: 800; background: linear-gradient(135deg, white, var(--text-muted)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Feedback & Ratings</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Rate your experience with our emergency dispatch routing system and leave structural comments.</p>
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

        <div class="grid-2" style="grid-template-columns: 1fr 1.3fr;">
            
            <!-- Feedback Form -->
            <div class="glass-card" style="display:flex; flex-direction:column; gap:1.25rem;">
                <h3 style="font-size: 1.25rem; font-weight: 700; display:flex; align-items:center; gap:0.5rem;">
                    <i data-feather="star" style="stroke: var(--primary);"></i> Submit Review
                </h3>
                
                <form action="feedback.php" method="POST" id="feedback-form">
                    <input type="hidden" id="rating-val" name="rating" value="0">
                    
                    <div class="form-group">
                        <label class="form-label">Tap Stars to Rate *</label>
                        <div class="rating-stars">
                            <span class="star" data-value="1" onclick="setRating(1)">&#9733;</span>
                            <span class="star" data-value="2" onclick="setRating(2)">&#9733;</span>
                            <span class="star" data-value="3" onclick="setRating(3)">&#9733;</span>
                            <span class="star" data-value="4" onclick="setRating(4)">&#9733;</span>
                            <span class="star" data-value="5" onclick="setRating(5)">&#9733;</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="comment">Review Comments</label>
                        <textarea id="comment" name="comment" class="form-control" rows="5" placeholder="Share your experience with the SOS button response speed, tracking maps, and platform aesthetics..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                        Submit Review
                    </button>
                </form>
            </div>

            <!-- Average and Recent reviews list -->
            <div style="display:flex; flex-direction:column; gap:1.5rem;">
                
                <!-- Average metrics -->
                <div class="glass-card" style="padding: 1.25rem; display:flex; align-items:center; justify-content:space-between; gap:1.5rem;">
                    <div>
                        <h4 style="font-size: 1.1rem; font-weight: 700;">Community Rating</h4>
                        <p style="color: var(--text-muted); font-size: 0.85rem;">Average protectee sentiment scores</p>
                    </div>
                    <div style="text-align: right; display:flex; align-items:center; gap:0.75rem;">
                        <span style="font-size: 2.8rem; font-weight: 800; color: #fbbf24; line-height: 1;"><?php echo $averageStars; ?></span>
                        <div style="text-align: left;">
                            <div style="color:#fbbf24; font-size:1.1rem; margin-bottom:-2px;">&#9733; &#9733; &#9733; &#9733; &#9734;</div>
                            <span style="font-size:0.75rem; color:var(--text-muted);"><?php echo $feedbackCount; ?> ratings</span>
                        </div>
                    </div>
                </div>

                <!-- Feedbacks Stream -->
                <div style="display:flex; flex-direction:column; gap:1rem;">
                    <h3 style="font-size: 1.25rem; font-weight: 700;">Protectee Experiences</h3>
                    <div style="display:flex; flex-direction:column; gap:1rem; max-height: 380px; overflow-y:auto; padding-right:0.5rem;">
                        <?php if (empty($reviews)): ?>
                            <p style="color: var(--text-muted); text-align:center;">No feedback reviews submitted yet.</p>
                        <?php else: ?>
                            <?php foreach ($reviews as $rev): ?>
                                <div class="glass-card feedback-card" style="padding: 1.25rem; border-radius:12px;">
                                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 0.5rem;">
                                        <h5 style="font-weight: 700; color: white;"><?php echo htmlspecialchars($rev['name']); ?></h5>
                                        <span style="color: #fbbf24; font-size: 0.95rem;">
                                            <?php 
                                                for ($i = 1; $i <= 5; $i++) {
                                                    echo $i <= $rev['rating'] ? '&#9733;' : '&#9734;';
                                                }
                                            ?>
                                        </span>
                                    </div>
                                    <p style="font-size: 0.88rem; color: var(--text-muted); line-height: 1.4;">
                                        "<?php echo htmlspecialchars($rev['comment']); ?>"
                                    </p>
                                    <span style="font-size:0.75rem; color:var(--text-muted); opacity:0.7; margin-top:0.5rem; display:block;">
                                        Reviewed: <?php echo date('M d, Y', strtotime($rev['submitted_at'])); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
    // Star Hover and Selection Interactive Effects
    function setRating(val) {
        document.getElementById('rating-val').value = val;
        
        const stars = document.querySelectorAll('.star');
        stars.forEach(star => {
            const starVal = parseInt(star.getAttribute('data-value'));
            if (starVal <= val) {
                star.classList.add('active');
            } else {
                star.classList.remove('active');
            }
        });
    }
</script>

<style>
    .star {
        font-size: 2.2rem;
        cursor: pointer;
        color: #475569;
        transition: var(--transition);
    }
    .star.active, .star:hover, .star:hover ~ .star {
        color: #fbbf24;
    }
</style>

<?php require_once 'includes/footer.php'; ?>
