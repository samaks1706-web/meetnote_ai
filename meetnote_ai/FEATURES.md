# MeetNote AI - NLP & Whisper Integration Setup Guide

## 🎯 Overview

MeetNote AI now includes:
- ✅ **OpenAI Whisper API** - Speech-to-text transcription
- ✅ **Advanced NLP Processing** - Summary, keywords, action items, sentiment
- ✅ **Large File Support** - Up to 1GB audio/video files
- ✅ **Multi-language** - 20+ languages including Indian languages
- ✅ **Noise Reduction** - Background noise removal
- ✅ **Real-time Progress** - Live status tracking

## 📋 Files Added

### Backend Files (PHP)
1. **`includes/nlp_processor.php`** - NLP analysis engine
2. **`includes/whisper_handler.php`** - Whisper API handler
3. **`config_whisper.php`** - Configuration settings
4. **`api/whisper.php`** - Main processing endpoint
5. **`api/check_progress.php`** - Progress tracking API

### Frontend Files
6. **`upload_advanced.php`** - Enhanced upload UI

### Configuration Files
7. **`.env.example`** - Environment template
8. **`DATABASE_SCHEMA.md`** - SQL schema updates

## 🚀 Quick Setup

### Step 1: Get OpenAI API Key

1. Visit: https://platform.openai.com/api-keys
2. Click "Create new secret key"
3. Copy the key (starts with `sk-`)

### Step 2: Configure Environment

```bash
# Copy example to .env
cp .env.example .env

# Edit .env file and add your API key
nano .env
```

Add this line:
```
OPENAI_API_KEY=sk-your-key-here
```

### Step 3: Update Database

Run the following SQL queries in your database:

```sql
-- Add new columns to files table
ALTER TABLE `files` 
ADD COLUMN `status` VARCHAR(20) DEFAULT 'pending',
ADD COLUMN `language` VARCHAR(10) DEFAULT 'en',
ADD COLUMN `keywords` JSON,
ADD COLUMN `action_items` JSON,
ADD COLUMN `sentiment` JSON,
ADD COLUMN `highlighted_text` LONGTEXT,
ADD COLUMN `duration` INT DEFAULT 0,
ADD COLUMN `error_message` VARCHAR(255),
ADD COLUMN `completed_at` TIMESTAMP NULL;

-- Add indexes for better performance
CREATE INDEX idx_status ON files(status);
CREATE INDEX idx_language ON files(language);
```

### Step 4: Create Upload Directories

```bash
mkdir -p uploads/audio
mkdir -p uploads/processed
mkdir -p logs
chmod 755 uploads logs
```

### Step 5: Install FFmpeg (Optional but Recommended)

**For Noise Reduction & Compression**

Ubuntu/Debian:
```bash
sudo apt-get install ffmpeg
```

macOS:
```bash
brew install ffmpeg
```

Windows:
- Download from: https://ffmpeg.org/download.html

### Step 6: Test the Installation

1. Go to: `http://yoursite.com/meetnote_ai/upload_advanced.php`
2. Upload a small audio file (< 10MB to test)
3. Check processing logs in `logs/processing.log`

## 📊 NLP Features Explained

### 1. **Automatic Summary**
- Extracts 5 most important sentences
- Uses TextRank algorithm
- Configurable in `config_whisper.php`

### 2. **Keyword Extraction**
- Identifies 10 most important keywords
- Uses TF-IDF scoring
- Keywords highlighted in transcript

### 3. **Action Items**
- Detects tasks and next steps
- Looks for action words: "need", "must", "do", "complete", etc.
- Limited to 5 items

### 4. **Sentiment Analysis**
- Analyzes tone: positive/negative/neutral
- Returns confidence score (0-1)
- Useful for meeting analysis

### 5. **Text Highlighting**
- Keywords marked with yellow background
- HTML formatted for display
- Improves readability

## 🔧 Configuration Options

Edit `config_whisper.php` to customize:

