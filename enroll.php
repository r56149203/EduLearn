<?php
require_once 'config/config.php';
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['course_id'])) {
    $course_id = intval($_POST['course_id']);
    $user_id = $_SESSION['user_id'];
    
    // Check if already enrolled
    $stmt = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$user_id, $course_id]);
    
    if ($stmt->rowCount() == 0) {
        // Enroll the user
        $stmt = $pdo->prepare("INSERT INTO enrollments (user_id, course_id) VALUES (?, ?)");
        $stmt->execute([$user_id, $course_id]);
    }
    
    // Redirect to course detail page
    header("Location: course_detail.php?id=$course_id");
    exit();
} else {
    header("Location: course.php");
    exit();
}
?>