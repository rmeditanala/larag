# 📄 Sample Documents for Testing

This directory contains sample documents in various formats for testing the AI chatbot's document upload and RAG (Retrieval-Augmented Generation) functionality.

## Available Sample Files

### 1. 📝 `sample_document.txt`
- **Format:** Plain Text
- **Topic:** Artificial Intelligence Overview
- **Content:** Comprehensive introduction to AI concepts, machine learning, applications, challenges, and future trends
- **Size:** ~4KB
- **Best for:** Testing basic text processing and RAG functionality

### 2. 🌐 `sample_document.html`
- **Format:** HTML with CSS styling
- **Topic:** Web Development Introduction
- **Content:** Complete guide to frontend/backend development, modern practices, tools, and career paths
- **Features:** Styled with CSS, includes code examples, structured with semantic HTML
- **Size:** ~8KB
- **Best for:** Testing HTML parsing and content extraction

### 3. 📝 `sample_document.md`
- **Format:** Markdown
- **Topic:** Climate Change Comprehensive Guide
- **Content:** In-depth analysis of climate science, impacts, solutions, and individual actions
- **Features:** Headers, lists, emphasis, code blocks, structured content
- **Size:** ~6KB
- **Best for:** Testing Markdown parsing and structured content handling

### 4. 📄 `sample_document.docx`
- **Format:** Microsoft Word Document (placeholder)
- **Topic:** Digital Transformation Business Proposal
- **Content:** Executive summary, timeline, budget, and implementation strategy
- **Note:** This is a placeholder file - in production, you'd use a proper DOCX file
- **Best for:** Testing DOCX processing capabilities

## 🧪 Testing Recommendations

### Easy Tests (Start Here):
1. **Upload `sample_document.txt`** - Simple text, should work immediately
2. **Upload `sample_document.md`** - Markdown parsing test
3. **Upload `sample_document.html`** - HTML parsing test

### Advanced Tests:
1. **Upload `sample_document.docx`** - Requires DOCX processing library
2. **Test with PDF files** - Requires `pdftotext` tool installation
3. **Test large files** - Check performance and memory usage

## 🔍 What to Test

### Upload Process:
- ✅ File selection dialog works
- ✅ Title auto-populates from filename
- ✅ Upload progress bar shows progress
- ✅ Error handling for unsupported formats

### Post-Upload:
- ✅ Document appears in list with correct status
- ✅ Status changes: uploading → processing → completed/failed
- ✅ Real-time status updates work
- ✅ File size displays correctly
- ✅ Delete functionality works

### RAG Integration:
- ✅ Documents get processed into chunks
- ✅ Embeddings are generated successfully
- ✅ Chat can retrieve information from uploaded documents
- ✅ Sources are properly cited in responses

## 🚀 Quick Test Workflow

1. **Start with TXT file:** Upload `sample_document.txt`
2. **Verify processing:** Check status changes to "completed"
3. **Test chat:** Ask questions about AI concepts
4. **Verify RAG:** Chat should reference the uploaded document
5. **Test other formats:** Repeat with HTML and MD files

## 📊 Expected Content Coverage

These sample documents provide coverage for:
- **Technical content** (AI, Web Development)
- **Scientific content** (Climate Change)
- **Business content** (Digital Transformation)
- **Different text structures** (lists, headers, emphasis)
- **Various formatting** (code blocks, styling, semantic HTML)

## 🛠️ Troubleshooting

If uploads fail:
1. Check file format is supported
2. Verify queue worker is running: `php artisan queue:work --queue=*`
3. Check Laravel logs: `tail -f storage/logs/laravel.log`
4. Verify file permissions and storage settings

## 💡 Pro Tips

1. **Start small** - Begin with short text files
2. **Monitor logs** - Keep an eye on processing logs
3. **Test incrementally** - Add complexity gradually
4. **Use console** - Browser DevTools show detailed debug information
5. **Clean test** - Clear documents table between test runs if needed

These sample files should help you thoroughly test the document upload and RAG functionality of your AI chatbot! 🎯