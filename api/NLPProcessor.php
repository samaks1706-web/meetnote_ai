<?php
/**
 * MeetNote AI - NLP Processor
 * Handles speech-to-text transcription, summarization, and key point extraction
 */

class NLPProcessor {
    private $openai_api_key;
    private $whisper_model = 'whisper-1';
    private $gpt_model = 'gpt-3.5-turbo';
    private $max_retries = 3;
    
    public function __construct() {
        $this->openai_api_key = getenv('OPENAI_API_KEY');
        if (!$this->openai_api_key) {
            throw new Exception('OPENAI_API_KEY environment variable not set');
        }
    }
    
    /**
     * Transcribe audio/video file using OpenAI Whisper
     */
    public function transcribeAudio($file_path, $language = null) {
        if (!file_exists($file_path)) {
            throw new Exception("File not found: $file_path");
        }
        
        $file_size = filesize($file_path);
        $max_size = 25 * 1024 * 1024; // 25MB limit for Whisper API
        
        if ($file_size > $max_size) {
            return $this->transcribeLargeFile($file_path, $language);
        }
        
        return $this->callWhisperAPI($file_path, $language);
    }
    
    /**
     * Handle files larger than 25MB by splitting
     */
    private function transcribeLargeFile($file_path, $language = null) {
        $transcription = '';
        
        try {
            // Use ffmpeg to convert and handle large files
            $temp_file = tempnam(sys_get_temp_dir(), 'audio_');
            $output_file = $temp_file . '.mp3';
            
            // Convert to MP3 for better compression
            shell_exec("ffmpeg -i " . escapeshellarg($file_path) . 
                      " -codec:a libmp3lame -qscale:a 4 " . 
                      escapeshellarg($output_file) . " 2>&1");
            
            if (!file_exists($output_file)) {
                throw new Exception("Audio conversion failed");
            }
            
            // Now process the converted file
            $transcription = $this->callWhisperAPI($output_file, $language);
            
            // Cleanup
            unlink($temp_file);
            unlink($output_file);
            
            return $transcription;
        } catch (Exception $e) {
            return [
                'error' => 'Large file processing failed: ' . $e->getMessage(),
                'partial_transcription' => ''
            ];
        }
    }
    
    /**
     * Call OpenAI Whisper API for transcription
     */
    private function callWhisperAPI($file_path, $language = null) {
        $retry_count = 0;
        
        while ($retry_count < $this->max_retries) {
            try {
                $file_handle = fopen($file_path, 'r');
                
                $post_fields = array(
                    'file' => new CURLFile($file_path),
                    'model' => $this->whisper_model
                );
                
                if ($language) {
                    $post_fields['language'] = $language;
                }
                
                $ch = curl_init();
                curl_setopt_array($ch, array(
                    CURLOPT_URL => 'https://api.openai.com/v1/audio/transcriptions',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $post_fields,
                    CURLOPT_HTTPHEADER => array(
                        'Authorization: Bearer ' . $this->openai_api_key
                    ),
                    CURLOPT_TIMEOUT => 600 // 10 minutes for large files
                ));
                
                $response = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curl_error = curl_error($ch);
                curl_close($ch);
                fclose($file_handle);
                
                if ($curl_error) {
                    throw new Exception("CURL Error: $curl_error");
                }
                
                if ($http_code !== 200) {
                    $error_data = json_decode($response, true);
                    throw new Exception("Whisper API Error: " . json_encode($error_data));
                }
                
                $result = json_decode($response, true);
                return $result['text'] ?? '';
                
            } catch (Exception $e) {
                $retry_count++;
                if ($retry_count >= $this->max_retries) {
                    throw new Exception("Whisper transcription failed after $this->max_retries retries: " . $e->getMessage());
                }
                sleep(2 * $retry_count); // Exponential backoff
            }
        }
    }
    
    /**
     * Generate summary using GPT-3.5
     */
    public function generateSummary($text) {
        if (strlen($text) < 100) {
            return "Text too short for summarization";
        }
        
        // Truncate to ~8000 tokens (roughly 32,000 characters)
        $text = substr($text, 0, 32000);
        
        $prompt = "Provide a concise 3-4 sentence summary of the following meeting notes:\n\n" . $text;
        
        return $this->callGPTAPI($prompt);
    }
    
