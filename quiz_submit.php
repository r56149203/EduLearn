<?php
include 'config/config.php';
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['quiz_id'])) {
    $quiz_id = intval($_POST['quiz_id']);
    $user_id = $_SESSION['user_id'];
    
    // Get answers from session for this specific quiz
    $user_answers = isset($_SESSION['quiz_answers'][$quiz_id]) ? $_SESSION['quiz_answers'][$quiz_id] : [];
    
    // Fetch questions for this quiz
    $stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ?");
    $stmt->execute([$quiz_id]);
    $questions = $stmt->fetchAll();
    
    $score = 0;
    $total_questions = count($questions);
    
    // Calculate score
    foreach ($questions as $question) {
        $answer_key = "answer_" . $question['id'];
        if (isset($user_answers[$answer_key]) && $user_answers[$answer_key] == $question['correct_answer']) {
            $score++;
        }
    }
    
    // Get course_id from the quiz
    $stmt = $pdo->prepare("SELECT course_id FROM quizzes WHERE id = ?");
    $stmt->execute([$quiz_id]);
    $quiz_data = $stmt->fetch();
    $course_id = $quiz_data['course_id'];
    
    // Save quiz result
    $stmt = $pdo->prepare("INSERT INTO quiz_results (user_id, quiz_id, score, total_questions) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $quiz_id, $score, $total_questions]);
    
    // Save to user_quiz_progress table
    try {
        $stmt = $pdo->prepare("INSERT INTO user_quiz_progress (user_id, quiz_id, course_id, score) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $quiz_id, $course_id, $score]);
    } catch (PDOException $e) {
        // If there's a duplicate entry error, update the existing record instead
        if ($e->getCode() == 23000) { // SQLSTATE code for integrity constraint violation
            $stmt = $pdo->prepare("UPDATE user_quiz_progress SET score = ?, attempted_at = CURRENT_TIMESTAMP WHERE user_id = ? AND quiz_id = ?");
            $stmt->execute([$score, $user_id, $quiz_id]);
        } else {
            error_log("Database error: " . $e->getMessage());
        }
    }
    
    // Store answers in session for results page
    $_SESSION['quiz_submitted_answers'] = $user_answers;
    
    // Clear session answers and timer for this quiz
    unset($_SESSION['quiz_answers'][$quiz_id]);
    unset($_SESSION['quiz_timer'][$quiz_id]);
    
    // Redirect to result page
    header("Location: quiz_result.php?quiz_id=$quiz_id&score=$score&total=$total_questions");
    exit();
} else {
    header("Location: quiz.php");
    exit();
}
?>