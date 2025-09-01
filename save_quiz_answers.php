<?php
include 'config/config.php';
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get the raw POST data
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    if (isset($data['quiz_id']) && isset($data['answers'])) {
        $quiz_id = intval($data['quiz_id']);
        
        // Initialize session array for this quiz if not exists
        if (!isset($_SESSION['quiz_answers'][$quiz_id])) {
            $_SESSION['quiz_answers'][$quiz_id] = [];
        }
        
        // Merge new answers with existing ones for this quiz
        $_SESSION['quiz_answers'][$quiz_id] = array_merge(
            $_SESSION['quiz_answers'][$quiz_id], 
            $data['answers']
        );
        
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>