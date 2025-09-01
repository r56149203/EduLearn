<?php
session_start();
require_once 'config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = 'Please login to enroll in courses';
    header("Location: login.php");
    exit();
}

// Check if course ID is provided
if (!isset($_POST['course_id'])) {
    $_SESSION['error'] = 'Course not specified';
    header("Location: course.php");
    exit();
}

$course_id = intval($_POST['course_id']);
$user_id = $_SESSION['user_id'];

// Check if user is already enrolled
$stmt = $pdo->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$user_id, $course_id]);

if ($stmt->fetch()) {
    $_SESSION['info'] = 'You are already enrolled in this course';
    header("Location: course_detail.php?id=" . $course_id);
    exit();
}

// Fetch course details to check if it's free
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    $_SESSION['error'] = 'Course not found';
    header("Location: course.php");
    exit();
}

// For paid courses, you would typically redirect to a payment page
// For this example, we'll assume all courses are free
if ($course['price'] > 0) {
    $_SESSION['error'] = 'Payment processing not implemented yet';
    header("Location: course_detail.php?id=" . $course_id);
    exit();
}

// Enroll the user
$stmt = $pdo->prepare("INSERT INTO enrollments (user_id, course_id, enrolled_at) VALUES (?, ?, NOW())");
if ($stmt->execute([$user_id, $course_id])) {
    $_SESSION['success'] = 'Successfully enrolled in the course!';
    header("Location: course_detail.php?id=" . $course_id);
    exit();
} else {
    $_SESSION['error'] = 'Failed to enroll in the course. Please try again.';
    header("Location: course_detail.php?id=" . $course_id);
    exit();
}