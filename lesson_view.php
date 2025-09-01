<?php
include 'header.php';

// Check if lesson ID is provided
if (!isset($_GET['id'])) {
    header("Location: course.php");
    exit();
}

$lesson_id = intval($_GET['id']);

// Fetch lesson details
$stmt = $pdo->prepare("SELECT lessons.*, courses.title as course_title, courses.id as course_id 
                      FROM lessons 
                      JOIN courses ON lessons.course_id = courses.id 
                      WHERE lessons.id = ?");
$stmt->execute([$lesson_id]);
$lesson = $stmt->fetch();

if (!$lesson) {
    header("Location: course.php");
    exit();
}

// Check if user is enrolled in this course
$is_enrolled = false;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$_SESSION['user_id'], $lesson['course_id']]);
    $is_enrolled = $stmt->fetch() !== false;
}

// Redirect if not enrolled
if (!$is_enrolled) {
    header("Location: course_detail.php?id=" . $lesson['course_id']);
    exit();
}

// Mark lesson as completed if not already
if ($is_enrolled && !isset($_SESSION['lesson_viewed_' . $lesson_id])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO user_lesson_progress (user_id, lesson_id, course_id) 
                              VALUES (?, ?, ?) 
                              ON DUPLICATE KEY UPDATE completed_at = CURRENT_TIMESTAMP");
        $stmt->execute([$_SESSION['user_id'], $lesson_id, $lesson['course_id']]);
        $_SESSION['lesson_viewed_' . $lesson_id] = true;
    } catch (PDOException $e) {
        // Log error but don't break the page
        error_log("Error updating lesson progress: " . $e->getMessage());
    }
}

// Fetch all lessons in this course for navigation
$stmt = $pdo->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY order_number");
$stmt->execute([$lesson['course_id']]);
$lessons = $stmt->fetchAll();

// Find current lesson index and get next/previous lessons
$current_index = -1;
$prev_lesson = null;
$next_lesson = null;

foreach ($lessons as $index => $l) {
    if ($l['id'] == $lesson_id) {
        $current_index = $index;
        if ($index > 0) {
            $prev_lesson = $lessons[$index - 1];
        }
        if ($index < count($lessons) - 1) {
            $next_lesson = $lessons[$index + 1];
        }
        break;
    }
}
?>

<div class="container mt-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="course.php">Courses</a></li>
            <li class="breadcrumb-item"><a href="course_detail.php?id=<?php echo $lesson['course_id']; ?>"><?php echo $lesson['course_title']; ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Lesson <?php echo $current_index + 1; ?></li>
        </ol>
    </nav>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h2><?php echo htmlspecialchars($lesson['title']); ?></h2>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span class="text-muted">
                            <i class="fas fa-clock me-1"></i>
                            <?php echo $lesson['duration'] > 0 ? $lesson['duration'] . ' minutes' : 'Self-paced'; ?>
                        </span>
                        <span class="text-muted">
                            Lesson <?php echo $current_index + 1; ?> of <?php echo count($lessons); ?>
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (!empty($lesson['video_url'])): ?>
                        <div class="ratio ratio-16x9 mb-4">
                            <iframe src="<?php echo htmlspecialchars($lesson['video_url']); ?>" allowfullscreen></iframe>
                        </div>
                    <?php endif; ?>
                    
                    <div class="lesson-content">
                        <?php echo nl2br(htmlspecialchars($lesson['content'])); ?>
                    </div>
                </div>
                <div class="card-footer">
                    <div class="d-flex justify-content-between">
                        <?php if ($prev_lesson): ?>
                            <a href="lesson_view.php?id=<?php echo $prev_lesson['id']; ?>" class="btn btn-outline-primary">
                                <i class="fas fa-arrow-left me-1"></i> Previous Lesson
                            </a>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                        
                        <?php if ($next_lesson): ?>
                            <a href="lesson_view.php?id=<?php echo $next_lesson['id']; ?>" class="btn btn-primary">
                                Next Lesson <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        <?php else: ?>
                            <a href="course_detail.php?id=<?php echo $lesson['course_id']; ?>" class="btn btn-success">
                                Complete Course <i class="fas fa-check-circle ms-1"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5>Course Lessons</h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php foreach ($lessons as $index => $l): ?>
                            <a href="lesson_view.php?id=<?php echo $l['id']; ?>" class="list-group-item list-group-item-action <?php echo ($l['id'] == $lesson_id) ? 'active' : ''; ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="fw-bold"><?php echo $index + 1; ?>.</span>
                                        <?php echo htmlspecialchars($l['title']); ?>
                                    </div>
                                    <?php if ($l['id'] == $lesson_id): ?>
                                        <i class="fas fa-play-circle"></i>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header">
                    <h5>Course Progress</h5>
                </div>
                <div class="card-body text-center">
                    <?php
                    $progress = round(($current_index + 1) / count($lessons) * 100);
                    ?>
                    <div class="progress mb-3" style="height: 20px;">
                        <div class="progress-bar" role="progressbar" style="width: <?php echo $progress; ?>%;" aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100"><?php echo $progress; ?>%</div>
                    </div>
                    <p class="text-muted">You have completed <?php echo $current_index + 1; ?> of <?php echo count($lessons); ?> lessons</p>
                    <a href="course_detail.php?id=<?php echo $lesson['course_id']; ?>" class="btn btn-outline-primary w-100">
                        <i class="fas fa-arrow-left me-1"></i> Back to Course
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>