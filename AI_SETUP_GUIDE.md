# 🤖 AI Chatbot Setup Guide

Your AI chatbot with RAG functionality is now implemented! Here's how to set it up and test it.

## ⚡ Quick Start

### 1. Configure API Keys

Add these to your `.env` file:

```env
# Claude API (Required for chat)
CLAUDE_API_KEY=your_claude_api_key_here

# Embedding API (Choose one - Hugging Face is FREE)
EMBEDDING_PROVIDER=huggingface
HUGGINGFACE_API_KEY=hf_your_huggingface_token_here

# OR use OpenAI/OpenAI
# EMBEDDING_PROVIDER=openai
# OPENAI_API_KEY=sk-your-openai-key-here
```

### 2. Get API Keys

**Claude API (Required):**
1. Go to [console.anthropic.com](https://console.anthropic.com/)
2. Create account or sign in
3. Generate an API key
4. Copy and add to `.env`

**Hugging Face (FREE - Recommended):**
1. Go to [huggingface.co/settings/tokens](https://huggingface.co/settings/tokens)
2. Create a new token (read permissions are fine)
3. Copy and add to `.env`

**OpenAI (Optional):**
1. Go to [platform.openai.com](https://platform.openai.com/)
2. Create API key
3. Add to `.env` if you prefer OpenAI

### 3. Test the Setup

```bash
# Test AI functionality
php artisan ai:test

# Set up sample documents for testing
php artisan ai:setup-test-docs

# Process the embeddings
php artisan queue:work
```

### 4. Start the Application

```bash
# Start all services
composer run dev

# Or individually:
php artisan serve
npm run dev
php artisan queue:work
```

## 🎯 How to Use

### Basic Chat (No Documents)
1. Go to `/chat` in your browser
2. Click "New Conversation"
3. Start chatting with Claude AI

### RAG Chat (With Documents)
1. Upload documents at `/documents`
2. Wait for processing (check status)
3. Start chatting - AI will use your documents for context!

## 🔧 What's Been Implemented

### ✅ AI Core Features
- **Claude API Integration**: Full Claude API support with multiple models
- **Conversation Management**: Create, manage, and archive conversations
- **Message History**: Persistent chat history with context
- **Real-time Updates**: Live message streaming (WebSockets ready)

### ✅ RAG (Retrieval-Augmented Generation)
- **Document Upload**: Support for TXT, HTML, MD, PDF, DOCX
- **Automatic Processing**: Text extraction and chunking
- **Multiple Embedding Providers**: Hugging Face (FREE), OpenAI, Cohere
- **Vector Search**: Intelligent document retrieval
- **Source Citations**: AI tells you which documents it used

### ✅ User Experience
- **Modern UI**: Clean Vue.js + Tailwind CSS interface
- **Responsive Design**: Works on all devices
- **Error Handling**: Graceful fallbacks and error messages
- **Performance**: Optimized for speed and efficiency

## 🛠️ Advanced Configuration

### Vector Database Setup (Optional)
For better RAG performance, set up a vector database:

```env
# Pinecone (Recommended)
VECTOR_DB_TYPE=pinecone
PINECONE_API_KEY=your_pinecone_key
PINECONE_ENVIRONMENT=your_env
PINECONE_INDEX=chatbot-docs

# Or use local database fallback
VECTOR_DB_TYPE=local
```

### Queue Configuration
For background processing:

```env
# Use Redis for better performance
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

### Broadcasting Setup
For real-time updates:

```env
# Pusher (Free tier available)
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_app_key
PUSHER_APP_SECRET=your_app_secret
PUSHER_APP_CLUSTER=mt1
```

## 🧪 Testing Commands

```bash
# Test all AI functionality
php artisan ai:test

# Check RAG status
php artisan tinker
>>> app('App\Services\RAGService')->getStatus()

# Test Claude API directly
php artisan tinker
>>> app('App\Services\ClaudeApiService')->sendMessage([
    ['role' => 'user', 'content' => 'Hello!']
]);

# Create test documents
php artisan ai:setup-test-docs
```

## 🔍 Troubleshooting

### Claude API Not Working
- Check your API key is valid
- Ensure you have credits in your Claude account
- Check network connectivity

### Documents Not Processing
- Ensure embedding provider is configured
- Check queue is running: `php artisan queue:work`
- Review error logs: `php artisan log:tail`

### No RAG Context
- Upload and process documents first
- Check if embeddings were generated
- Verify vector database connection

### Performance Issues
- Use Redis for queues
- Set up proper vector database
- Optimize chunk sizes in document processing

## 📊 Monitoring & Analytics

### Check System Status
- Visit `/chat/rag-status` for RAG status
- Check `/chat/suggestions` for available suggestions
- Monitor queue jobs with Laravel Telescope (if installed)

### Log Monitoring
```bash
# Real-time logs
php artisan log:tail

# Monitor queue failures
php artisan queue:failed
```

## 🚀 Next Steps

### Phase 2 Enhancements (Ready to Implement)
1. **Advanced Vector Search**: Better similarity algorithms
2. **Document Versioning**: Track document changes
3. **Multi-language Support**: Claude multi-language + embeddings
4. **Voice Interface**: Speech-to-text and text-to-speech
5. **Advanced Analytics**: Usage tracking and insights

### Customization Ideas
1. **Custom Prompts**: Tailor AI behavior
2. **Document Categories**: Organize knowledge base
3. **User Roles**: Different access levels
4. **API Endpoints**: Integration with other systems
5. **Webhooks**: Real-time notifications

## 🎉 Success!

Your AI chatbot is now fully functional with:
- ✅ Claude AI integration
- ✅ RAG capabilities
- ✅ Document management
- ✅ Real-time chat interface
- ✅ Multiple embedding providers
- ✅ Error handling and fallbacks

Start chatting and building your knowledge base! 🚀

---

**Need Help?**
- Check logs: `php artisan log:tail`
- Run tests: `php artisan ai:test`
- Review the API_SETUP_GUIDE.md for alternative configurations