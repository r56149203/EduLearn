<?php
include 'header.php';

// Check if quiz ID is provided
if (!isset($_GET['id'])) {
    header("Location: quiz.php");
    exit();
}

$quiz_id = intval($_GET['id']);

// Fetch quiz details
$stmt = $pdo->prepare("SELECT quizzes.*, courses.title as course_title 
                      FROM quizzes 
                      JOIN courses ON quizzes.course_id = courses.id 
                      WHERE quizzes.id = ?");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    header("Location: quiz.php");
    exit();
}

// Check if user is enrolled in this course
$is_enrolled = false;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$_SESSION['user_id'], $quiz['course_id']]);
    $is_enrolled = $stmt->fetch() !== false;
}

// Count questions for this quiz
$stmt = $pdo->prepare("SELECT COUNT(*) as question_count FROM questions WHERE quiz_id = ?");
$stmt->execute([$quiz_id]);
$question_count = $stmt->fetch()['question_count'];

// Check if user has already taken this quiz
$has_taken = false;
$previous_score = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM quiz_results WHERE user_id = ? AND quiz_id = ?");
    $stmt->execute([$_SESSION['user_id'], $quiz_id]);
    $previous_result = $stmt->fetch();
    $has_taken = $previous_result !== false;
    if ($has_taken) {
        $previous_score = $previous_result['score'];
    }
}
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="quiz.php">Quizzes</a></li>
                    <li class="breadcrumb-item"><a href="course_detail.php?id=<?php echo $quiz['course_id']; ?>"><?php echo $quiz['course_title']; ?></a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo $quiz['title']; ?></li>
                </ol>
            </nav>
            
            <div class="card">
                <div class="card-header text-center">
                    <h2><?php echo htmlspecialchars($quiz['title']); ?></h2>
                    <p class="mb-0">Course: <?php echo $quiz['course_title']; ?></p>
                </div>
                <div class="card-body">
                    <?php if (!$is_enrolled): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            You need to be enrolled in the course to take this quiz.
                            <a href="course_detail.php?id=<?php echo $quiz['course_id']; ?>" class="alert-link">Enroll now</a>
                        </div>
                    <?php elseif ($has_taken): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            You have already taken this quiz. Your score: <strong><?php echo $previous_score; ?>/<?php echo $question_count; ?></strong>
                        </div>
                    <?php endif; ?>
                    
                    <div class="quiz-info">
                        <div class="row text-center mb-4">
                            <div class="col-md-4">
                                <div class="border rounded p-3">
                                    <i class="fas fa-question-circle fa-2x text-primary mb-2"></i>
                                    <h4><?php echo $question_count; ?></h4>
                                    <p class="text-muted mb-0">Questions</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3">
                                    <i class="fas fa-clock fa-2x text-primary mb-2"></i>
                                    <h4><?php echo $quiz['duration']; ?></h4>
                                    <p class="text-muted mb-0">Minutes</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3">
                                    <i class="fas fa-graduation-cap fa-2x text-primary mb-2"></i>
                                    <h4>70%</h4>
                                    <p class="text-muted mb-0">Passing Score</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="instructions">
                            <h4>Instructions</h4>
                            <ul class="list-group list-group-flush mb-4">
                                <li class="list-group-item">• This quiz contains <?php echo $question_count; ?> multiple-choice questions</li>
                                <li class="list-group-item">• You have <?php echo $quiz['duration']; ?> minutes to complete the quiz</li>
                                <li class="list-group-item">• Each question has only one correct answer</li>
                                <li class="list-group-item">• You must score at least 70% to pass the quiz</li>
                                <li class="list-group-item">• You cannot pause the quiz once started</li>
                            </ul>
                        </div>
                        
                        <?php if ($is_enrolled && !$has_taken): ?>
                            <div class="text-center mt-4">
                                <a href="quiz_start.php?id=<?php echo $quiz_id; ?>" class="btn btn-primary btn-lg">
                                    <i class="fas fa-play-circle me-2"></i> Start Quiz
                                </a>
                            </div>
                        <?php elseif ($is_enrolled && $has_taken): ?>
                            <div class="text-center mt-4">
                                <a href="quiz_start.php?id=<?php echo $quiz_id; ?>" class="btn btn-outline-primary me-2">
                                    <i class="fas fa-redo me-2"></i> Retake Quiz
                                </a>
                                <a href="course_detail.php?id=<?php echo $quiz['course_id']; ?>" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i> Back to Course
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>