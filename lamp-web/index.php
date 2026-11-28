<?php
/**
 * Campus Feedback System - Main Application Entrypoint
 * 
 * PHP 8.3 & MySQL 8 Compatible
 * Pure HTML5, CSS3, and Vanilla PHP without external libraries or frameworks.
 * All database operations use PHP PDO with prepared statements.
 */

session_start();

// Load database connection
require_once __DIR__ . '/db.php';

// Safe HTML escaping helper function
function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

// Visual star rating renderer helper
function renderStars(int $rating): string {
    $r = max(1, min(5, $rating));
    return str_repeat('★', $r) . str_repeat('☆', 5 - $r);
}

// Allowed feedback categories
$allowed_categories = [
    'Course'         => 'Academic Course (e.g. CS401, CS201)',
    'Event'          => 'Campus Event (e.g. Tech Fest, Sports Day)',
    'Facility'       => 'Campus Facility (e.g. Library, Wi-Fi, Mess)',
    'General Campus' => 'General Campus & Administration'
];

$errors = [];

// =========================================================================
// Handle Form Submission (POST)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_name = trim($_POST['student_name'] ?? '');
    $category     = trim($_POST['category'] ?? '');
    $rating_input = $_POST['rating'] ?? '';
    $comments     = trim($_POST['comments'] ?? '');

    // Server-side validation
    if ($student_name === '') {
        $errors[] = 'Student name is required.';
    } elseif (mb_strlen($student_name) < 2 || mb_strlen($student_name) > 100) {
        $errors[] = 'Student name must be between 2 and 100 characters.';
    }

    if ($category === '' || !array_key_exists($category, $allowed_categories)) {
        $errors[] = 'Please select a valid feedback category.';
    }

    $rating = filter_var($rating_input, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 5]
    ]);
    if ($rating === false) {
        $errors[] = 'Rating must be an integer between 1 and 5.';
    }

    if ($comments === '') {
        $errors[] = 'Feedback comment is required.';
    } elseif (mb_strlen($comments) < 5 || mb_strlen($comments) > 1000) {
        $errors[] = 'Feedback comments must be between 5 and 1000 characters.';
    }

    // Process submission if database is available and no validation errors
    if ($pdo === null) {
        $errors[] = 'Database connection is currently unavailable. Please verify your MySQL server setup.';
    }

    if (empty($errors)) {
        try {
            // Prepared statement for secure insertion
            $sql = "INSERT INTO feedback (student_name, category, rating, comments, created_at) 
                    VALUES (:student_name, :category, :rating, :comments, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':student_name' => $student_name,
                ':category'     => $category,
                ':rating'       => (int)$rating,
                ':comments'     => $comments,
            ]);

            $_SESSION['flash_success'] = 'Thank you, ' . e($student_name) . '! Your feedback has been recorded successfully.';
            // Post/Redirect/Get pattern to prevent duplicate submissions on refresh
            header('Location: index.php');
            exit;
        } catch (PDOException $ex) {
            $errors[] = 'Failed to save feedback: ' . $ex->getMessage();
        }
    }

    // Store validation errors & old inputs in session for PRG or inline display
    $_SESSION['flash_errors'] = $errors;
    $_SESSION['old_input'] = [
        'student_name' => $student_name,
        'category'     => $category,
        'rating'       => $rating_input,
        'comments'     => $comments,
    ];

    header('Location: index.php');
    exit;
}

// =========================================================================
// Retrieve Data & Flash Messages (GET)
// =========================================================================
$flash_success = $_SESSION['flash_success'] ?? null;
$flash_errors  = $_SESSION['flash_errors'] ?? [];
$old_input     = $_SESSION['old_input'] ?? [];

unset($_SESSION['flash_success'], $_SESSION['flash_errors'], $_SESSION['old_input']);

// Query previous feedbacks and calculate aggregates via prepared statements
$feedbacks = [];
$stats = [
    'total_count' => 0,
    'avg_rating'  => 0.0,
];
$category_counts = [];

