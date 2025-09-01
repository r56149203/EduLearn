<?php
include 'config/config.php';
redirectIfNotLoggedIn();

if (!isset($_GET['id'])) {
    header("Location: quiz.php");
    exit();
}

$quiz_id = intval($_GET['id']);

// Fetch quiz details
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    header("Location: quiz.php");
    exit();
}

// Fetch questions for this quiz
$stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ? ORDER BY id");
$stmt->execute([$quiz_id]);
$questions = $stmt->fetchAll();

if (count($questions) == 0) {
    header("Location: quiz.php");
    exit();
}

// Get current question index
$current_index = isset($_GET['q']) ? intval($_GET['q']) : 0;
if ($current_index < 0) $current_index = 0;
if ($current_index >= count($questions)) $current_index = count($questions) - 1;

$current_question = $questions[$current_index];

// Get answers for this quiz from session
$quiz_answers = isset($_SESSION['quiz_answers'][$quiz_id]) ? $_SESSION['quiz_answers'][$quiz_id] : [];

// Calculate answered count
$answered_count = 0;
foreach ($questions as $question) {
    $answer_key = "answer_{$question['id']}";
    if (isset($quiz_answers[$answer_key]) && !empty($quiz_answers[$answer_key])) {
        $answered_count++;
    }
}
?>

<?php include 'header.php'; ?>

<div class="container-fluid mt-4">
    <div class="row">
        <!-- Sidebar for question navigation -->
        <div class="col-md-3 col-lg-2 order-2 order-md-1">
            <div class="card mb-4">
                <div class="card-header">
                    <h6>Question Palette</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($questions as $index => $question): 
                            $answer_key = "answer_{$question['id']}";
                            $answered = isset($quiz_answers[$answer_key]) && !empty($quiz_answers[$answer_key]);
                        ?>
                        <div class="col-3 col-sm-2 col-md-4 col-lg-3 mb-2">
                            <a href="quiz_start.php?id=<?php echo $quiz_id; ?>&q=<?php echo $index; ?>" 
                               class="btn btn-sm d-block <?php echo $index == $current_index ? 'btn-primary' : ($answered ? 'btn-success' : 'btn-outline-secondary'); ?>">
                                <?php echo $index + 1; ?>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-2">
                        <span class="badge bg-success">Answered: <span id="answered-count"><?php echo $answered_count; ?></span></span>
                    </div>
                    <div class="mb-2">
                        <span class="badge bg-danger">Not Answered: <span id="not-answered-count"><?php echo count($questions) - $answered_count; ?></span></span>
                    </div>
                    <div class="mt-3">
                        <div id="timer" class="h5 text-danger">00:00:00</div>
                        <small>Time Remaining</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Main question area -->
        <div class="col-md-9 col-lg-10 order-1 order-md-2">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4><?php echo $quiz['title']; ?></h4>
                    <span>Question <?php echo $current_index + 1; ?> of <?php echo count($questions); ?></span>
                </div>
                <div class="card-body">
                    <form id="quizForm" action="quiz_submit.php" method="POST">
                        <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
                        
                        <div class="question mb-4">
                            <h5><?php echo $current_question['question_text']; ?></h5>
                            
                            <?php 
                            $answer_key = "answer_{$current_question['id']}";
                            $selected_answer = isset($quiz_answers[$answer_key]) ? $quiz_answers[$answer_key] : '';
                            ?>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="<?php echo $answer_key; ?>" 
                                       id="q<?php echo $current_question['id']; ?>_a" value="a" 
                                       <?php echo $selected_answer == 'a' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="q<?php echo $current_question['id']; ?>_a">
                                    <?php echo $current_question['option_a']; ?>
                                </label>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="<?php echo $answer_key; ?>" 
                                       id="q<?php echo $current_question['id']; ?>_b" value="b"
                                       <?php echo $selected_answer == 'b' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="q<?php echo $current_question['id']; ?>_b">
                                    <?php echo $current_question['option_b']; ?>
                                </label>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="<?php echo $answer_key; ?>" 
                                       id="q<?php echo $current_question['id']; ?>_c" value="c"
                                       <?php echo $selected_answer == 'c' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="q<?php echo $current_question['id']; ?>_c">
                                    <?php echo $current_question['option_c']; ?>
                                </label>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="<?php echo $answer_key; ?>" 
                                       id="q<?php echo $current_question['id']; ?>_d" value="d"
                                       <?php echo $selected_answer == 'd' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="q<?php echo $current_question['id']; ?>_d">
                                    <?php echo $current_question['option_d']; ?>
                                </label>
                            </div>
                        </div>
                        
                        <!-- Navigation buttons -->
                        <div class="d-flex justify-content-between mt-4">
                            <div>
                                <?php if ($current_index > 0): ?>
                                    <a href="quiz_start.php?id=<?php echo $quiz_id; ?>&q=<?php echo $current_index - 1; ?>" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-1"></i> Previous
                                    </a>
                                <?php endif; ?>
                            </div>
                            
                            <div>
                                <button type="button" id="clearResponse" class="btn btn-warning">
                                    <i class="fas fa-times me-1"></i> Clear Response
                                </button>
                            </div>
                            
                            <div>
                                <?php if ($current_index < count($questions) - 1): ?>
                                    <a href="quiz_start.php?id=<?php echo $quiz_id; ?>&q=<?php echo $current_index + 1; ?>" class="btn btn-primary">
                                        Next <i class="fas fa-arrow-right me-1"></i>
                                    </a>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-success">
                                        Submit Quiz <i class="fas fa-check me-1"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Mobile clear response button (shown only on small screens) -->
            <div class="d-block d-md-none mt-3">
                <button type="button" id="mobileClearResponse" class="btn btn-warning w-100">
                    <i class="fas fa-times me-1"></i> Clear Response
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Timer functionality
const duration = <?php echo $quiz['duration'] * 60; ?>; // Convert to seconds
let timeLeft = localStorage.getItem('quiz_time_<?php echo $quiz_id; ?>') || duration;

