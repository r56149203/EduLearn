<?php
require_once 'config/config.php';

// Get search query if set
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Get pagination parameters
$items_per_page = 6; // Show 6 quizzes per page
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Build query based on search
$query = "SELECT quizzes.*, courses.title as course_title 
          FROM quizzes 
          JOIN courses ON quizzes.course_id = courses.id 
          WHERE 1=1";
$count_query = "SELECT COUNT(*) as total 
                FROM quizzes 
                JOIN courses ON quizzes.course_id = courses.id 
                WHERE 1=1";
$params = [];
$count_params = [];

if (!empty($search_query)) {
    $query .= " AND (quizzes.title LIKE ? OR courses.title LIKE ?)";
    $count_query .= " AND (quizzes.title LIKE ? OR courses.title LIKE ?)";
    $search_param = "%$search_query%";
    $params[] = $search_param;
    $params[] = $search_param;
    $count_params[] = $search_param;
    $count_params[] = $search_param;
}

// Add ordering and pagination
$query .= " ORDER BY quizzes.created_at DESC LIMIT ? OFFSET ?";
$params[] = $items_per_page;
$params[] = $offset;

// Get total count for pagination
$stmt_count = $pdo->prepare($count_query);
$stmt_count->execute($count_params);
$total_count = $stmt_count->fetch()['total'];

// Prepare and execute query
$stmt = $pdo->prepare($query);
foreach ($params as $key => $param) {
    $param_type = is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR;
    $stmt->bindValue($key + 1, $param, $param_type);
}
$stmt->execute();
$quizzes = $stmt->fetchAll();

// Calculate total pages
$total_pages = ceil($total_count / $items_per_page);
?>

<?php include 'header.php'; ?>

<div class="container mt-5">
    <div class="row">
        <div class="col-md-12">
            <h2 class="mb-4">Mock Tests</h2>
            
            <!-- Search Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="quiz.php" class="row g-3">
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="search" placeholder="Search quizzes by title or course name..." value="<?php echo htmlspecialchars($search_query); ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">Search</button>
                        </div>
                        <div class="col-md-2">
                            <a href="quiz.php" class="btn btn-outline-secondary w-100">Clear</a>
                        </div>
                    </form>
                </div>
            </div>
            
            <?php if (!empty($search_query)): ?>
                <div class="alert alert-info mb-4">
                    Showing results for: <strong>"<?php echo htmlspecialchars($search_query); ?>"</strong>
                    <span class="badge bg-primary ms-2"><?php echo $total_count; ?> result(s)</span>
                </div>
            <?php endif; ?>
            
            <?php if (count($quizzes) > 0): ?>
                <div class="row">
                    <?php foreach ($quizzes as $quiz): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <span class="badge bg-primary"><?php echo $quiz['course_title']; ?></span>
                                <h5 class="card-title mt-2"><?php echo $quiz['title']; ?></h5>
                                <p class="card-text">
                                    <i class="fas fa-clock me-2"></i> Duration: <?php echo $quiz['duration']; ?> minutes
                                </p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted">
                                        <i class="fas fa-question-circle me-1"></i>
                                        <?php 
                                        // Count questions for this quiz
                                        $stmt_q = $pdo->prepare("SELECT COUNT(*) as question_count FROM questions WHERE quiz_id = ?");
                                        $stmt_q->execute([$quiz['id']]);
                                        $question_count = $stmt_q->fetch()['question_count'];
                                        echo $question_count . ' question' . ($question_count != 1 ? 's' : '');
                                        ?>
                                    </span>
                                    <a href="quiz_confirmation.php?id=<?php echo $quiz['id']; ?>" class="btn btn-primary">Start Quiz</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Quiz pagination">
                    <ul class="pagination justify-content-center">
                        <?php if ($current_page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="quiz.php?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page - 1])); ?>">Previous</a>
                            </li>
                        <?php else: ?>
                            <li class="page-item disabled">
                                <span class="page-link">Previous</span>
                            </li>
                        <?php endif; ?>
                        
                        <?php 
                        // Show limited page numbers
                        $start_page = max(1, $current_page - 2);
                        $end_page = min($total_pages, $start_page + 4);
                        
                        if ($end_page - $start_page < 4) {
                            $start_page = max(1, $end_page - 4);
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <li class="page-item <?php echo ($i == $current_page) ? 'active' : ''; ?>">
                                <a class="page-link" href="quiz.php?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($current_page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="quiz.php?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page + 1])); ?>">Next</a>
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
                <div class="alert alert-info text-center py-5">
                    <i class="fas fa-search fa-3x mb-3 text-muted"></i>
                    <h4>No quizzes found</h4>
                    <p class="mb-0">
                        <?php if (!empty($search_query)): ?>
                            No quizzes match your search criteria. Try different keywords.
                        <?php else: ?>
                            No quizzes available at the moment. Please check back later.
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>