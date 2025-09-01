<?php
include 'header.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

// Fetch user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Function to generate a profile picture with initial and random color
function generateProfilePicture($name) {
    // Get the first letter of the name
    $initial = strtoupper(substr($name, 0, 1));
    
    // Generate a consistent random color based on the initial
    $colors = [
        '#FF6B6B', '#4ECDC4', '#45B7D1', '#F9A826', '#6C5CE7',
        '#00B894', '#FD79A8', '#E17055', '#0984E3', '#00CEC9',
        '#FDCB6E', '#636E72', '#74B9FF', '#55EFC4', '#A29BFE'
    ];
    
    // Use the character code to get a consistent color for the same initial
    $charCode = ord($initial);
    $colorIndex = $charCode % count($colors);
    $backgroundColor = $colors[$colorIndex];
    
    // Create SVG with the initial and background color
    $svg = '<svg width="150" height="150" xmlns="http://www.w3.org/2000/svg">
        <rect width="150" height="150" fill="' . $backgroundColor . '" rx="75"/>
        <text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" 
              font-family="Arial, sans-serif" font-size="60" font-weight="bold" 
              fill="white">' . $initial . '</text>
    </svg>';
    
    // Return the SVG as a data URI
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

// Pagination for enrolled courses
$courses_per_page = 5;
$courses_page = isset($_GET['courses_page']) ? max(1, intval($_GET['courses_page'])) : 1;
$courses_offset = ($courses_page - 1) * $courses_per_page;

// Fetch enrolled courses with pagination
$courses_query = "SELECT courses.*, enrollments.enrolled_at 
                  FROM courses 
                  JOIN enrollments ON courses.id = enrollments.course_id 
                  WHERE enrollments.user_id = ? 
                  ORDER BY enrollments.enrolled_at DESC 
                  LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($courses_query);
$stmt->bindValue(1, $user_id, PDO::PARAM_INT);
$stmt->bindValue(2, $courses_per_page, PDO::PARAM_INT);
$stmt->bindValue(3, $courses_offset, PDO::PARAM_INT);
$stmt->execute();
$enrolled_courses = $stmt->fetchAll();

// Get total enrolled courses count
$courses_count_query = "SELECT COUNT(*) as total 
                        FROM enrollments 
                        WHERE user_id = ?";
$stmt_count = $pdo->prepare($courses_count_query);
$stmt_count->execute([$user_id]);
$total_courses = $stmt_count->fetch()['total'];
$total_courses_pages = ceil($total_courses / $courses_per_page);

// Pagination for quiz results
$results_per_page = 5;
$results_page = isset($_GET['results_page']) ? max(1, intval($_GET['results_page'])) : 1;
$results_offset = ($results_page - 1) * $results_per_page;

// Fetch quiz results with pagination
$results_query = "SELECT quiz_results.*, quizzes.title as quiz_title, courses.title as course_title 
                  FROM quiz_results 
                  JOIN quizzes ON quiz_results.quiz_id = quizzes.id 
                  JOIN courses ON quizzes.course_id = courses.id 
                  WHERE quiz_results.user_id = ? 
                  ORDER BY quiz_results.submitted_at DESC 
                  LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($results_query);
$stmt->bindValue(1, $user_id, PDO::PARAM_INT);
$stmt->bindValue(2, $results_per_page, PDO::PARAM_INT);
$stmt->bindValue(3, $results_offset, PDO::PARAM_INT);
$stmt->execute();
$quiz_results = $stmt->fetchAll();

// Get total quiz results count
$results_count_query = "SELECT COUNT(*) as total 
                        FROM quiz_results 
                        WHERE user_id = ?";
$stmt_count = $pdo->prepare($results_count_query);
$stmt_count->execute([$user_id]);
$total_results = $stmt_count->fetch()['total'];
$total_results_pages = ceil($total_results / $results_per_page);
?>

<div class="container mt-5">
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4>User Profile</h4>
                </div>
                <div class="card-body text-center">
                    <img src="<?php echo generateProfilePicture($user['name']); ?>" class="rounded-circle mb-3" alt="Profile Picture" style="width: 150px; height: 150px;">
                    <h5><?php echo htmlspecialchars($user['name']); ?></h5>
                    <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                    <p class="text-muted">Member since: <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4>Enrolled Courses</h4>
                    <span class="badge bg-primary">Total: <?php echo $total_courses; ?></span>
                </div>
                <div class="card-body">
                    <?php if (count($enrolled_courses) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Course</th>
                                        <th>Enrolled On</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($enrolled_courses as $course): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($course['title']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($course['enrolled_at'])); ?></td>
                                        <td>
                                            <a href="course_detail.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-primary">View Course</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Courses Pagination -->
                        <?php if ($total_courses_pages > 1): ?>
                        <nav aria-label="Enrolled courses pagination">
                            <ul class="pagination justify-content-center">
                                <?php if ($courses_page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="dashboard.php?<?php echo http_build_query(array_merge($_GET, ['courses_page' => $courses_page - 1])); ?>#enrolled-courses">Previous</a>
                                    </li>
                                <?php else: ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">Previous</span>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $total_courses_pages; $i++): ?>
                                    <li class="page-item <?php echo ($i == $courses_page) ? 'active' : ''; ?>">
                                        <a class="page-link" href="dashboard.php?<?php echo http_build_query(array_merge($_GET, ['courses_page' => $i])); ?>#enrolled-courses"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($courses_page < $total_courses_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="dashboard.php?<?php echo http_build_query(array_merge($_GET, ['courses_page' => $courses_page + 1])); ?>#enrolled-courses">Next</a>
                                    </li>
                                <?php else: ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">Next</span>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>
                        
                    <?php else: ?>
                        <div class="alert alert-info">
                            You haven't enrolled in any courses yet.
                            <a href="course.php" class="alert-link">Browse courses</a> to get started.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card" id="quiz-results">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4>Quiz Results</h4>
                    <span class="badge bg-primary">Total: <?php echo $total_results; ?></span>
                </div>
                <div class="card-body">
                    <?php if (count($quiz_results) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Quiz</th>
                                        <th>Course</th>
                                        <th>Score</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($quiz_results as $result): 
                                        $percentage = ($result['score'] / $result['total_questions']) * 100;
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($result['quiz_title']); ?></td>
                                        <td><?php echo htmlspecialchars($result['course_title']); ?></td>
                                        <td>
                                            <span class="<?php echo $percentage >= 70 ? 'text-success' : ($percentage >= 50 ? 'text-warning' : 'text-danger'); ?>">
                                                <?php echo $result['score']; ?>/<?php echo $result['total_questions']; ?>
                                                (<?php echo number_format($percentage, 1); ?>%)
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($result['submitted_at'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Results Pagination -->
                        <?php if ($total_results_pages > 1): ?>
                        <nav aria-label="Quiz results pagination">
                            <ul class="pagination justify-content-center">
                                <?php if ($results_page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="dashboard.php?<?php echo http_build_query(array_merge($_GET, ['results_page' => $results_page - 1])); ?>#quiz-results">Previous</a>
                                    </li>
                                <?php else: ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">Previous</span>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $total_results_pages; $i++): ?>
                                    <li class="page-item <?php echo ($i == $results_page) ? 'active' : ''; ?>">
                                        <a class="page-link" href="dashboard.php?<?php echo http_build_query(array_merge($_GET, ['results_page' => $i])); ?>#quiz-results"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($results_page < $total_results_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="dashboard.php?<?php echo http_build_query(array_merge($_GET, ['results_page' => $results_page + 1])); ?>#quiz-results">Next</a>
                                    </li>
                                <?php else: ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">Next</span>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>
                        
                        <div class="text-center mt-3">
                            <a href="quiz.php" class="btn btn-outline-primary">Take More Quizzes</a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            You haven't taken any quizzes yet.
                            <a href="quiz.php" class="alert-link">Try a quiz</a> to test your knowledge.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>