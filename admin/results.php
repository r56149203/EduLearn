<?php
include '../config/config.php';
redirectIfNotAdmin();

// Handle result deletion
if (isset($_GET['delete'])) {
    $result_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM quiz_results WHERE id = ?");
    $stmt->execute([$result_id]);
    header("Location: results.php?deleted=1");
    exit();
}

// Get pagination parameters
$pagination_params = getPaginationParams();
$items_per_page = $pagination_params['items_per_page'];
$current_page = $pagination_params['current_page'];
$offset = $pagination_params['offset'];

// Fetch all quiz results with user and quiz details with pagination
$query = "SELECT quiz_results.*, users.name as user_name, quizzes.title as quiz_title, courses.title as course_title 
          FROM quiz_results 
          JOIN users ON quiz_results.user_id = users.id 
          JOIN quizzes ON quiz_results.quiz_id = quizzes.id 
          JOIN courses ON quizzes.course_id = courses.id 
          ORDER BY quiz_results.submitted_at DESC 
          LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($query);
$stmt->bindValue(1, $items_per_page, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$results = $stmt->fetchAll();

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM quiz_results";
$stmt_count = $pdo->query($count_query);
$total_count = $stmt_count->fetch()['total'];

// Generate pagination
$pagination = generatePagination($total_count, $items_per_page, $current_page, 'results.php?' . http_build_query($_GET));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Results - Admin Panel</title>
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
                        <a class="nav-link active" href="results.php">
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
                    <h2>Manage Quiz Results</h2>
                    <div>
                        <span class="me-3">Welcome, <?php echo $_SESSION['name']; ?></span>
                        <a href="../logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
                    </div>
                </div>

                <?php if (isset($_GET['deleted'])): ?>
                    <div class="alert alert-success">Result deleted successfully.</div>
                <?php endif; ?>

                <div class="d-flex justify-content-between mb-3">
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
                        <span class="text-muted">Showing <?php echo count($results); ?> of <?php echo $total_count; ?> results</span>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <?php if (count($results) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>User</th>
                                            <th>Quiz</th>
                                            <th>Course</th>
                                            <th>Score</th>
                                            <th>Submitted At</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($results as $result): 
                                            $percentage = ($result['score'] / $result['total_questions']) * 100;
                                        ?>
                                        <tr>
                                            <td><?php echo $result['id']; ?></td>
                                            <td><?php echo htmlspecialchars($result['user_name']); ?></td>
                                            <td><?php echo htmlspecialchars($result['quiz_title']); ?></td>
                                            <td><?php echo htmlspecialchars($result['course_title']); ?></td>
                                            <td>
                                                <span class="<?php echo $percentage >= 70 ? 'text-success' : ($percentage >= 50 ? 'text-warning' : 'text-danger'); ?>">
                                                    <?php echo $result['score']; ?>/<?php echo $result['total_questions']; ?>
                                                    (<?php echo number_format($percentage, 1); ?>%)
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y H:i', strtotime($result['submitted_at'])); ?></td>
                                            <td>
                                                <a href="results.php?delete=<?php echo $result['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this result?')">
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
                                No quiz results found.
                            </div>
                        <?php endif; ?>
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
            window.location.href = 'results.php?' + urlParams.toString();
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>