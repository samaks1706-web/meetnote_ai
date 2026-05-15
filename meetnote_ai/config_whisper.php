<?php
/**
 * MeetNote AI - Whisper & NLP Configuration
 * Edit this file with your OpenAI API key and preferences
 */

// ============================================
// OPENAI API CONFIGURATION
// ============================================

// Get API key from environment variable or define directly
$openai_api_key = getenv('OPENAI_API_KEY');
if (empty($openai_api_key)) {
    // Define directly (NOT recommended for production)
    define("OPENAI_API_KEY", "");
} else {
    define("OPENAI_API_KEY", $openai_api_key);
}

if (empty(OPENAI_API_KEY)) {
    die('ERROR: OPENAI_API_KEY is not configured. Please set it in .env file or config_whisper.php');
}

// Whisper Model
define("WHISPER_MODEL", "whisper-1");

// ============================================
// FILE CONFIGURATION
// ============================================

// Maximum file size (1GB)
define("MAX_FILE_SIZE", 1024 * 1024 * 1024);

// Chunk size for large files (25MB)
define("CHUNK_SIZE", 25 * 1024 * 1024);

// Allowed file types
define("ALLOWED_TYPES", [
    'mp3', 'wav', 'mpeg', 'mpga', 'm4a', 'flac', 'ogg', // Audio
    'mp4', 'avi', 'mov', 'mkv', 'flv', 'webm' // Video
]);

// Upload directory
define("UPLOAD_DIR", __DIR__ . "/uploads/");

// ============================================
// NLP CONFIGURATION
// ============================================

// Enable/Disable NLP features
define("NLP_ENABLED", true);
define("ENABLE_SUMMARY", true);
define("ENABLE_KEYWORDS", true);
define("ENABLE_ACTION_ITEMS", true);
define("ENABLE_SENTIMENT", true);

// Summary settings
define("SUMMARY_SENTENCES", 5); // Number of sentences in summary

// Keywords settings
define("KEYWORDS_COUNT", 10); // Number of keywords to extract

// ============================================
// AUDIO PROCESSING
// ============================================

// FFmpeg settings (optional)
define("ENABLE_COMPRESSION", true);
define("ENABLE_NOISE_REDUCTION", true);
define("AUDIO_BITRATE", "128k"); // Quality vs file size
define("AUDIO_SAMPLE_RATE", 16000); // Recommended for speech recognition

// ============================================
// PROCESSING CONFIGURATION
// ============================================

// API timeout (seconds)
define("API_TIMEOUT", 600); // 10 minutes

// Retry attempts
define("RETRY_ATTEMPTS", 3);

// Processing timeout per file
define("PROCESSING_TIMEOUT", 1800); // 30 minutes

// ============================================
// LANGUAGE CONFIGURATION
// ============================================

define("SUPPORTED_LANGUAGES", [
    'en' => 'English',
    'es' => 'Spanish',
    'fr' => 'French',
    'de' => 'German',
    'it' => 'Italian',
    'pt' => 'Portuguese',
    'nl' => 'Dutch',
    'ru' => 'Russian',
    'ja' => 'Japanese',
    'zh' => 'Chinese',
    'ko' => 'Korean',
    'ar' => 'Arabic',
    'hi' => 'Hindi',
    'kn' => 'Kannada',
    'ta' => 'Tamil',
    'te' => 'Telugu',
    'ml' => 'Malayalam',
    'mr' => 'Marathi',
    'gu' => 'Gujarati',
    'bn' => 'Bengali',
    'pa' => 'Punjabi',
    'ur' => 'Urdu'
]);

// Default language
define("DEFAULT_LANGUAGE", "en");

// ============================================
// LOGGING & DEBUGGING
// ============================================

// Enable logging
define("ENABLE_LOGGING", true);

// Log directory
define("LOG_DIR", __DIR__ . "/logs/");

// Log level (0=errors, 1=warnings, 2=info, 3=debug)
define("LOG_LEVEL", 2);

// ============================================
// DATABASE CONFIGURATION (Optional override)
// ============================================

// Use values from your main config if not defined
if (!defined("DB_HOST")) define("DB_HOST", "localhost");
if (!defined("DB_USER")) define("DB_USER", "root");
if (!defined("DB_PASS")) define("DB_PASS", "");
if (!defined("DB_NAME")) define("DB_NAME", "meetnote_ai");

// ============================================
// FEATURE FLAGS
// ============================================

define("FEATURE_DOWNLOAD_TRANSCRIPT", true);
define("FEATURE_DOWNLOAD_SUMMARY", true);
define("FEATURE_DOWNLOAD_PDF", false); // Coming soon
define("FEATURE_BATCH_PROCESSING", false); // Coming soon
define("FEATURE_WEBHOOKS", false); // Coming soon

?>