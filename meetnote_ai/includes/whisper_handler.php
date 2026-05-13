<?php
/**
 * Whisper Handler - OpenAI API Integration
 */

require_once('config_whisper.php');

class WhisperHandler {
    
    private $api_key;
    private $model = "whisper-1";
    private $api_url = "https://api.openai.com/v1/audio/transcriptions";
    
    public function __construct($api_key = null) {
        $this->api_key = $api_key ?: OPENAI_API_KEY;
        
        if (empty($this->api_key)) {
            throw new Exception("OpenAI API key not configured");
        }
    }
    
    /**
     * Transcribe audio file using Whisper
     */
    public function transcribe($file_path, $language = 'en', $prompt = '') {
        if (!file_exists($file_path)) {
            throw new Exception("File not found: $file_path");
        }
        
        $file_size = filesize($file_path);
        
        // If file is larger than 25MB, split into chunks
        if ($file_size > CHUNK_SIZE) {
            return $this->transcribeChunked($file_path, $language, $prompt);
        }
        
        return $this->transcribeSingle($file_path, $language, $prompt);
    }
    
    /**
     * Transcribe single file
     */
    private function transcribeSingle($file_path, $language, $prompt) {
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->api_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer " . $this->api_key,
            ],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => [
                'file' => new CURLFile($file_path),
                'model' => $this->model,
                'language' => $language,
                'prompt' => $prompt,
                'response_format' => 'json'
            ],
            CURLOPT_TIMEOUT => 600,
            CURLOPT_CONNECTTIMEOUT => 30
        ]);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            throw new Exception("cURL error: $error");
        }
        
        if ($http_code !== 200) {
            $error_data = json_decode($response, true);
            throw new Exception("API error: " . ($error_data['error']['message'] ?? "HTTP $http_code"));
        }
        
        $data = json_decode($response, true);
        return $data['text'] ?? '';
    }
    
    /**
     * Transcribe chunked files
     */
    private function transcribeChunked($file_path, $language, $prompt) {
        $transcriptions = [];
        $chunk_count = ceil(filesize($file_path) / CHUNK_SIZE);
        
        for ($i = 0; $i < $chunk_count; $i++) {
            $chunk_file = $this->extractChunk($file_path, $i);
            
            try {
                $text = $this->transcribeSingle($chunk_file, $language, $prompt);
                $transcriptions[] = $text;
            } finally {
                @unlink($chunk_file);
            }
            
            // Avoid rate limiting
            if ($i < $chunk_count - 1) {
                sleep(2);
            }
        }
        
        return implode(" ", $transcriptions);
    }
    
    /**
     * Extract audio chunk using FFmpeg
     */
    private function extractChunk($file_path, $chunk_index) {
        $output_file = PROCESSED_DIR . "chunk_" . time() . "_" . $chunk_index . ".mp3";
        
        // Get total duration
        $duration = $this->getAudioDuration($file_path);
        
        // Calculate start and end times for chunk
        $chunk_duration = $duration / ceil($duration / 120); // ~120 seconds per chunk
        $start_time = $chunk_index * $chunk_duration;
        $end_time = min(($chunk_index + 1) * $chunk_duration, $duration);
        
        $cmd = sprintf(
            "%s -i %s -ss %d -t %d -c:a libmp3lame -q:a 5 %s 2>&1",
            FFMPEG_PATH,
            escapeshellarg($file_path),
            (int)$start_time,
            (int)($end_time - $start_time),
            escapeshellarg($output_file)
        );
        
        exec($cmd, $output, $return_code);
        
        if ($return_code !== 0) {
            throw new Exception("FFmpeg error: " . implode("\n", $output));
        }
        
        return $output_file;
    }
    
    /**
     * Get audio duration
     */
    public function getAudioDuration($file_path) {
        $cmd = sprintf(
            "%s -i %s 2>&1 | grep Duration",
            FFMPEG_PATH,
            escapeshellarg($file_path)
        );
        
        exec($cmd, $output);
        
        if (!empty($output) && preg_match('/Duration: (\d+):(\d+):(\d+)/', $output[0], $matches)) {
            return ($matches[1] * 3600) + ($matches[2] * 60) + $matches[3];
        }
        
        return 0;
    }
    
    /**
     * Reduce audio noise using FFmpeg
     */
    public function reduceNoise($input_file, $output_file) {
        $cmd = sprintf(
            "%s -i %s -af 'highpass=f=200, lowpass=f=3000' %s 2>&1",
            FFMPEG_PATH,
            escapeshellarg($input_file),
            escapeshellarg($output_file)
        );
        
        exec($cmd, $output, $return_code);
        
        if ($return_code !== 0) {
            throw new Exception("Noise reduction failed: " . implode("\n", $output));
        }
        
        return $output_file;
    }
    
    /**
     * Compress audio
     */
    public function compressAudio($input_file, $output_file) {
        $cmd = sprintf(
            "%s -i %s -c:a libmp3lame -b:a %s -ar %d %s 2>&1",
            FFMPEG_PATH,
            escapeshellarg($input_file),
            AUDIO_BITRATE,
            AUDIO_SAMPLE_RATE,
            escapeshellarg($output_file)
        );
        
        exec($cmd, $output, $return_code);
        
        if ($return_code !== 0) {
            throw new Exception("Compression failed: " . implode("\n", $output));
        }
        
        return $output_file;
    }
}

?>