function updateTimer() {
    const hours = Math.floor(timeLeft / 3600);
    const minutes = Math.floor((timeLeft % 3600) / 60);
    const seconds = timeLeft % 60;
    
    document.getElementById('timer').textContent = 
        `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
    
    // Save time to localStorage
    localStorage.setItem('quiz_time_<?php echo $quiz_id; ?>', timeLeft);
    
    if (timeLeft <= 0) {
        localStorage.removeItem('quiz_time_<?php echo $quiz_id; ?>');
        document.getElementById('quizForm').submit();
    } else {
        timeLeft--;
        setTimeout(updateTimer, 1000);
    }
}

// Clear response functionality
function clearResponse() {
    const radioButtons = document.querySelectorAll('input[type="radio"]');
    radioButtons.forEach(radio => {
        radio.checked = false;
    });
    // Save cleared state
    saveAnswerState();
}

// Save answer state to session
function saveAnswerState() {
    const formData = new FormData(document.getElementById('quizForm'));
    const answers = {};
    
    for (let [key, value] of formData.entries()) {
        if (key.startsWith('answer_')) {
            answers[key] = value;
        }
    }
    
    // Update counts
    const answeredCount = Object.keys(answers).length;
    updateAnswerCounts(answeredCount);
    
    // Send to server to save in session
    fetch('save_quiz_answers.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            quiz_id: <?php echo $quiz_id; ?>,
            answers: answers
        })
    }).catch(error => {
        console.error('Error saving answers:', error);
    });
}

// Update answer counts display
function updateAnswerCounts(answeredCount) {
    document.getElementById('answered-count').textContent = answeredCount;
    document.getElementById('not-answered-count').textContent = <?php echo count($questions); ?> - answeredCount;
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    // Start timer
    updateTimer();
    
    // Add event listeners to radio buttons
    const radioButtons = document.querySelectorAll('input[type="radio"]');
    radioButtons.forEach(radio => {
        radio.addEventListener('change', saveAnswerState);
    });
    
    // Clear response buttons
    document.getElementById('clearResponse').addEventListener('click', clearResponse);
    document.getElementById('mobileClearResponse').addEventListener('click', clearResponse);
});

// Save answers when leaving the page
window.addEventListener('beforeunload', saveAnswerState);
</script>

<?php include 'footer.php'; ?>