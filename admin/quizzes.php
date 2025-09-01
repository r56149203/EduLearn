<?php
include '../config/config.php';
redirectIfNotAdmin();

// Handle quiz deletion
if (isset($_GET['delete'])) {
    $quiz_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM quizzes WHERE id = ?");
    $stmt->execute([$quiz_id]);
    header("Location: quizzes.php?deleted=1");
    exit();
}

// Get pagination parameters
$pagination_params = getPaginationParams();
$items_per_page = $pagination_params['items_per_page'];
$current_page = $pagination_params['current_page'];
$offset = $pagination_params['offset'];

// Fetch all quizzes with course names and question counts with pagination
$query = "SELECT quizzes.*, courses.title as course_title, 
          (SELECT COUNT(*) FROM questions WHERE questions.quiz_id = quizzes.id) as question_count
          FROM quizzes 
          JOIN courses ON quizzes.course_id = courses.id 
          ORDER BY quizzes.created_at DESC 
          LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($query);
$stmt->bindValue(1, $items_per_page, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$quizzes = $stmt->fetchAll();

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM quizzes";
$stmt_count = $pdo->query($count_query);
$total_count = $stmt_count->fetch()['total'];

// Generate pagination
$pagination = generatePagination($total_count, $items_per_page, $current_page, 'quizzes.php?' . http_build_query($_GET));

// Fetch courses for dropdown
$stmt_courses = $pdo->query("SELECT * FROM courses ORDER BY title");
$courses = $stmt_courses->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Quizzes - Admin Panel</title>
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
                        <a class="nav-link active" href="quizzes.php">
                            <i class="fas fa-tasks me-2"></i> Quizzes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="questions.php">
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
                    <h2>Manage Quizzes</h2>
                    <div>
                        <span class="me-3">Welcome, <?php echo $_SESSION['name']; ?></span>
                        <a href="../logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
                    </div>
                </div>

                <?php if (isset($_GET['deleted'])): ?>
                    <div class="alert alert-success">Quiz deleted successfully.</div>
                <?php endif; ?>

                <div class="d-flex justify-content-between mb-3">
                    <a href="quiz_add.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i> Add New Quiz
                    </a>
                    <div class="d-flex align-items-center">
                        <span class="me-2 text-muted">Per Page:</span>
                        <select class="form-select form-select-sm" id="per_page" name="per_page" onchange="updatePerPage(this.value)" style="width: auto;">
                            <option value="10" <?php echo $items_per_page == 10 ? 'selected' : ''; ?>>10</option>
                            <option value="25" <?php echo $items_per_page == 25 ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo $items_per_page == 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $items_per_page == 100 ? 'selected' : ''; ?>>100</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <span class="text-muted">Showing <?php echo count($quizzes); ?> of <?php echo $total_count; ?> quizzes</span>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Title</th>
                                        <th>Course</th>
                                        <th>Questions</th>
                                        <th>Duration (min)</th>
                                        <th>Created At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($quizzes as $quiz): ?>
                                    <tr>
                                        <td><?php echo $quiz['id']; ?></td>
                                        <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                                        <td><?php echo htmlspecialchars($quiz['course_title']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $quiz['question_count'] > 0 ? 'success' : 'warning'; ?>">
                                                <?php echo $quiz['question_count']; ?> Questions
                                            </span>
                                        </td>
                                        <td><?php echo $quiz['duration']; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($quiz['created_at'])); ?></td>
                                        <td>
                                            <a href="quiz_edit.php?id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="quizzes.php?delete=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this quiz?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            <a href="questions.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-question-circle"></i> Questions
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php echo $pagination; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function updatePerPage(value) {
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.set('per_page', value);
            urlParams.set('page', 1); // Reset to first page
            window.location.href = 'quizzes.php?' + urlParams.toString();
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>