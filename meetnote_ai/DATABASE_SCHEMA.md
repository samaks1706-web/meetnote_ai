<?php
/**
 * DATABASE SCHEMA CHANGES
 * 
 * Run these SQL queries to update your database for NLP & Whisper integration
 */

// ALTER TABLE files ADD COLUMN status VARCHAR(20) DEFAULT 'pending';
// ALTER TABLE files ADD COLUMN language VARCHAR(10) DEFAULT 'en';
// ALTER TABLE files ADD COLUMN keywords JSON;
// ALTER TABLE files ADD COLUMN action_items JSON;
// ALTER TABLE files ADD COLUMN sentiment JSON;
// ALTER TABLE files ADD COLUMN highlighted_text LONGTEXT;
// ALTER TABLE files ADD COLUMN duration INT DEFAULT 0;
// ALTER TABLE files ADD COLUMN error_message VARCHAR(255);
// ALTER TABLE files ADD COLUMN completed_at TIMESTAMP NULL;
// ALTER TABLE files ADD KEY idx_status (status);
// ALTER TABLE files ADD KEY idx_language (language);

// Complete updated schema:
/*
CREATE TABLE `files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `original_size` bigint(20) DEFAULT 0,
  `transcript` longtext,
  `summary` text,
  `keywords` json DEFAULT NULL,
  `action_items` json DEFAULT NULL,
  `sentiment` json DEFAULT NULL,
  `highlighted_text` longtext,
  `status` varchar(20) DEFAULT 'pending',
  `language` varchar(10) DEFAULT 'en',
  `duration` int(11) DEFAULT 0,
  `error_message` varchar(255),
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `completed_at` timestamp NULL,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  KEY `language` (`language`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
*/

?>

# Database Schema Changes

## New Columns to Add

```sql
ALTER TABLE `files` 
ADD COLUMN `status` VARCHAR(20) DEFAULT 'pending',
ADD COLUMN `language` VARCHAR(10) DEFAULT 'en',
ADD COLUMN `keywords` JSON,
ADD COLUMN `action_items` JSON,
ADD COLUMN `sentiment` JSON,
ADD COLUMN `highlighted_text` LONGTEXT,
ADD COLUMN `duration` INT DEFAULT 0,
ADD COLUMN `error_message` VARCHAR(255),
ADD COLUMN `completed_at` TIMESTAMP NULL,
ADD KEY `idx_status` (`status`),
ADD KEY `idx_language` (`language`);
```

## Complete Table Schema (Recommended)

```sql
CREATE TABLE `files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `original_size` bigint(20) DEFAULT 0,
  `transcript` longtext,
  `summary` text,
  `keywords` json DEFAULT NULL,
  `action_items` json DEFAULT NULL,
  `sentiment` json DEFAULT NULL,
  `highlighted_text` longtext,
  `status` varchar(20) DEFAULT 'pending',
  `language` varchar(10) DEFAULT 'en',
  `duration` int(11) DEFAULT 0,
  `error_message` varchar(255),
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `completed_at` timestamp NULL,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  KEY `language` (`language`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## Column Descriptions

| Column | Type | Description |
|--------|------|-------------|
| status | VARCHAR(20) | pending, uploading, processing, completed, error |
| language | VARCHAR(10) | Language code (en, hi, kn, ta, te, etc.) |
| keywords | JSON | Array of extracted keywords |
| action_items | JSON | Array of extracted action items |
| sentiment | JSON | Sentiment analysis results {sentiment, score, positive, negative} |
| highlighted_text | LONGTEXT | Transcript with highlighted keywords |
| duration | INT | Audio/video duration in seconds |
| error_message | VARCHAR(255) | Error message if processing failed |
| completed_at | TIMESTAMP | When processing was completed |

## Status Values

- `pending` - File uploaded, waiting to process
- `uploading` - File being uploaded
- `processing` - Whisper API processing
- `nlp_processing` - NLP analysis in progress
- `completed` - Processing successful
- `error` - Processing failed
