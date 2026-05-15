<?php
/**
 * OpenAI Whisper API Handler
 * Handles speech-to-text transcription with support for large files
 */

class WhisperHandler {
    private $api_key;
    private $model = 'whisper-1';
    private $api_endpoint = 'https://api.openai.com/v1/audio/transcriptions';
    private $chunk_size = 25 * 1024 * 1024; // 25MB chunks
    private $timeout = 600; // 10 minutes
    private $retry_attempts = 3;

    public function __construct($api_key) {
        $this->api_key = $api_key;
    }

    /**
     * Transcribe audio file
     */
    public function transcribe($file_path, $language = 'en') {
        if (!file_exists($file_path)) {
            throw new Exception('File not found: ' . $file_path);
        }

        $file_size = filesize($file_path);
        
        // If file is larger than 25MB, use chunking
        if ($file_size > $this->chunk_size) {
            return $this->transcribeChunked($file_path, $language);
        }
        
        return $this->transcribeSingle($file_path, $language);
    }

    /**
     * Transcribe single file (under 25MB)
     */
    private function transcribeSingle($file_path, $language = 'en') {
        $attempt = 0;
        
        while ($attempt < $this->retry_attempts) {
            try {
                $curl = curl_init();
                curl_setopt_array($curl, [
                    CURLOPT_URL => $this->api_endpoint,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => $this->timeout,
                    CURLOPT_POST => true,
                    CURLOPT_HTTPHEADER => [
                        'Authorization: Bearer ' . $this->api_key
                    ],
                    CURLOPT_POSTFIELDS => [
                        'file' => new CURLFile($file_path),
                        'model' => $this->model,
                        'language' => $language
                    ]
                ]);

                $response = curl_exec($curl);
                $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
                curl_close($curl);

                if ($http_code === 200) {
                    $data = json_decode($response, true);
                    return $data['text'] ?? '';
                } else {
                    throw new Exception('API error: ' . $response);
                }
            } catch (Exception $e) {
                $attempt++;
                if ($attempt >= $this->retry_attempts) {
                    throw $e;
                }
                sleep(2 * $attempt); // Exponential backoff
            }
        }
    }

    /**
     * Transcribe large file using chunks
     */
    private function transcribeChunked($file_path, $language = 'en') {
        $transcripts = [];
        $file_handle = fopen($file_path, 'rb');
        $chunk_index = 0;

        while (!feof($file_handle)) {
            // Read chunk
            $chunk_data = fread($file_handle, $this->chunk_size);
            if (empty($chunk_data)) break;

            // Write temporary chunk file
            $chunk_file = sys_get_temp_dir() . '/chunk_' . $chunk_index . '.mp3';
            file_put_contents($chunk_file, $chunk_data);

            try {
                // Transcribe chunk
                $transcript = $this->transcribeSingle($chunk_file, $language);
                $transcripts[] = $transcript;
            } finally {
                unlink($chunk_file);
            }

            $chunk_index++;
        }

        fclose($file_handle);
        return implode(' ', $transcripts);
    }

    /**
     * Get audio duration (requires ffprobe)
     */
    public function getAudioDuration($file_path) {
        if (!command_exists('ffprobe')) {
            return null;
        }

        $command = "ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1:csv=p=0 " . escapeshellarg($file_path);
        $output = shell_exec($command);
        return (int)$output;
    }

    /**
     * Check if command exists
     */
    private function commandExists($cmd) {
        $return = shell_exec(which($cmd));
        return (empty($return) ? false : true);
    }
}

?>