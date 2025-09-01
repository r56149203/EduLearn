<?php
include '../config/config.php';

// Check if question ID is provided
if (!isset($_GET['id'])) {
    header("Location: questions.php");
    exit();
}

$question_id = intval($_GET['id']);

// Fetch question details
$stmt = $pdo->prepare("SELECT * FROM questions WHERE id = ?");
$stmt->execute([$question_id]);
$question = $stmt->fetch();

if (!$question) {
    header("Location: questions.php");
    exit();
}

// Fetch quizzes for dropdown
$stmt = $pdo->query("SELECT quizzes.*, courses.title as course_title 
                    FROM quizzes 
                    JOIN courses ON quizzes.course_id = courses.id 
                    ORDER BY courses.title, quizzes.title");
$quizzes = $stmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $quiz_id = intval($_POST['quiz_id']);
    $question_text = trim($_POST['question_text']);
    $option_a = trim($_POST['option_a']);
    $option_b = trim($_POST['option_b']);
    $option_c = trim($_POST['option_c']);
    $option_d = trim($_POST['option_d']);
    $correct_answer = $_POST['correct_answer'];
    
    // Validate inputs
    if (empty($question_text) || empty($option_a) || empty($option_b) || empty($correct_answer) || empty($quiz_id)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Update question
        $stmt = $pdo->prepare("UPDATE questions SET quiz_id = ?, question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_answer = ? WHERE id = ?");
        
        if ($stmt->execute([$quiz_id, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $question_id])) {
            $success = 'Question updated successfully.';
            // Refresh question data
            $stmt = $pdo->prepare("SELECT * FROM questions WHERE id = ?");
            $stmt->execute([$question_id]);
            $question = $stmt->fetch();
        } else {
            $error = 'Something went wrong. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Question - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #f8f9fa;
            border-right: 1px solid #dee2e6;
        }
        .sidebar .nav-link {
            color: #333;
            padding: 0.5rem 1rem;
        }
        .sidebar .nav-link.active {
            background-color: #0d6efd;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar py-3">
                <h4 class="text-center mb-4">Admin Panel</h4>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users me-2"></i> Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="categories.php">
                            <i class="fas fa-folder me-2"></i> Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="courses.php">
                            <i class="fas fa-book me-2"></i> Courses
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="lessons.php">
                            <i class="fas fa-play-circle me-2"></i> Lessons
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="quizzes.php">
                            <i class="fas fa-tasks me-2"></i> Quizzes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="questions.php">
                            <i class="fas fa-question-circle me-2"></i> Questions
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="enrollments.php">
                            <i class="fas fa-user-graduate me-2"></i> Enrollments
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="results.php">
                            <i class="fas fa-chart-bar me-2"></i> Results
                        </a>
                    </li>
                    <li class="nav-item mt-3">
    <a class="nav-link" href="../index.php">
        <i class="fas fa-arrow-left me-2"></i> Back to Site
    </a>
</li>
</ul>
</div>

<!-- Main content -->
<div class="col-md-9 col-lg-10 py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Edit Question</h2>
        <div>
            <span class="me-3">Welcome, <?php echo $_SESSION['name']; ?></span>
            <a href="../logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="quiz_id" class="form-label">Quiz</label>
                    <select class="form-select" id="quiz_id" name="quiz_id" required>
                        <option value="">Select Quiz</option>
                        <?php foreach ($quizzes as $quiz): ?>
                            <option value="<?php echo $quiz['id']; ?>" <?php echo ($question['quiz_id'] == $quiz['id']) ? 'selected' : ''; ?>>
                                <?php echo $quiz['course_title'] . ' - ' . $quiz['title']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="question_text" class="form-label">Question Text</label>
                    <textarea class="form-control" id="question_text" name="question_text" rows="3" required><?php echo htmlspecialchars($question['question_text']); ?></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="option_a" class="form-label">Option A</label>
                            <input type="text" class="form-control" id="option_a" name="option_a" value="<?php echo htmlspecialchars($question['option_a']); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="option_b" class="form-label">Option B</label>
                            <input type="text" class="form-control" id="option_b" name="option_b" value="<?php echo htmlspecialchars($question['option_b']); ?>" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="option_c" class="form-label">Option C (Optional)</label>
                            <input type="text" class="form-control" id="option_c" name="option_c" value="<?php echo htmlspecialchars($question['option_c']); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="option_d" class="form-label">Option D (Optional)</label>
                            <input type="text" class="form-control" id="option_d" name="option_d" value="<?php echo htmlspecialchars($question['option_d']); ?>">
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="correct_answer" class="form-label">Correct Answer</label>
                    <select class="form-select" id="correct_answer" name="correct_answer" required>
                        <option value="">Select Correct Answer</option>
                        <option value="a" <?php echo ($question['correct_answer'] == 'a') ? 'selected' : ''; ?>>Option A</option>
                        <option value="b" <?php echo ($question['correct_answer'] == 'b') ? 'selected' : ''; ?>>Option B</option>
                        <option value="c" <?php echo ($question['correct_answer'] == 'c') ? 'selected' : ''; ?>>Option C</option>
                        <option value="d" <?php echo ($question['correct_answer'] == 'd') ? 'selected' : ''; ?>>Option D</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Update Question</button>
                <a href="questions.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>