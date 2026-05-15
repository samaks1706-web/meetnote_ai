<?php
/**
 * Whisper Transcription API Endpoint
 * Handles file upload and processing
 */

header('Content-Type: application/json');

// Load configuration and dependencies
require_once('../includes/db.php');
require_once('../includes/auth.php');
require_once('../config_whisper.php');
require_once('../includes/whisper_handler.php');
require_once('../includes/nlp_processor.php');

// Verify user is logged in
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

    // Get file from database
    $stmt = $conn->prepare("SELECT id, file_name, language FROM files WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $file_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('File not found');
    }
    
    $file = $result->fetch_assoc();
    $language = $file['language'] ?? DEFAULT_LANGUAGE;
    
    // Update status
    updateFileStatus($file_id, 'processing');
    
    // Get uploaded file path
    $file_path = UPLOAD_DIR . $file['file_name'];
    
    if (!file_exists($file_path)) {
        throw new Exception('File not found on disk');
    }

    // Initialize handlers
    $whisper = new WhisperHandler(OPENAI_API_KEY);
    $nlp = new NLPProcessor();

    // Step 1: Transcribe with Whisper
    logMessage('Starting Whisper transcription for file: ' . $file['file_name']);
    $transcript = $whisper->transcribe($file_path, $language);
    
    if (empty($transcript)) {
        throw new Exception('Failed to transcribe audio');
    }

    logMessage('Transcription completed: ' . strlen($transcript) . ' characters');

    // Step 2: NLP Processing
    $summary = '';
    $keywords = [];
    $action_items = [];
    $sentiment = [];
    $highlighted_text = $transcript;

    if (NLP_ENABLED) {
        logMessage('Starting NLP analysis');
        
        if (ENABLE_SUMMARY) {
            $summary = $nlp->generateSummary($transcript, SUMMARY_SENTENCES);
            logMessage('Summary generated');
        }
        
        if (ENABLE_KEYWORDS) {
            $keywords = $nlp->extractKeywords($transcript, KEYWORDS_COUNT);
            $highlighted_text = $nlp->highlightKeywords($transcript, $keywords);
            logMessage('Keywords extracted: ' . count($keywords));
        }
        
        if (ENABLE_ACTION_ITEMS) {
            $action_items = $nlp->extractActionItems($transcript);
            logMessage('Action items detected: ' . count($action_items));
        }
        
        if (ENABLE_SENTIMENT) {
            $sentiment = $nlp->analyzeSentiment($transcript);
            logMessage('Sentiment analysis completed');
        }
    }

    // Step 3: Save to database
    $stmt = $conn->prepare("
        UPDATE files SET 
            transcript = ?, 
            summary = ?, 
            keywords = ?, 
            action_items = ?, 
            sentiment = ?, 
            highlighted_text = ?,
            status = 'completed',
            completed_at = NOW()
        WHERE id = ?
    ");
    
    $keywords_json = json_encode($keywords);
    $action_items_json = json_encode($action_items);
    $sentiment_json = json_encode($sentiment);
    
    $stmt->bind_param(
        'ssssssi',
        $transcript,
        $summary,
        $keywords_json,
        $action_items_json,
        $sentiment_json,
        $highlighted_text,
        $file_id
    );
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to save results to database');
    }

    logMessage('Processing completed successfully');

    echo json_encode([
        'success' => true,
        'file_id' => $file_id,
        'transcript' => $transcript,
        'summary' => $summary,
        'keywords' => $keywords,
        'action_items' => $action_items,
        'sentiment' => $sentiment
    ]);

} catch (Exception $e) {
    logMessage('ERROR: ' . $e->getMessage(), true);
    
    if (isset($file_id)) {
        updateFileStatus($file_id, 'error', $e->getMessage());
    }
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

// Helper functions
function updateFileStatus($file_id, $status, $error = null) {
    global $conn;
    $stmt = $conn->prepare("UPDATE files SET status = ?, error_message = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $error, $file_id);
    $stmt->execute();
}

function logMessage($message, $is_error = false) {
    if (!ENABLE_LOGGING) return;
    
    $log_file = LOG_DIR . ($is_error ? 'errors.log' : 'processing.log');
    
    if (!is_dir(LOG_DIR)) {
        mkdir(LOG_DIR, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $message\n", FILE_APPEND);
}

?>