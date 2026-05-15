<?php
/**
 * Check Processing Progress API
 * Returns real-time status and progress
 */

header('Content-Type: application/json');

require_once('../includes/db.php');
require_once('../includes/auth.php');
require_once('../config_whisper.php');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $file_id = isset($_GET['file_id']) ? (int)$_GET['file_id'] : null;
    
    if (!$file_id) {
        throw new Exception('File ID is required');
    }

    // Get file status
    $stmt = $conn->prepare("SELECT status, error_message, created_at FROM files WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $file_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('File not found');
    }
    
    $file = $result->fetch_assoc();
    $status = $file['status'];
    
    // Calculate progress
    $progress_map = [
        'pending' => 10,
        'uploading' => 20,
        'processing' => 50,
        'nlp_processing' => 75,
        'completed' => 100,
        'error' => 0
    ];
    
    $progress = $progress_map[$status] ?? 0;
    
    // Get logs
    $logs = [];
    if (ENABLE_LOGGING) {
        $log_file = LOG_DIR . 'processing.log';
        if (file_exists($log_file)) {
            $all_logs = file($log_file, FILE_IGNORE_NEW_LINES);
            $logs = array_slice($all_logs, -10); // Last 10 logs
        }
    }
    
    $messages = [
        'pending' => 'Waiting to process...',
        'uploading' => 'Uploading file...',
        'processing' => 'Transcribing with Whisper...',
        'nlp_processing' => 'Analyzing content with NLP...',
        'completed' => 'Processing completed!',
        'error' => 'Processing failed'
    ];
    
    echo json_encode([
        'success' => true,
        'progress' => $progress,
        'status' => $status,
        'message' => $messages[$status] ?? 'Processing...',
        'error' => $file['error_message'],
        'logs' => $logs
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

?>