<?php
include '../config/config.php';
redirectIfNotAdmin();

// Get quiz ID if specified
$quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;

// Handle question deletion
if (isset($_GET['delete'])) {
    $question_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
    $stmt->execute([$question_id]);
    header("Location: questions.php?deleted=1&quiz_id=$quiz_id");
    exit();
}

// Get pagination parameters
$pagination_params = getPaginationParams();
$items_per_page = $pagination_params['items_per_page'];
$current_page = $pagination_params['current_page'];
$offset = $pagination_params['offset'];

// Build query with filters
$query = "SELECT questions.*, quizzes.title as quiz_title, courses.title as course_title 
          FROM questions 
          JOIN quizzes ON questions.quiz_id = quizzes.id 
          JOIN courses ON quizzes.course_id = courses.id 
          WHERE 1=1";
$count_query = "SELECT COUNT(*) as total 
                FROM questions 
                JOIN quizzes ON questions.quiz_id = quizzes.id 
                JOIN courses ON quizzes.course_id = courses.id 
                WHERE 1=1";
$params = [];
$count_params = [];

if ($quiz_id > 0) {
    $query .= " AND questions.quiz_id = ?";
    $count_query .= " AND questions.quiz_id = ?";
    $params[] = $quiz_id;
    $count_params[] = $quiz_id;
}

// Add ordering and pagination
$query .= " ORDER BY questions.id LIMIT ? OFFSET ?";
$params[] = $items_per_page;
$params[] = $offset;

// Get total count for pagination
$stmt_count = $pdo->prepare($count_query);
$stmt_count->execute($count_params);
$total_count = $stmt_count->fetch()['total'];

// Fetch questions with filters and pagination
$stmt = $pdo->prepare($query);
foreach ($params as $key => $param) {
    $param_type = is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR;
    $stmt->bindValue($key + 1, $param, $param_type);
}
$stmt->execute();
$questions = $stmt->fetchAll();

// Generate pagination
$pagination = generatePagination($total_count, $items_per_page, $current_page, 'questions.php?' . http_build_query($_GET));

// Fetch quizzes for dropdown
$stmt_quizzes = $pdo->query("SELECT quizzes.*, courses.title as course_title 
                            FROM quizzes 
                            JOIN courses ON quizzes.course_id = courses.id 
                            ORDER BY courses.title, quizzes.title");
$quizzes = $stmt_quizzes->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Questions - Admin Panel</title>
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
                    <h2>Manage Questions</h2>
                    <div>
                        <span class="me-3">Welcome, <?php echo $_SESSION['name']; ?></span>
                        <a href="../logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
                    </div>
                </div>

                <?php if (isset($_GET['deleted'])): ?>
                    <div class="alert alert-success">Question deleted successfully.</div>
                <?php endif; ?>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Filter Questions</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="quiz_id" class="form-label">Filter by Quiz</label>
                                        <select class="form-select" id="quiz_id" name="quiz_id" onchange="this.form.submit()">
                                            <option value="0">All Quizzes</option>
                                            <?php foreach ($quizzes as $quiz): ?>
                                                <option value="<?php echo $quiz['id']; ?>" <?php echo ($quiz_id == $quiz['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($quiz['course_title'] . ' - ' . $quiz['title']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label for="per_page" class="form-label">Per Page</label>
                                        <select class="form-select" id="per_page" name="per_page" onchange="this.form.submit()">
                                            <option value="10" <?php echo $items_per_page == 10 ? 'selected' : ''; ?>>10</option>
                                            <option value="25" <?php echo $items_per_page == 25 ? 'selected' : ''; ?>>25</option>
                                            <option value="50" <?php echo $items_per_page == 50 ? 'selected' : ''; ?>>50</option>
                                            <option value="100" <?php echo $items_per_page == 100 ? 'selected' : ''; ?>>100</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <a href="questions.php" class="btn btn-secondary">Clear Filters</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="d-flex justify-content-between mb-3">
                    <a href="question_add.php<?php echo $quiz_id ? '?quiz_id=' . $quiz_id : ''; ?>" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i> Add New Question
                    </a>
                    <div>
                        <span class="text-muted">Showing <?php echo count($questions); ?> of <?php echo $total_count; ?> questions</span>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <?php if (count($questions) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Question</th>
                                            <th>Quiz</th>
                                            <th>Course</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($questions as $question): ?>
                                        <tr>
                                            <td><?php echo $question['id']; ?></td>
                                            <td><?php echo substr(htmlspecialchars($question['question_text']), 0, 100); ?>...</td>
                                            <td><?php echo htmlspecialchars($question['quiz_title']); ?></td>
                                            <td><?php echo htmlspecialchars($question['course_title']); ?></td>
                                            <td>
                                                <a href="question_edit.php?id=<?php echo $question['id']; ?>" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="questions.php?delete=<?php echo $question['id']; ?>&quiz_id=<?php echo $quiz_id; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this question?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <?php echo $pagination; ?>
                        <?php else: ?>
                            <div class="alert alert-info">
                                No questions found.
                                <a href="question_add.php<?php echo $quiz_id ? '?quiz_id=' . $quiz_id : ''; ?>" class="alert-link">Add a question</a> to get started.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>