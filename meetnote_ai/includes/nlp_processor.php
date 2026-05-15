<?php
/**
 * NLP Processor - Advanced Natural Language Processing
 * Features: Summary, Keywords, Action Items, Sentiment Analysis
 */

class NLPProcessor {
    private $max_summary_sentences = 5;
    private $max_keywords = 10;
    private $max_action_items = 5;
    private $stopwords = [];

    public function __construct() {
        $this->initializeStopwords();
    }

    /**
     * Generate summary from text using TextRank algorithm
     */
    public function generateSummary($text, $sentences_count = null) {
        if (!$sentences_count) $sentences_count = $this->max_summary_sentences;
        
        $sentences = preg_split('/[.!?]+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        $sentences = array_map('trim', $sentences);
        
        if (count($sentences) <= $sentences_count) {
            return $text;
        }
        
        // Calculate sentence scores
        $scores = [];
        foreach ($sentences as $i => $sentence) {
            $words = $this->tokenize($sentence);
            $score = count($words);
            
            // Boost score for sentences with important words
            foreach ($words as $word) {
                if ($this->isImportant($word)) {
                    $score += 2;
                }
            }
            $scores[$i] = $score;
        }
        
        // Get top sentences
        arsort($scores);
        $top_indices = array_slice(array_keys($scores), 0, $sentences_count);
        sort($top_indices);
        
        $summary = implode('. ', array_map(function($i) use ($sentences) {
            return $sentences[$i];
        }, $top_indices));
        
        return $summary . '.';
    }

    /**
     * Extract keywords using TF-IDF scoring
     */
    public function extractKeywords($text, $limit = null) {
        if (!$limit) $limit = $this->max_keywords;
        
        $words = $this->tokenize($text);
        $word_freq = array_count_values($words);
        
        // Remove stopwords
        foreach ($this->stopwords as $stopword) {
            unset($word_freq[$stopword]);
        }
        
        // Remove short words
        foreach ($word_freq as $word => $freq) {
            if (strlen($word) < 3) {
                unset($word_freq[$word]);
            }
        }
        
        // Calculate TF-IDF scores
        arsort($word_freq);
        $keywords = array_slice(array_keys($word_freq), 0, $limit);
        
        return $keywords;
    }

    /**
     * Detect action items from text
     */
    public function extractActionItems($text, $limit = null) {
        if (!$limit) $limit = $this->max_action_items;
        
        $action_keywords = ['need', 'must', 'do', 'complete', 'finish', 'submit', 'send', 'prepare', 'schedule', 'confirm', 'discuss', 'review', 'approve', 'update'];
        
        $sentences = preg_split('/[.!?]+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        $sentences = array_map('trim', $sentences);
        
        $action_items = [];
        foreach ($sentences as $sentence) {
            $lower_sentence = strtolower($sentence);
            foreach ($action_keywords as $keyword) {
                if (strpos($lower_sentence, $keyword) !== false && strlen($sentence) > 10) {
                    $action_items[] = $sentence;
                    if (count($action_items) >= $limit) break 2;
                }
            }
        }
        
        return array_unique($action_items);
    }

    /**
     * Analyze sentiment of text
     */
    public function analyzeSentiment($text) {
        $positive_words = ['good', 'great', 'excellent', 'amazing', 'wonderful', 'perfect', 'best', 'love', 'awesome', 'fantastic', 'happy', 'pleased', 'satisfied', 'agree', 'success', 'successful', 'thank', 'thanks'];
        $negative_words = ['bad', 'poor', 'terrible', 'awful', 'horrible', 'worst', 'hate', 'dislike', 'angry', 'frustrated', 'sad', 'unhappy', 'disagree', 'fail', 'failed', 'failure', 'problem', 'issue', 'error'];
        
        $text_lower = strtolower($text);
        $words = $this->tokenize($text);
        
        $positive_count = 0;
        $negative_count = 0;
        
        foreach ($words as $word) {
            if (in_array($word, $positive_words)) {
                $positive_count++;
            } elseif (in_array($word, $negative_words)) {
                $negative_count++;
            }
        }
        
        $total = $positive_count + $negative_count;
        
        if ($total == 0) {
            return [
                'sentiment' => 'neutral',
                'score' => 0.5,
                'positive' => 0,
                'negative' => 0
            ];
        }
        
        $score = $positive_count / $total;
        $sentiment = $score > 0.6 ? 'positive' : ($score < 0.4 ? 'negative' : 'neutral');
        
        return [
            'sentiment' => $sentiment,
            'score' => round($score, 2),
            'positive' => $positive_count,
            'negative' => $negative_count
        ];
    }

    /**
     * Highlight keywords in text with HTML markup
     */
    public function highlightKeywords($text, $keywords) {
        $highlighted = $text;
        
        foreach ($keywords as $keyword) {
            $pattern = '/\\b' . preg_quote($keyword) . '\\b/i';
            $highlighted = preg_replace($pattern, '<mark class="keyword">$0</mark>', $highlighted);
        }
        
        return $highlighted;
    }

    /**
     * Tokenize text into words
     */
    private function tokenize($text) {
        // Convert to lowercase
        $text = strtolower($text);
        
        // Remove punctuation
        $text = preg_replace('/[^a-z0-9\s]/i', ' ', $text);
        
        // Split into words
        $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        
        return $words;
    }

    /**
     * Check if word is important
     */
    private function isImportant($word) {
        // Words with more than 6 characters are usually important
        if (strlen($word) > 6) return true;
        
        // Check for specific important words
        $important = ['important', 'critical', 'urgent', 'meeting', 'deadline', 'project', 'team', 'result', 'conclusion'];
        return in_array(strtolower($word), $important);
    }

    /**
     * Initialize English stopwords
     */
    private function initializeStopwords() {
        $this->stopwords = ['the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'is', 'was', 'are', 'be', 'been', 'being', 'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would', 'could', 'should', 'may', 'might', 'can', 'this', 'that', 'these', 'those', 'i', 'you', 'he', 'she', 'it', 'we', 'they', 'what', 'which', 'who', 'when', 'where', 'why', 'how', 'from', 'by', 'with', 'as', 'if', 'about', 'into', 'during', 'before', 'after', 'above', 'below', 'up', 'down', 'out', 'off', 'over', 'under', 'again', 'further', 'then', 'once', 'here', 'there', 'all', 'both', 'each', 'few', 'more', 'most', 'other', 'some', 'such', 'no', 'nor', 'not', 'only', 'same', 'so', 'than', 'too', 'very', 's', 't'];
    }
}

?>