```php
// Whisper settings
define("WHISPER_MODEL", "whisper-1");

// File size limit
define("MAX_FILE_SIZE", 1024 * 1024 * 1024); // 1GB

// NLP Features
define("NLP_ENABLED", true);
define("ENABLE_SUMMARY", true);
define("ENABLE_KEYWORDS", true);
define("ENABLE_ACTION_ITEMS", true);
define("ENABLE_SENTIMENT", true);

// Audio processing
define("ENABLE_COMPRESSION", true);
define("ENABLE_NOISE_REDUCTION", true);
define("AUDIO_BITRATE", "128k");
define("AUDIO_SAMPLE_RATE", 16000);

// Processing
define("TIMEOUT", 600); // 10 minutes
define("RETRY_ATTEMPTS", 3);
```

## 💻 Usage

### Upload a File

1. **Go to**: `upload_advanced.php`
2. **Select** audio/video file
3. **Choose** output language
4. **Click** "Upload & Process"
5. **Monitor** progress in real-time
6. **View** results with all NLP features

### Supported Formats
- MP3, WAV, M4A, FLAC, OGG
- MP4, AVI, MOV, FLV, WebM
- Up to 1GB file size

### Supported Languages
| Code | Language | Code | Language |
|------|----------|------|----------|
| en   | English  | es   | Spanish  |
| hi   | Hindi    | fr   | French   |
| kn   | Kannada  | de   | German   |
| ta   | Tamil    | pt   | Portuguese |
| te   | Telugu   | ja   | Japanese |
| ml   | Malayalam | zh   | Chinese  |
| mr   | Marathi  | ar   | Arabic   |
| gu   | Gujarati | ko   | Korean   |

## 💰 Cost Estimation

**OpenAI Whisper Pricing**: ~$0.006 per minute

**Examples:**
- 30 min meeting: ~$0.18
- 1 hour recording: ~$0.36
- 10 files/day: ~$1.80/day

## 🐛 Troubleshooting

### "API key not configured"
- Check `.env` file
- Verify API key format (should start with `sk-`)
- Restart PHP process

### "FFmpeg not found"
- Install FFmpeg (see Step 5)
- Update FFmpeg path in config if non-standard
- Audio processing still works without FFmpeg

### "File too large"
- Max file size: 1GB
- Files > 25MB are automatically split into chunks
- Processing takes longer for large files

### "Database error"
- Run SQL schema updates (Step 3)
- Check database connection in `config.php`
- Verify user has ALTER TABLE permissions

### "Transcription taking too long"
- Normal for large files (1 minute audio ≈ 5 seconds processing)
- Check API status: https://status.openai.com/
- Verify internet connection

## 📝 Database Schema

Your `files` table now includes:

| Column | Type | Purpose |
|--------|------|---------|
| status | VARCHAR | pending/processing/completed/error |
| language | VARCHAR | Language code (en, hi, kn, etc.) |
| keywords | JSON | Extracted keywords array |
| action_items | JSON | Detected action items |
| sentiment | JSON | Sentiment analysis result |
| highlighted_text | LONGTEXT | Transcript with highlighted keywords |
| duration | INT | Audio duration in seconds |
| error_message | VARCHAR | Error details if failed |
| completed_at | TIMESTAMP | When processing finished |

## 🧪 Testing

### Test with Sample Audio

Create a test file or use online audio tools:
1. Generate short audio file (~1-2 minutes)
2. Upload to test system
3. Verify processing completes
4. Check results

### View Processing Logs

```bash
tail -f logs/processing.log
tail -f logs/errors.log
```

## 🔐 Security Notes

- **API Key**: Keep `.env` file private, never commit to git
- **File Upload**: Validate file extensions and MIME types
- **Database**: Use prepared statements (already implemented)
- **Permissions**: Set proper folder permissions (755)

## 📊 Performance Tips

1. Enable compression to reduce file size
2. Enable noise reduction for better accuracy
3. Use appropriate bitrate (128k is good balance)
4. Process files during off-peak hours if possible
5. Monitor API usage regularly

## 🆘 Support Resources

- **OpenAI API Docs**: https://platform.openai.com/docs
- **Whisper Guide**: https://platform.openai.com/docs/guides/speech-to-text
- **FFmpeg Manual**: https://ffmpeg.org/documentation.html
- **GitHub Issues**: Check repository issues

## ✨ Next Steps

1. ✅ Complete setup
2. 🧪 Test with sample files
3. 📊 Monitor API usage
4. 🎨 Customize UI/styling
5. 🚀 Deploy to production
6. 📈 Scale as needed

---

**Questions?** Check logs or contact support!

**Happy transcribing! 🎉**
