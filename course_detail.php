<?php
include 'header.php';

// Check if course ID is provided
if (!isset($_GET['id'])) {
    header("Location: course.php");
    exit();
}

$course_id = intval($_GET['id']);

// Fetch course details with error handling
try {
    $stmt = $pdo->prepare("SELECT courses.*, categories.name as category_name 
                          FROM courses 
                          JOIN categories ON courses.category_id = categories.id 
                          WHERE courses.id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();
    
    if (!$course) {
        header("Location: course.php");
        exit();
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error'] = "Unable to load course details. Please try again later.";
    header("Location: course.php");
    exit();
}

// Check if user is enrolled in this course
$is_enrolled = false;
$enrollment_status = 'enrolled';
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
        $stmt->execute([$_SESSION['user_id'], $course_id]);
        $enrollment = $stmt->fetch();
        $is_enrolled = $enrollment !== false;
        
        if ($is_enrolled) {
            $enrollment_status = $enrollment['status'];
        }
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        // Continue without enrollment status
    }
}

// Fetch lessons for this course
try {
    $stmt = $pdo->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY order_number");
    $stmt->execute([$course_id]);
    $lessons = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $lessons = [];
}

// Fetch quizzes for this course
try {
    $stmt = $pdo->prepare("SELECT * FROM quizzes WHERE course_id = ? ORDER BY created_at");
    $stmt->execute([$course_id]);
    $quizzes = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $quizzes = [];
}

// Check completion status for each lesson and quiz
$completed_lessons = [];
$completed_quizzes = [];
$total_completion = 0;

if ($is_enrolled && isset($_SESSION['user_id'])) {
    try {
        // Get completed lessons
        $stmt = $pdo->prepare("SELECT lesson_id FROM user_lesson_progress WHERE user_id = ? AND course_id = ?");
        $stmt->execute([$_SESSION['user_id'], $course_id]);
        $completed_lessons = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Get completed quizzes - check if there's a record with a score
        $stmt = $pdo->prepare("SELECT quiz_id FROM user_quiz_progress WHERE user_id = ? AND course_id = ? AND score IS NOT NULL");
        $stmt->execute([$_SESSION['user_id'], $course_id]);
        $completed_quizzes = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Calculate completion percentage
        $total_items = count($lessons) + count($quizzes);
        if ($total_items > 0) {
            $total_completion = (count($completed_lessons) + count($completed_quizzes)) / $total_items * 100;
            
            // Update enrollment status based on completion
            if ($total_completion == 100 && $enrollment_status != 'completed') {
                $stmt = $pdo->prepare("UPDATE enrollments SET status = 'completed' WHERE user_id = ? AND course_id = ?");
                $stmt->execute([$_SESSION['user_id'], $course_id]);
                $enrollment_status = 'completed';
            } elseif ($total_completion > 0 && $enrollment_status == 'enrolled') {
                $stmt = $pdo->prepare("UPDATE enrollments SET status = 'in_progress' WHERE user_id = ? AND course_id = ?");
                $stmt->execute([$_SESSION['user_id'], $course_id]);
                $enrollment_status = 'in_progress';
            }
        }
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        // Continue without progress data
    }
}
?>

