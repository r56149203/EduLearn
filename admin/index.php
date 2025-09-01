<?php
include '../config/config.php';
// include_once '../config.php'
redirectIfNotAdmin();

// Get counts for dashboard
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$users_count = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM courses");
$courses_count = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM quizzes");
$quizzes_count = $stmt->fetch()['count'];

$stmt = $pdo->query("SELECT COUNT(*) as count FROM enrollments");
$enrollments_count = $stmt->fetch()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Educational Platform</title>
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
                        <a class="nav-link active" href="index.php">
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
                    <h2>Admin Dashboard</h2>
                    <div>
                        <span class="me-3">Welcome, <?php echo $_SESSION['name']; ?></span>
                        <a href="../logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
                    </div>
                </div>

                <!-- Stats cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white text-center p-3">
                            <i class="fas fa-users fa-3x mb-2"></i>
                            <h3><?php echo $users_count; ?></h3>
                            <p>Total Users</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white text-center p-3">
                            <i class="fas fa-book fa-3x mb-2"></i>
                            <h3><?php echo $courses_count; ?></h3>
                            <p>Total Courses</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white text-center p-3">
                            <i class="fas fa-tasks fa-3x mb-2"></i>
                            <h3><?php echo $quizzes_count; ?></h3>
                            <p>Total Quizzes</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white text-center p-3">
                            <i class="fas fa-user-graduate fa-3x mb-2"></i>
                            <h3><?php echo $enrollments_count; ?></h3>
                            <p>Total Enrollments</p>
                        </div>
                    </div>
                </div>

                <!-- Recent activity -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Recent Enrollments</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $stmt = $pdo->query("SELECT enrollments.*, users.name as user_name, courses.title as course_title 
                                                    FROM enrollments 
                                                    JOIN users ON enrollments.user_id = users.id 
                                                    JOIN courses ON enrollments.course_id = courses.id 
                                                    ORDER BY enrollments.enrolled_at DESC 
                                                    LIMIT 5");
                                $enrollments = $stmt->fetchAll();
                                ?>
                                
                                <?php if (count($enrollments) > 0): ?>
                                    <div class="list-group">
                                        <?php foreach ($enrollments as $enrollment): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between">
                                                <h6 class="mb-1"><?php echo $enrollment['user_name']; ?></h6>
                                                <small><?php echo date('M d, Y', strtotime($enrollment['enrolled_at'])); ?></small>
                                            </div>
                                            <p class="mb-1">Enrolled in: <?php echo $enrollment['course_title']; ?></p>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No recent enrollments.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Recent Quiz Results</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $stmt = $pdo->query("SELECT quiz_results.*, users.name as user_name, quizzes.title as quiz_title 
                                                    FROM quiz_results 
                                                    JOIN users ON quiz_results.user_id = users.id 
                                                    JOIN quizzes ON quiz_results.quiz_id = quizzes.id 
                                                    ORDER BY quiz_results.submitted_at DESC 
                                                    LIMIT 5");
                                $results = $stmt->fetchAll();
                                ?>
                                
                                <?php if (count($results) > 0): ?>
                                    <div class="list-group">
                                        <?php foreach ($results as $result): 
                                            $percentage = ($result['score'] / $result['total_questions']) * 100;
                                        ?>
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between">
                                                <h6 class="mb-1"><?php echo $result['user_name']; ?></h6>
                                                <small><?php echo date('M d, Y', strtotime($result['submitted_at'])); ?></small>
                                            </div>
                                            <p class="mb-1"><?php echo $result['quiz_title']; ?></p>
                                            <small class="<?php echo $percentage >= 70 ? 'text-success' : ($percentage >= 50 ? 'text-warning' : 'text-danger'); ?>">
                                                Score: <?php echo $result['score']; ?>/<?php echo $result['total_questions']; ?>
                                                (<?php echo number_format($percentage, 1); ?>%)
                                            </small>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No recent quiz results.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>