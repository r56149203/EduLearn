<?php
include '../config/config.php';
redirectIfNotAdmin();

// Handle enrollment deletion
if (isset($_GET['delete'])) {
    $enrollment_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM enrollments WHERE id = ?");
    $stmt->execute([$enrollment_id]);
    header("Location: enrollments.php?deleted=1");
    exit();
}

// Handle status update
if (isset($_GET['update_status'])) {
    $enrollment_id = intval($_GET['id']);
    $new_status = $_GET['status'];
    
    $valid_statuses = ['enrolled', 'in_progress', 'completed'];
    if (in_array($new_status, $valid_statuses)) {
        $stmt = $pdo->prepare("UPDATE enrollments SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $enrollment_id]);
        header("Location: enrollments.php?status_updated=1");
        exit();
    }
}

// Get pagination parameters
$pagination_params = getPaginationParams();
$items_per_page = $pagination_params['items_per_page'];
$current_page = $pagination_params['current_page'];
$offset = $pagination_params['offset'];

// Fetch all enrollments with user and course details with pagination
$query = "SELECT enrollments.*, users.name as user_name, users.email, courses.title as course_title 
          FROM enrollments 
          JOIN users ON enrollments.user_id = users.id 
          JOIN courses ON enrollments.course_id = courses.id 
          ORDER BY enrollments.enrolled_at DESC 
          LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($query);
$stmt->bindValue(1, $items_per_page, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$enrollments = $stmt->fetchAll();

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM enrollments";
$stmt_count = $pdo->query($count_query);
$total_count = $stmt_count->fetch()['total'];

// Generate pagination
$pagination = generatePagination($total_count, $items_per_page, $current_page, 'enrollments.php?' . http_build_query($_GET));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Enrollments - Admin Panel</title>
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
        .status-badge {
            cursor: pointer;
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
                        <a class="nav-link active" href="enrollments.php">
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
                    <h2>Manage Enrollments</h2>
                    <div>
                        <span class="me-3">Welcome, <?php echo $_SESSION['name']; ?></span>
                        <a href="../logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
                    </div>
                </div>

                <?php if (isset($_GET['deleted'])): ?>
                    <div class="alert alert-success">Enrollment deleted successfully.</div>
                <?php endif; ?>
                
                <?php if (isset($_GET['status_updated'])): ?>
                    <div class="alert alert-success">Enrollment status updated successfully.</div>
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
                        <span class="text-muted">Showing <?php echo count($enrollments); ?> of <?php echo $total_count; ?> enrollments</span>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <?php if (count($enrollments) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>User</th>
                                            <th>Email</th>
                                            <th>Course</th>
                                            <th>Enrolled At</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($enrollments as $enrollment): ?>
                                        <tr>
                                            <td><?php echo $enrollment['id']; ?></td>
                                            <td><?php echo htmlspecialchars($enrollment['user_name']); ?></td>
                                            <td><?php echo htmlspecialchars($enrollment['email']); ?></td>
                                            <td><?php echo htmlspecialchars($enrollment['course_title']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($enrollment['enrolled_at'])); ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $enrollment['status'] == 'completed' ? 'success' : 
                                                         ($enrollment['status'] == 'in_progress' ? 'warning' : 'info'); 
                                                ?> status-badge" 
                                                data-bs-toggle="modal" data-bs-target="#statusModal"
                                                data-enrollment-id="<?php echo $enrollment['id']; ?>"
                                                data-current-status="<?php echo $enrollment['status']; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $enrollment['status'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="enrollments.php?delete=<?php echo $enrollment['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this enrollment?')">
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
                                No enrollments found.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="statusModalLabel">Update Enrollment Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="statusForm" method="GET">
                        <input type="hidden" name="id" id="enrollmentId">
                        <div class="mb-3">
                            <label for="statusSelect" class="form-label">Select Status</label>
                            <select class="form-select" id="statusSelect" name="status">
                                <option value="enrolled">Enrolled</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="updateStatus()">Update Status</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function updatePerPage(value) {
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.set('per_page', value);
            urlParams.set('page', 1); // Reset to first page
            window.location.href = 'enrollments.php?' + urlParams.toString();
        }
        
        // Handle status modal
        var statusModal = document.getElementById('statusModal');
        statusModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var enrollmentId = button.getAttribute('data-enrollment-id');
            var currentStatus = button.getAttribute('data-current-status');
            
            document.getElementById('enrollmentId').value = enrollmentId;
            document.getElementById('statusSelect').value = currentStatus;
        });
        
        function updateStatus() {
            document.getElementById('statusForm').action = 'enrollments.php?update_status=1';
            document.getElementById('statusForm').submit();
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>