if ($pdo !== null) {
    try {
        // Fetch all submitted feedback records (newest first)
        $listStmt = $pdo->prepare("SELECT id, student_name, category, rating, comments, created_at 
                                   FROM feedback 
                                   ORDER BY created_at DESC, id DESC");
        $listStmt->execute();
        $feedbacks = $listStmt->fetchAll();

        // Calculate overall statistical summary
        $statStmt = $pdo->prepare("SELECT COUNT(*) AS total_count, COALESCE(AVG(rating), 0) AS avg_rating 
                                   FROM feedback");
        $statStmt->execute();
        $rawStats = $statStmt->fetch();
        if ($rawStats) {
            $stats['total_count'] = (int)$rawStats['total_count'];
            $stats['avg_rating']  = round((float)$rawStats['avg_rating'], 1);
        }

        // Count per category
        $catStmt = $pdo->prepare("SELECT category, COUNT(*) as cnt FROM feedback GROUP BY category");
        $catStmt->execute();
        foreach ($catStmt->fetchAll() as $row) {
            $category_counts[$row['category']] = (int)$row['cnt'];
        }
    } catch (PDOException $ex) {
        $db_error = 'Error querying records: ' . $ex->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Feedback System - LAMP Stack</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <!-- Header & Portal Navigation -->
    <header class="app-header">
        <div class="container header-content">
            <div class="brand-section">
                <div class="brand-icon">🎓</div>
                <div class="brand-text">
                    <h1>Campus Feedback System</h1>
                    <p>Student Voice Platform &bull; Academic Courses, Events &amp; Facilities</p>
                </div>
            </div>
            <div>
                <span class="badge-lamp">Linux &bull; Apache &bull; MySQL &bull; PHP</span>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="main-wrapper">
        <div class="container">

            <!-- System Notifications -->
            <?php if (!empty($flash_success)): ?>
                <div class="alert alert-success">
                    <span class="alert-icon">&#x2714;</span>
                    <div><?= $flash_success ?></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($flash_errors)): ?>
                <div class="alert alert-error">
                    <span class="alert-icon">&#x26A0;</span>
                    <div>
                        <strong>Please correct the following:</strong>
                        <ul>
                            <?php foreach ($flash_errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($db_error !== null): ?>
                <div class="alert alert-warning">
                    <span class="alert-icon">&#x2139;</span>
                    <div>
                        <strong>Database Notice:</strong>
                        <p><?= e($db_error) ?></p>
                        <p style="margin-top: 6px; font-size: 13px;">
                            Make sure MySQL is running, the database and user are created as documented in <code>README.md</code>, and <code>schema.sql</code> has been imported.
                        </p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Analytical Summary Cards -->
            <section class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon-wrapper">&#x1F4DD;</div>
                    <div class="stat-details">
                        <div class="stat-value"><?= (int)$stats['total_count'] ?></div>
                        <div class="stat-label">Total Submissions</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon-wrapper">&#x2B50;</div>
                    <div class="stat-details">
                        <div class="stat-value">
                            <?= number_format($stats['avg_rating'], 1) ?> <span style="font-size: 16px; color: var(--star-color);">&#x2605;</span>
                        </div>
                        <div class="stat-label">Campus Rating Average</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon-wrapper">&#x1F4DA;</div>
                    <div class="stat-details">
                        <div class="stat-value"><?= (int)($category_counts['Course'] ?? 0) ?></div>
                        <div class="stat-label">Course Reviews</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon-wrapper">&#x1F3DB;</div>
                    <div class="stat-details">
                        <div class="stat-value">
                            <?= (int)($category_counts['Facility'] ?? 0) + (int)($category_counts['Event'] ?? 0) ?>
                        </div>
                        <div class="stat-label">Facilities &amp; Events</div>
                    </div>
                </div>
            </section>

            <!-- Main Interactive Section: Form + Historical Submissions -->
            <div class="content-grid">

                <!-- Left Column: Feedback Submission Form -->
                <section class="card">
                    <div class="card-header">
                        <h2><span>&#x270D;</span> Submit Feedback</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="index.php" class="feedback-form" novalidate>
                            
                            <!-- Student Name -->
                            <div class="form-group">
                                <label for="student_name" class="form-label">
                                    Student Full Name <span class="required">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    id="student_name" 
                                    name="student_name" 
                                    class="form-control" 
                                    placeholder="e.g. John Doe" 
                                    required 
                                    minlength="2" 
                                    maxlength="100" 
                                    value="<?= e($old_input['student_name'] ?? '') ?>"
                                >
                                <span class="form-hint">Enter your full name or student ID</span>
                            </div>

                            <!-- Feedback Category -->
                            <div class="form-group">
                                <label for="category" class="form-label">
                                    Feedback Category <span class="required">*</span>
                                </label>
                                <select id="category" name="category" class="form-control" required>
                                    <option value="">-- Choose Category --</option>
                                    <?php foreach ($allowed_categories as $key => $label): ?>
                                        <option value="<?= e($key) ?>" <?= (($old_input['category'] ?? '') === $key) ? 'selected' : '' ?>>
                                            <?= e($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Star Rating (1 to 5) -->
                            <div class="form-group">
                                <label class="form-label">
                                    Rating (1 - 5 Stars) <span class="required">*</span>
                                </label>
                                <div class="rating-options">
                                    <?php
                                    $selected_rating = isset($old_input['rating']) ? (int)$old_input['rating'] : 5;
                                    $rating_labels = [
                                        5 => '5 Stars - Excellent',
                                        4 => '4 Stars - Very Good',
                                        3 => '3 Stars - Average / Good',
                                        2 => '2 Stars - Needs Improvement',
                                        1 => '1 Star - Poor / Unsatisfactory'
                                    ];
                                    foreach ($rating_labels as $score => $text):
                                    ?>
                                        <label class="rating-radio-label">
                                            <input 
                                                type="radio" 
                                                name="rating" 
                                                value="<?= $score ?>" 
                                                <?= ($selected_rating === $score) ? 'checked' : '' ?>
                                                required
                                            >
                                            <span class="stars-visual"><?= renderStars($score) ?></span>
                                            <span><?= e($text) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Comments -->
                            <div class="form-group">
                                <label for="comments" class="form-label">
                                    Detailed Comments <span class="required">*</span>
                                </label>
                                <textarea 
                                    id="comments" 
                                    name="comments" 
                                    class="form-control" 
                                    rows="4" 
                                    placeholder="Share your specific thoughts, highlights, or suggestions for improvement..." 
                                    required 
                                    minlength="5" 
                                    maxlength="1000"
                                ><?= e($old_input['comments'] ?? '') ?></textarea>
                                <span class="form-hint">Minimum 5 characters, maximum 1000 characters</span>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" class="btn-submit">
                                <span>&#x1F4E4;</span> Submit Feedback
                            </button>
                        </form>
                    </div>
                </section>

                <!-- Right Column: Previously Submitted Feedback -->
                <section class="card">
                    <div class="card-header">
                        <h2><span>&#x1F4CB;</span> Recent Submissions (<?= count($feedbacks) ?>)</h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($feedbacks)): ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">&#x1F4C2;</div>
                                <div class="empty-state-text">No feedback submissions found yet.</div>
                                <p style="font-size: 13px; margin-top: 4px;">Be the first student to submit feedback using the form!</p>
                            </div>
                        <?php else: ?>
                            <div class="feedback-list">
                                <?php foreach ($feedbacks as $item): ?>
                                    <article class="feedback-item">
                                        <div class="feedback-meta">
                                            <div class="student-identity">
                                                <div class="student-avatar">
                                                    <?= e(strtoupper(mb_substr($item['student_name'] ?? 'S', 0, 1))) ?>
                                                </div>
                                                <div>
                                                    <div class="student-name"><?= e($item['student_name']) ?></div>
                                                    <div class="timestamp">
                                                        <?= e(date('M d, Y &bull; h:i A', strtotime($item['created_at']))) ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php 
                                                $badge_class = 'badge-' . str_replace(' ', '-', e($item['category']));
                                            ?>
                                            <span class="badge-cat <?= $badge_class ?>">
                                                <?= e($item['category']) ?>
                                            </span>
                                        </div>

                                        <div class="feedback-rating">
                                            <span class="stars"><?= renderStars((int)$item['rating']) ?></span>
                                            <span class="rating-number">(<?= (int)$item['rating'] ?>/5)</span>
                                        </div>

                                        <p class="feedback-comment"><?= nl2br(e($item['comments'])) ?></p>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

            </div>

        </div>
    </main>

    <!-- Footer -->
    <footer class="app-footer">
        <div class="container">
            <p><strong>Campus Feedback System</strong> &bull; LAMP Stack Deployment Project</p>
            <p>Built with Pure HTML5, CSS3, PHP 8.3 &amp; MySQL 8 on Apache HTTP Server &bull; Zero external frameworks</p>
        </div>
    </footer>

</body>
</html>
