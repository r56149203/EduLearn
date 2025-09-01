<?php
include '../config/config.php';

// Get quiz ID if specified
$quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;

// Fetch quizzes for dropdown
$stmt = $pdo->query("SELECT quizzes.*, courses.title as course_title 
                    FROM quizzes 
                    JOIN courses ON quizzes.course_id = courses.id 
                    ORDER BY courses.title, quizzes.title");
$quizzes = $stmt->fetchAll();

$error = '';
$success = '';

// Function to process CSV file
function processCSV($file_path, $quiz_id, $pdo) {
    $imported = 0;
    $errors = [];
    
    if (($handle = fopen($file_path, "r")) !== FALSE) {
        $row = 0;
        
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $row++;
            
            // Skip header row if it exists
            if ($row == 1 && (strtolower($data[0]) == 'question' || strtolower($data[0]) == 'question_text')) {
                continue;
            }
            
            // Validate row has minimum required fields
            if (count($data) < 4) {
                $errors[] = "Row $row: Insufficient data. Need at least question, option A, option B, and correct answer.";
                continue;
            }
            
            $question_text = trim($data[0]);
            $option_a = trim($data[1]);
            $option_b = trim($data[2]);
            $option_c = isset($data[3]) ? trim($data[3]) : '';
            $option_d = isset($data[4]) ? trim($data[4]) : '';
            
            // Get correct answer (could be in different formats)
            $correct_answer_data = isset($data[5]) ? trim($data[5]) : '';
            $correct_answer = '';
            
            // Determine correct answer format
            if (!empty($correct_answer_data)) {
                if (in_array(strtolower($correct_answer_data), ['a', 'b', 'c', 'd'])) {
                    $correct_answer = strtolower($correct_answer_data);
                } elseif (strtolower($correct_answer_data) == strtolower($option_a)) {
                    $correct_answer = 'a';
                } elseif (strtolower($correct_answer_data) == strtolower($option_b)) {
                    $correct_answer = 'b';
                } elseif (strtolower($correct_answer_data) == strtolower($option_c)) {
                    $correct_answer = 'c';
                } elseif (strtolower($correct_answer_data) == strtolower($option_d)) {
                    $correct_answer = 'd';
                } else {
                    $errors[] = "Row $row: Could not determine correct answer from '$correct_answer_data'";
                    continue;
                }
            } else {
                $errors[] = "Row $row: Missing correct answer";
                continue;
            }
            
            // Validate required fields
            if (empty($question_text) || empty($option_a) || empty($option_b) || empty($correct_answer)) {
                $errors[] = "Row $row: Missing required fields";
                continue;
            }
            
            // Insert question
            try {
                $stmt = $pdo->prepare("INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_answer) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$quiz_id, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer]);
                $imported++;
            } catch (PDOException $e) {
                $errors[] = "Row $row: Database error - " . $e->getMessage();
            }
        }
        fclose($handle);
    }
    
    return ['imported' => $imported, 'errors' => $errors];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle CSV upload
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == UPLOAD_ERR_OK) {
        $quiz_id_csv = intval($_POST['quiz_id_csv']);
        
        if (empty($quiz_id_csv)) {
            $error = 'Please select a quiz for CSV import.';
        } else {
            // Validate file type
            $file_type = $_FILES['csv_file']['type'];
            $allowed_types = ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'];
            
            if (!in_array($file_type, $allowed_types) && pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION) !== 'csv') {
                $error = 'Please upload a valid CSV file.';
            } else {
                $tmp_name = $_FILES['csv_file']['tmp_name'];
                
                // Process CSV file
                $result = processCSV($tmp_name, $quiz_id_csv, $pdo);
                
                if ($result['imported'] > 0) {
                    $success = "Successfully imported {$result['imported']} questions.";
                    
                    if (!empty($result['errors'])) {
                        $error = "Some questions could not be imported: " . implode(', ', $result['errors']);
                    }
                } else {
                    $error = "No questions were imported. Errors: " . implode(', ', $result['errors']);
                }
            }
        }
    } 
    // Handle manual question addition
    else {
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
            // Insert new question
            $stmt = $pdo->prepare("INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_answer) VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            if ($stmt->execute([$quiz_id, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer])) {
                $success = 'Question added successfully.';
                // Reset form values
                $question_text = $option_a = $option_b = $option_c = $option_d = '';
                $correct_answer = '';
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Question - Admin Panel</title>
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
        .csv-template {
            font-size: 0.9rem;
            background-color: #f8f9fa;
            border-radius: 5px;
            padding: 15px;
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
                    <h2>Add New Question</h2>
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

                <!-- Manual Question Addition -->
                <div class="card">
                    <div class="card-header">
                        <h5>Add Question Manually</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="quiz_id" class="form-label">Quiz</label>
                                <select class="form-select" id="quiz_id" name="quiz_id" required>
                                    <option value="">Select Quiz</option>
                                    <?php foreach ($quizzes as $quiz): ?>
                                        <option value="<?php echo $quiz['id']; ?>" <?php echo ($quiz_id == $quiz['id']) ? 'selected' : ''; ?>>
                                            <?php echo $quiz['course_title'] . ' - ' . $quiz['title']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="question_text" class="form-label">Question Text</label>
                                <textarea class="form-control" id="question_text" name="question_text" rows="3" required><?php echo isset($question_text) ? htmlspecialchars($question_text) : ''; ?></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="option_a" class="form-label">Option A</label>
                                        <input type="text" class="form-control" id="option_a" name="option_a" value="<?php echo isset($option_a) ? htmlspecialchars($option_a) : ''; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="option_b" class="form-label">Option B</label>
                                        <input type="text" class="form-control" id="option_b" name="option_b" value="<?php echo isset($option_b) ? htmlspecialchars($option_b) : ''; ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="option_c" class="form-label">Option C (Optional)</label>
                                        <input type="text" class="form-control" id="option_c" name="option_c" value="<?php echo isset($option_c) ? htmlspecialchars($option_c) : ''; ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="option_d" class="form-label">Option D (Optional)</label>
                                        <input type="text" class="form-control" id="option_d" name="option_d" value="<?php echo isset($option_d) ? htmlspecialchars($option_d) : ''; ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="correct_answer" class="form-label">Correct Answer</label>
                                <select class="form-select" id="correct_answer" name="correct_answer" required>
                                    <option value="">Select Correct Answer</option>
                                    <option value="a" <?php echo (isset($correct_answer) && $correct_answer == 'a') ? 'selected' : ''; ?>>Option A</option>
                                    <option value="b" <?php echo (isset($correct_answer) && $correct_answer == 'b') ? 'selected' : ''; ?>>Option B</option>
                                    <option value="c" <?php echo (isset($correct_answer) && $correct_answer == 'c') ? 'selected' : ''; ?>>Option C</option>
                                    <option value="d" <?php echo (isset($correct_answer) && $correct_answer == 'd') ? 'selected' : ''; ?>>Option D</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Add Question</button>
                            <a href="questions.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
                                    </br>

                <!-- CSV Upload Section -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Import Questions from CSV</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="quiz_id_csv" class="form-label">Quiz for Import</label>
                                <select class="form-select" id="quiz_id_csv" name="quiz_id_csv" required>
                                    <option value="">Select Quiz</option>
                                    <?php foreach ($quizzes as $quiz): ?>
                                        <option value="<?php echo $quiz['id']; ?>">
                                            <?php echo $quiz['course_title'] . ' - ' . $quiz['title']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="csv_file" class="form-label">CSV File</label>
                                <input type="file" class="form-control" id="csv_file" name="csv_file" accept=".csv" required>
                                <div class="form-text">
                                    Upload a CSV file with questions. Required columns: Question, Option A, Option B, Correct Answer.
                                    Optional columns: Option C, Option D.
                                </div>
                            </div>
                            <button type="submit" name="upload_csv" class="btn btn-success">
                                <i class="fas fa-upload me-2"></i>Import CSV
                            </button>
                        </form>
                        
                        <div class="mt-4">
                            <h6>CSV Format Example:</h6>
                            <div class="csv-template">
                                <pre>Question,Option A,Option B,Option C,Option D,Correct Answer
What is 2+2?,4,5,6,7,a
What is the capital of France?,Paris,London,Berlin,Madrid,a
What is HTML used for?,Web development,Data analysis,Graphic design,Video editing,a</pre>
                            </div>
                            <div class="mt-2">
                                <a href="javascript:void(0);" onclick="downloadTemplate()" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download me-1"></i>Download Template
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function downloadTemplate() {
            // Create CSV content
            const csvContent = "data:text/csv;charset=utf-8,"
                + "Question,Option A,Option B,Option C,Option D,Correct Answer\n"
                + "What is 2+2?,4,5,6,7,a\n"
                + "What is the capital of France?,Paris,London,Berlin,Madrid,a\n"
                + "What is HTML used for?,Web development,Data analysis,Graphic design,Video editing,a";
            
            // Create download link
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "question_template.csv");
            document.body.appendChild(link);
            
            // Trigger download
            link.click();
            document.body.removeChild(link);
        }
    </script>
</body>
</html>