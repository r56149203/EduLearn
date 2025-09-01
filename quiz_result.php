<?php
include 'config/config.php';
redirectIfNotLoggedIn();

// Function to convert image URLs to img tags
function displayContent($text) {
    // Check if the text is a URL to an image file
    $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
    $url_pattern = '/https?:\/\/[^\s]+?\.(' . implode('|', $image_extensions) . ')/i';
    
    if (preg_match($url_pattern, $text, $matches)) {
        return '<img src="' . htmlspecialchars($matches[0]) . '" class="img-fluid mb-2" style="max-height: 200px;">';
    }
    
    // Return regular text with proper escaping
    return nl2br(htmlspecialchars($text));
}

// Initialize variables with default values
$quiz_id = 0;
$score = 0;
$total = 0;
$percentage = 0;
$quiz = ['title' => 'Unknown Quiz'];
$questions = [];
$user_answers = [];

if (isset($_GET['quiz_id']) && isset($_GET['score']) && isset($_GET['total'])) {
    $quiz_id = intval($_GET['quiz_id']);
    $score = intval($_GET['score']);
    $total = intval($_GET['total']);
    $percentage = $total > 0 ? ($score / $total) * 100 : 0;

    // Fetch quiz details
    try {
        $stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
        $stmt->execute([$quiz_id]);
        $quiz = $stmt->fetch();
        
        // If quiz not found, set default title
        if (!$quiz) {
            $quiz = ['title' => 'Unknown Quiz'];
        }
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $quiz = ['title' => 'Unknown Quiz'];
    }

    // Fetch questions with correct answers
    try {
        $stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ?");
        $stmt->execute([$quiz_id]);
        $questions = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $questions = [];
    }

    // Get user's submitted answers from session
    $user_answers = isset($_SESSION['quiz_submitted_answers']) ? $_SESSION['quiz_submitted_answers'] : [];

    // Clear the session answers after use
    unset($_SESSION['quiz_submitted_answers']);
} else {
    header("Location: quiz.php");
    exit();
}
?>

<?php include 'header.php'; ?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h3 class="text-center">Quiz Results</h3>
                </div>
                <div class="card-body text-center">
                    <h4><?php echo htmlspecialchars($quiz['title']); ?></h4>
                    
                    <div class="my-4">
                        <h1 class="display-4 <?php echo $percentage >= 70 ? 'text-success' : ($percentage >= 50 ? 'text-warning' : 'text-danger'); ?>">
                            <?php echo $score; ?>/<?php echo $total; ?>
                        </h1>
                        <h5><?php echo number_format($percentage, 2); ?>%</h5>
                        
                        <?php if ($percentage >= 70): ?>
                            <div class="alert alert-success mt-3">
                                <strong>Congratulations!</strong> You passed the quiz.
                            </div>
                        <?php elseif ($percentage >= 50): ?>
                            <div class="alert alert-warning mt-3">
                                <strong>Good attempt!</strong> You can do better with more practice.
                            </div>
                        <?php else: ?>
                            <div class="alert alert-danger mt-3">
                                <strong>Try again!</strong> Review the material and attempt the quiz again.
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <a href="quiz.php" class="btn btn-primary me-2">Back to Quizzes</a>
                    <?php if ($quiz_id > 0): ?>
                        <a href="quiz_start.php?id=<?php echo $quiz_id; ?>" class="btn btn-outline-primary">Retry Quiz</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!empty($questions)): ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h5>Question Review</h5>
                </div>
                <div class="card-body">
                    <?php foreach ($questions as $index => $question): 
                        $answer_key = "answer_" . $question['id'];
                        $user_answer = isset($user_answers[$answer_key]) ? $user_answers[$answer_key] : 'not_answered';
                        $is_correct = $user_answer == $question['correct_answer'];
                    ?>
                    <div class="question mb-4 p-3 <?php echo $is_correct ? 'bg-light' : 'bg-danger bg-opacity-10'; ?>">
                        <h6>Question <?php echo $index + 1; ?>:</h6>
                        <div class="question-text"><?php echo displayContent($question['question_text']); ?></div>
                        
                        <div class="options mt-3">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" disabled <?php echo $user_answer == 'a' ? 'checked' : ''; ?>>
                                <label class="form-check-label <?php echo $question['correct_answer'] == 'a' ? 'text-success fw-bold' : ''; ?>">
                                    <?php echo displayContent($question['option_a']); ?>
                                    <?php if ($question['correct_answer'] == 'a'): ?>
                                        <i class="fas fa-check ms-2"></i>
                                    <?php endif; ?>
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" disabled <?php echo $user_answer == 'b' ? 'checked' : ''; ?>>
                                <label class="form-check-label <?php echo $question['correct_answer'] == 'b' ? 'text-success fw-bold' : ''; ?>">
                                    <?php echo displayContent($question['option_b']); ?>
                                    <?php if ($question['correct_answer'] == 'b'): ?>
                                        <i class="fas fa-check ms-2"></i>
                                    <?php endif; ?>
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" disabled <?php echo $user_answer == 'c' ? 'checked' : ''; ?>>
                                <label class="form-check-label <?php echo $question['correct_answer'] == 'c' ? 'text-success fw-bold' : ''; ?>">
                                    <?php echo displayContent($question['option_c']); ?>
                                    <?php if ($question['correct_answer'] == 'c'): ?>
                                        <i class="fas fa-check ms-2"></i>
                                    <?php endif; ?>
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" disabled <?php echo $user_answer == 'd' ? 'checked' : ''; ?>>
                                <label class="form-check-label <?php echo $question['correct_answer'] == 'd' ? 'text-success fw-bold' : ''; ?>">
                                    <?php echo displayContent($question['option_d']); ?>
                                    <?php if ($question['correct_answer'] == 'd'): ?>
                                        <i class="fas fa-check ms-2"></i>
                                    <?php endif; ?>
                                </label>
                            </div>
                        </div>
                        
                        <?php if (!$is_correct): ?>
                            <div class="alert alert-danger mt-2">
                                <strong>Your answer:</strong> 
                                <?php 
                                if ($user_answer == 'not_answered') {
                                    echo 'Not answered';
                                } else {
                                    $option_text = '';
                                    switch ($user_answer) {
                                        case 'a': $option_text = $question['option_a']; break;
                                        case 'b': $option_text = $question['option_b']; break;
                                        case 'c': $option_text = $question['option_c']; break;
                                        case 'd': $option_text = $question['option_d']; break;
                                        default: $option_text = 'Invalid answer';
                                    }
                                    echo displayContent($option_text);
                                }
                                ?>
                            </div>
                            <div class="alert alert-success mt-2">
                                <strong>Correct answer:</strong> 
                                <?php 
                                $correct_option_text = '';
                                switch ($question['correct_answer']) {
                                    case 'a': $correct_option_text = $question['option_a']; break;
                                    case 'b': $correct_option_text = $question['option_b']; break;
                                    case 'c': $correct_option_text = $question['option_c']; break;
                                    case 'd': $correct_option_text = $question['option_d']; break;
                                }
                                echo displayContent($correct_option_text);
                                ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success mt-2">
                                <strong>Correct!</strong> Your answer is right.
                            </div>
                        <?php endif; ?>
                    </div>
                    <hr>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php else: ?>
                <div class="alert alert-info mt-4">
                    No question details available for review.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>