    /**
     * Extract key points from transcription
     */
    public function extractKeyPoints($text) {
        if (strlen($text) < 100) {
            return [];
        }
        
        // Truncate to ~8000 tokens
        $text = substr($text, 0, 32000);
        
        $prompt = "Extract the 5-10 most important key points from the following meeting notes. " .
                  "Format each point as a bullet point. Be specific and concise:\n\n" . $text;
        
        $response = $this->callGPTAPI($prompt);
        
        // Parse bullet points
        $lines = explode("\n", $response);
        $key_points = array();
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line) && (strpos($line, '-') === 0 || strpos($line, '•') === 0 || preg_match('/^\d+\./', $line))) {
                $key_points[] = preg_replace('/^[-•\d.]\s+/', '', $line);
            }
        }
        
        return array_slice($key_points, 0, 10);
    }
    
    /**
     * Call OpenAI GPT API
     */
    private function callGPTAPI($prompt) {
        $retry_count = 0;
        
        while ($retry_count < $this->max_retries) {
            try {
                $data = json_encode(array(
                    'model' => $this->gpt_model,
                    'messages' => array(
                        array(
                            'role' => 'user',
                            'content' => $prompt
                        )
                    ),
                    'max_tokens' => 1000,
                    'temperature' => 0.7
                ));
                
                $ch = curl_init();
                curl_setopt_array($ch, array(
                    CURLOPT_URL => 'https://api.openai.com/v1/chat/completions',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $data,
                    CURLOPT_HTTPHEADER => array(
                        'Authorization: Bearer ' . $this->openai_api_key,
                        'Content-Type: application/json'
                    ),
                    CURLOPT_TIMEOUT => 60
                ));
                
                $response = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curl_error = curl_error($ch);
                curl_close($ch);
                
                if ($curl_error) {
                    throw new Exception("CURL Error: $curl_error");
                }
                
                if ($http_code !== 200) {
                    throw new Exception("GPT API returned status $http_code");
                }
                
                $result = json_decode($response, true);
                return $result['choices'][0]['message']['content'] ?? '';
                
            } catch (Exception $e) {
                $retry_count++;
                if ($retry_count >= $this->max_retries) {
                    throw new Exception("GPT API failed after $this->max_retries retries: " . $e->getMessage());
                }
                sleep(2 * $retry_count);
            }
        }
    }
    
    /**
     * Detect language from audio
     */
    public function detectLanguage($file_path) {
        try {
            $file_handle = fopen($file_path, 'r');
            
            $ch = curl_init();
            curl_setopt_array($ch, array(
                CURLOPT_URL => 'https://api.openai.com/v1/audio/transcriptions',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => array(
                    'file' => new CURLFile($file_path),
                    'model' => $this->whisper_model
                ),
                CURLOPT_HTTPHEADER => array(
                    'Authorization: Bearer ' . $this->openai_api_key
                ),
                CURLOPT_TIMEOUT => 60
            ));
            
            $response = curl_exec($ch);
            curl_close($ch);
            fclose($file_handle);
            
            $result = json_decode($response, true);
            return $result['language'] ?? 'en';
            
        } catch (Exception $e) {
            return 'en'; // Default to English
        }
    }
    
    /**
     * Remove background noise (preparation for FFmpeg processing)
     */
    public function removeBackgroundNoise($file_path) {
        try {
            $temp_file = tempnam(sys_get_temp_dir(), 'clean_audio_');
            $output_file = $temp_file . '.wav';
            
            // Use FFmpeg with noise reduction filter
            $command = "ffmpeg -i " . escapeshellarg($file_path) . 
                      " -af 'anlmdn=s=0.002:o=o' " . 
                      escapeshellarg($output_file) . " 2>&1";
            
            shell_exec($command);
            
            if (file_exists($output_file)) {
                rename($output_file, $file_path);
                return true;
            }
            
            return false;
        } catch (Exception $e) {
            error_log("Noise removal failed: " . $e->getMessage());
            return false;
        }
    }
}