<div class="container mt-5">
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-8">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="course.php">Courses</a></li>
                    <li class="breadcrumb-item"><a href="course.php?category=<?php echo $course['category_id']; ?>"><?php echo $course['category_name']; ?></a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo $course['title']; ?></li>
                </ol>
            </nav>
            
            <?php if (!empty($course['image_url'])): ?>
                <img src="<?php echo htmlspecialchars($course['image_url']); ?>" class="img-fluid rounded mb-4" alt="<?php echo htmlspecialchars($course['title']); ?>" style="max-height: 400px; width: 100%; object-fit: cover;">
            <?php else: ?>
                <img src="https://via.placeholder.com/800x400" class="img-fluid rounded mb-4" alt="<?php echo htmlspecialchars($course['title']); ?>" style="max-height: 400px; width: 100%; object-fit: cover;">
            <?php endif; ?>
            
            <span class="badge bg-primary mb-2"><?php echo $course['category_name']; ?></span>
            <h1 class="mb-3"><?php echo $course['title']; ?></h1>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <span class="h4 text-primary">₹ <?php echo $course['price']; ?></span>
                    <?php if ($course['price'] == 0): ?>
                        <span class="badge bg-success ms-2">Free</span>
                    <?php endif; ?>
                </div>
                <?php if (!$is_enrolled): ?>
                    <form action="enroll_process.php" method="POST">
                        <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <?php echo $course['price'] == 0 ? 'Enroll for Free' : 'Enroll Now'; ?>
                        </button>
                    </form>
                <?php else: ?>
                    <span class="badge bg-<?php 
                        echo $enrollment_status == 'completed' ? 'success' : 
                             ($enrollment_status == 'in_progress' ? 'warning' : 'info'); 
                    ?> p-2">
                        <i class="fas fa-<?php 
                            echo $enrollment_status == 'completed' ? 'check-circle' : 
                                 ($enrollment_status == 'in_progress' ? 'spinner' : 'user'); 
                        ?> me-1"></i> 
                        <?php echo ucfirst(str_replace('_', ' ', $enrollment_status)); ?>
                    </span>
                <?php endif; ?>
            </div>
            
            <?php if ($is_enrolled): ?>
            <div class="progress mb-4" style="height: 20px;">
                <div class="progress-bar" role="progressbar" style="width: <?php echo $total_completion; ?>%;" 
                    aria-valuenow="<?php echo $total_completion; ?>" aria-valuemin="0" aria-valuemax="100">
                    <?php echo round($total_completion); ?>% Complete
                </div>
            </div>
            <?php endif; ?>
            
            <div class="card mb-4">
                <div class="card-header">
                    <h3>Course Description</h3>
                </div>
                <div class="card-body">
                    <p><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                </div>
            </div>
            
            <!-- Lessons Section -->
            <div class="card mb-4">
                <div class="card-header">
                    <h3>Course Content</h3>
                    <p class="mb-0"><?php echo count($lessons); ?> lessons</p>
                </div>
                <div class="card-body p-0">
                    <?php if (count($lessons) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($lessons as $index => $lesson): 
                                $is_completed = in_array($lesson['id'], $completed_lessons);
                            ?>
                                <a href="lesson_view.php?id=<?php echo $lesson['id']; ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h5 class="mb-1">
                                                <?php if ($is_enrolled): ?>
                                                    <span class="me-2 text-<?php echo $is_completed ? 'success' : 'secondary'; ?>">
                                                        <i class="fas fa-<?php echo $is_completed ? 'check-circle' : 'circle'; ?>"></i>
                                                    </span>
                                                <?php endif; ?>
                                                <?php echo $index + 1; ?>. <?php echo htmlspecialchars($lesson['title']); ?>
                                            </h5>
                                            <p class="mb-1 text-muted"><?php echo nl2br(substr(htmlspecialchars($lesson['content']), 0, 100)); ?>...</p>
                                        </div>
                                        <div class="text-end">
                                            <?php if ($lesson['duration'] > 0): ?>
                                                <span class="badge bg-secondary me-2">
                                                    <i class="fas fa-clock me-1"></i><?php echo $lesson['duration']; ?> min
                                                </span>
                                            <?php endif; ?>
                                            <i class="fas fa-chevron-right"></i>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No lessons available yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quizzes Section -->
            <div class="card mb-4">
                <div class="card-header">
                    <h3>Quizzes</h3>
                    <p class="mb-0">Test your knowledge</p>
                </div>
                <div class="card-body p-0">
                    <?php if (count($quizzes) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($quizzes as $quiz): 
                                $is_completed = in_array($quiz['id'], $completed_quizzes);
                                $quiz_score = 0;
                                
                                // Get quiz score if completed
                                if ($is_completed && $is_enrolled) {
                                    try {
                                        $stmt = $pdo->prepare("SELECT score FROM user_quiz_progress WHERE user_id = ? AND quiz_id = ?");
                                        $stmt->execute([$_SESSION['user_id'], $quiz['id']]);
                                        $progress = $stmt->fetch();
                                        $quiz_score = $progress ? $progress['score'] : 0;
                                    } catch (PDOException $e) {
                                        error_log("Database error: " . $e->getMessage());
                                    }
                                }
                            ?>
                                <a href="quiz_confirmation.php?id=<?php echo $quiz['id']; ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h5 class="mb-1">
                                                <?php if ($is_enrolled): ?>
                                                    <span class="me-2 text-<?php echo $is_completed ? 'success' : 'secondary'; ?>">
                                                        <i class="fas fa-<?php echo $is_completed ? 'check-circle' : 'circle'; ?>"></i>
                                                    </span>
                                                <?php endif; ?>
                                                <?php echo htmlspecialchars($quiz['title']); ?>
                                                <?php if ($is_completed): ?>
                                                    <span class="badge bg-info ms-2">Score: <?php echo round($quiz_score); ?>%</span>
                                                <?php endif; ?>
                                            </h5>
                                            <p class="mb-1 text-muted">Test your understanding of the course material</p>
                                        </div>
                                        <div class="text-end">
                                            <span class="badge bg-primary me-2">
                                                <i class="fas fa-clock me-1"></i><?php echo $quiz['duration']; ?> min
                                            </span>
                                            <?php 
                                            try {
                                                // Count questions for this quiz
                                                $stmt_q = $pdo->prepare("SELECT COUNT(*) as question_count FROM questions WHERE quiz_id = ?");
                                                $stmt_q->execute([$quiz['id']]);
                                                $question_count = $stmt_q->fetch()['question_count'];
                                            } catch (PDOException $e) {
                                                error_log("Database error: " . $e->getMessage());
                                                $question_count = 0;
                                            }
                                            ?>
                                            <span class="badge bg-info me-2">
                                                <i class="fas fa-question-circle me-1"></i><?php echo $question_count; ?> questions
                                            </span>
                                            <i class="fas fa-chevron-right"></i>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No quizzes available yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h4>Course Details</h4>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong><i class="fas fa-book me-2"></i>Lessons:</strong>
                        <span class="float-end"><?php echo count($lessons); ?></span>
                    </div>
                    <div class="mb-3">
                        <strong><i class="fas fa-tasks me-2"></i>Quizzes:</strong>
                        <span class="float-end"><?php echo count($quizzes); ?></span>
                    </div>
                    <div class="mb-3">
                        <strong><i class="fas fa-clock me-2"></i>Duration:</strong>
                        <span class="float-end">
                            <?php 
                            $total_duration = 0;
                            foreach ($lessons as $lesson) {
                                $total_duration += $lesson['duration'];
                            }
                            echo $total_duration > 0 ? $total_duration . ' minutes' : 'Self-paced';
                            ?>
                        </span>
                    </div>
                    <div class="mb-3">
                        <strong><i class="fas fa-chart-line me-2"></i>Level:</strong>
                        <span class="float-end">All Levels</span>
                    </div>
                    <div class="mb-3">
                        <strong><i class="fas fa-language me-2"></i>Language:</strong>
                        <span class="float-end">English</span>
                    </div>
                    <hr>
                    <div class="text-center">
                        <?php if (!$is_enrolled): ?>
                            <form action="enroll_process.php" method="POST">
                                <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                                <button type="submit" class="btn btn-primary w-100">
                                    <?php echo $course['price'] == 0 ? 'Enroll for Free' : 'Enroll Now'; ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-1"></i> You are enrolled in this course
                            </div>
                            <?php if (count($lessons) > 0): ?>
                                <a href="lesson_view.php?id=<?php echo $lessons[0]['id']; ?>" class="btn btn-success w-100">
                                    Continue Learning
                                </a>
                            <?php else: ?>
                                <button class="btn btn-success w-100" disabled>
                                    No Lessons Available
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h4>About Instructor</h4>
                </div>
                <div class="card-body text-center">
                    <img src="https://via.placeholder.com/100" class="rounded-circle mb-3" alt="Instructor">
                    <h5>Course Instructor</h5>
                    <p class="text-muted">Expert in this field with years of experience</p>
                    <div class="d-flex justify-content-center">
                        <a href="#" class="btn btn-outline-primary btn-sm me-2"><i class="fas fa-globe"></i></a>
                        <a href="#" class="btn btn-outline-primary btn-sm me-2"><i class="fab fa-linkedin"></i></a>
                        <a href="#" class="btn btn-outline-primary btn-sm"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>