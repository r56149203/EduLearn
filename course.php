<?php
include 'header.php';

// Get the current user ID (assuming you have user authentication)
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Get category filter if set
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Get pagination parameters
$items_per_page = 6; // Show 6 courses per page
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $items_per_page;

// Build query based on filters
$query = "SELECT courses.*, categories.name as category_name 
          FROM courses 
          JOIN categories ON courses.category_id = categories.id 
          WHERE 1=1";
$count_query = "SELECT COUNT(*) as total 
                FROM courses 
                JOIN categories ON courses.category_id = categories.id 
                WHERE 1=1";
$params = [];
$count_params = [];

if ($category_filter > 0) {
    $query .= " AND courses.category_id = ?";
    $count_query .= " AND courses.category_id = ?";
    $params[] = $category_filter;
    $count_params[] = $category_filter;
}

if (!empty($search_query)) {
    $query .= " AND (courses.title LIKE ? OR courses.description LIKE ?)";
    $count_query .= " AND (courses.title LIKE ? OR courses.description LIKE ?)";
    $search_param = "%$search_query%";
    $params[] = $search_param;
    $params[] = $search_param;
    $count_params[] = $search_param;
    $count_params[] = $search_param;
}

// Add ordering and pagination
$query .= " ORDER BY courses.created_at DESC LIMIT ? OFFSET ?";
$params[] = $items_per_page;
$params[] = $offset;

// Get total count for pagination
try {
    $stmt_count = $pdo->prepare($count_query);
    $stmt_count->execute($count_params);
    $total_count = $stmt_count->fetch()['total'];
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error'] = "Unable to load courses. Please try again later.";
    $total_count = 0;
}

// Prepare and execute query
try {
    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $param) {
        // Determine parameter type
        if (is_int($param)) {
            $param_type = PDO::PARAM_INT;
        } else {
            $param_type = PDO::PARAM_STR;
            // Ensure search parameters are properly formatted
            if (in_array($key, [count($params)-2, count($params)-1])) {
                // These are the LIMIT and OFFSET parameters which should be integers
                $param_type = PDO::PARAM_INT;
                $param = (int)$param;
            }
        }
        $stmt->bindValue($key + 1, $param, $param_type);
    }
    $stmt->execute();
    $courses = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error'] = "Unable to load courses. Please try again later.";
    $courses = [];
}

// For each course, check if the user has attempted its quiz
if ($user_id > 0 && count($courses) > 0) {
    // Get all course IDs
    $course_ids = array_map(function($course) {
        return $course['id'];
    }, $courses);
    
    // Create placeholders for the IN clause
    $placeholders = implode(',', array_fill(0, count($course_ids), '?'));
    
    // Query to get quiz IDs for these courses
    $quiz_query = "SELECT id, course_id FROM quizzes WHERE course_id IN ($placeholders)";
    $stmt_quizzes = $pdo->prepare($quiz_query);
    $stmt_quizzes->execute($course_ids);
    $quizzes = $stmt_quizzes->fetchAll();
    
    // Create a mapping of course_id to quiz_id
    $course_quiz_map = [];
    foreach ($quizzes as $quiz) {
        $course_quiz_map[$quiz['course_id']] = $quiz['id'];
    }
    
    // Get all quiz IDs
    $quiz_ids = array_values($course_quiz_map);
    
    if (count($quiz_ids) > 0) {
        // Create placeholders for the IN clause
        $quiz_placeholders = implode(',', array_fill(0, count($quiz_ids), '?'));
        
        // Query to check which quizzes the user has attempted
        $attempt_query = "SELECT quiz_id FROM user_quiz_progress 
                         WHERE user_id = ? AND quiz_id IN ($quiz_placeholders)";
        $stmt_attempt = $pdo->prepare($attempt_query);
        $stmt_attempt->execute(array_merge([$user_id], $quiz_ids));
        $attempted_quizzes = $stmt_attempt->fetchAll(PDO::FETCH_COLUMN);
        
        // Add a flag to each course indicating if the quiz was attempted
        foreach ($courses as &$course) {
            $course_id = $course['id'];
            if (isset($course_quiz_map[$course_id]) && 
                in_array($course_quiz_map[$course_id], $attempted_quizzes)) {
                $course['quiz_attempted'] = true;
            } else {
                $course['quiz_attempted'] = false;
            }
        }
    }
}

// Calculate total pages
$total_pages = ceil($total_count / $items_per_page);

// Get categories for filter dropdown
try {
    $stmt_categories = $pdo->query("SELECT * FROM categories");
    $categories = $stmt_categories->fetchAll();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $categories = [];
}
?>

<div class="container mt-5">
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-3">
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Filter Courses</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="course.php">
                        <div class="mb-3">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-select" id="category" name="category">
                                <option value="0">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo ($category_filter == $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo $cat['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php if (empty($categories)): ?>
                                    <option value="0">No categories available</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="search" class="form-label">Search</label>
                            <input type="text" class="form-control" id="search" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                        <a href="course.php" class="btn btn-outline-secondary w-100 mt-2">Reset Filters</a>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-9">
            <h2 class="mb-4">All Courses</h2>
            
            <?php if (count($courses) > 0): ?>
                <div class="row">
                    <?php foreach ($courses as $course): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <?php if (!empty($course['image_url'])): ?>
                                <img src="<?php echo htmlspecialchars($course['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>" style="height: 200px; object-fit: cover;">
                            <?php else: ?>
                                <img src="https://via.placeholder.com/300x200" class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>" style="height: 200px; object-fit: cover;">
                            <?php endif; ?>
                            <div class="card-body">
                                <span class="badge bg-primary"><?php echo $course['category_name']; ?></span>
                                <?php if (isset($course['quiz_attempted']) && $course['quiz_attempted']): ?>
                                    <span class="badge bg-success float-end">Quiz Completed</span>
                                <?php endif; ?>
                                <h5 class="card-title mt-2"><?php echo $course['title']; ?></h5>
                                <p class="card-text"><?php echo substr($course['description'], 0, 100); ?>...</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="h5 mb-0">₹ <?php echo $course['price']; ?></span>
                                    <a href="course_detail.php?id=<?php echo $course['id']; ?>" class="btn btn-primary">View Details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Course pagination">
                    <ul class="pagination justify-content-center">
                        <?php if ($current_page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="course.php?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page - 1])); ?>">Previous</a>
                            </li>
                        <?php else: ?>
                            <li class="page-item disabled">
                                <span class="page-link">Previous</span>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo ($i == $current_page) ? 'active' : ''; ?>">
                                <a class="page-link" href="course.php?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($current_page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="course.php?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page + 1])); ?>">Next</a>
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
                    No courses found matching your criteria.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>