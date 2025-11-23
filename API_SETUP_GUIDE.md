# 🔑 API Setup Guide - Alternative Options

## 🎯 Embedding API Alternatives (Choose ONE)

### 1. **Hugging Face** (Recommended - FREE)
Perfect for development and smaller projects.

**How to get API key:**
1. Go to [https://huggingface.co/](https://huggingface.co/)
2. Sign up for a free account
3. Go to **Settings → Access Tokens**
4. Create a new token (read permissions are sufficient)
5. Copy the token

**Configuration (.env):**
```env
EMBEDDING_PROVIDER=huggingface
HUGGINGFACE_API_KEY=hf_your_token_here
HUGGINGFACE_MODEL=sentence-transformers/all-MiniLM-L6-v2
```

**Available Models:**
- `sentence-transformers/all-MiniLM-L6-v2` (384 dimensions) - Fast, good quality
- `sentence-transformers/all-mpnet-base-v2` (768 dimensions) - Better quality
- `BAAI/bge-small-en-v1.5` (384 dimensions) - Excellent quality

**Pros:**
- ✅ Free tier with generous limits
- ✅ High-quality open-source models
- ✅ No credit card required
- ✅ Multiple model options

**Cons:**
- ⚠️ Rate limits on free tier
- ⚠️ Can be slower than paid options

---

### 2. **Cohere** (Affordable)
Great quality with competitive pricing.

**How to get API key:**
1. Go to [https://cohere.com/](https://cohere.com/)
2. Sign up for free account
3. Navigate to **API Keys** in dashboard
4. Generate a new API key

**Configuration (.env):**
```env
EMBEDDING_PROVIDER=cohere
COHERE_API_KEY=your_cohere_key_here
COHERE_EMBEDDING_MODEL=embed-english-v3.0
```

**Available Models:**
- `embed-english-v3.0` (1024 dimensions) - Best for English
- `embed-multilingual-v3.0` (1024 dimensions) - Multiple languages

**Pricing:** ~$0.1 per 1M tokens (very affordable)

**Pros:**
- ✅ High-quality embeddings
- ✅ Affordable pricing
- ✅ Fast response times
- ✅ Good documentation

**Cons:**
- ⚠️ Requires payment method for full access

---

### 3. **OpenAI** (Most Popular)
If you already have OpenAI access.

**How to get API key:**
1. Go to [https://platform.openai.com/](https://platform.openai.com/)
2. Create account or sign in
3. Go to **API Keys** section
4. Generate new secret key

**Configuration (.env):**
```env
EMBEDDING_PROVIDER=openai
OPENAI_API_KEY=sk-your-key-here
OPENAI_EMBEDDING_MODEL=text-embedding-3-small
```

**Available Models:**
- `text-embedding-3-small` (1536 dimensions) - Cost-effective
- `text-embedding-3-large` (3072 dimensions) - Highest quality
- `text-embedding-ada-002` (1536 dimensions) - Legacy option

**Pricing:** ~$0.02 per 1M tokens (small model)

**Pros:**
- ✅ Highest quality embeddings
- ✅ Reliable and fast
- ✅ Multiple model sizes

**Cons:**
- ⚠️ Most expensive option
- ⚠️ Requires payment method

---

### 4. **Local Embeddings** (Advanced)
Use your own server with sentence-transformers.

**Requirements:**
- Python 3.8+
- sentence-transformers library
- Sufficient RAM/CPU

**Setup (Python):**
```bash
pip install sentence-transformers numpy flask
```

**Create a simple Flask API:**
```python
# embedding_server.py
from flask import Flask, request, jsonify
from sentence_transformers import SentenceTransformer
import numpy as np

app = Flask(__name__)
model = SentenceTransformer('all-MiniLM-L6-v2')

@app.route('/embed', methods=['POST'])
def embed():
    text = request.json['text']
    embedding = model.encode(text)
    return jsonify({
        'embedding': embedding.tolist()
    })

if __name__ == '__main__':
    app.run(port=5000)
```

**Configuration (.env):**
```env
EMBEDDING_PROVIDER=sentence_transformers
EMBEDDING_LOCAL_URL=http://localhost:5000/embed
```

**Pros:**
- ✅ Completely free
- ✅ No rate limits
- ✅ Full control
- ✅ Works offline

**Cons:**
- ⚠️ Requires Python setup
- ⚠️ Need to maintain your server
- ⚠️ Requires hardware resources

---

## 📡 Pusher WebSocket Setup (Easy Options)

### Option 1: Pusher Cloud (Recommended for Development)
**Free tier includes 100 connections/day**

**How to get credentials:**
1. Go to [https://pusher.com/](https://pusher.com/)
2. Sign up for free account
3. Create a new app
4. Select **Vue.js** as frontend
5. Select **Laravel** as backend
6. Copy the credentials

**Configuration (.env):**
```env
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_app_key
PUSHER_APP_SECRET=your_app_secret
PUSHER_APP_CLUSTER=your_cluster (mt1, us2, etc)
VITE_PUSHER_APP_KEY=${PUSHER_APP_KEY}
VITE_PUSHER_APP_CLUSTER=${PUSHER_APP_CLUSTER}
```

### Option 2: Laravel WebSockets (Self-hosted)
Completely free and self-hosted.

**Install Laravel WebSockets:**
```bash
composer require beyondcode/laravel-websockets
```

**Publish configuration:**
```bash
php artisan vendor:publish --provider="BeyondCode\LaravelWebSockets\WebSocketsServiceProvider"
```

**Configuration (.env):**
```env
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_app_key
PUSHER_APP_SECRET=your_app_secret
PUSHER_APP_CLUSTER=mt1
PUSHER_HOST=127.0.0.1
PUSHER_PORT=6001
PUSHER_SCHEME=http
PUSHER_PATH=/app/${PUSHER_APP_KEY}
VITE_PUSHER_HOST=${PUSHER_HOST}
VITE_PUSHER_PORT=${PUSHER_PORT}
VITE_PUSHER_SCHEME=${PUSHER_SCHEME}
VITE_PUSHER_APP_KEY=${PUSHER_APP_KEY}
VITE_PUSHER_APP_CLUSTER=${PUSHER_APP_CLUSTER}
```

**Start WebSocket server:**
```bash
php artisan websockets:serve
```

### Option 3: Soketi (Modern Alternative)
Drop-in replacement for Pusher with better performance.

**Installation:**
```bash
# Using Docker (easiest)
docker run --rm -p 6001:6001 -p 9601:9601 quay.io/soketi/soketi:latest

# Or using npm
npm install -g @soketi/soketi
soketi start
```

**Configuration (.env):**
```env
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_app_key
PUSHER_APP_SECRET=your_app_secret
PUSHER_APP_CLUSTER=mt1
PUSHER_HOST=127.0.0.1
PUSHER_PORT=6001
```

---

## 🚀 Quick Start Recommendation

**For immediate development:**

1. **Embeddings**: Use **Hugging Face** (free)
2. **WebSockets**: Use **Pusher Cloud** (free tier)

**Setup commands:**
```bash
# 1. Get Hugging Face token from huggingface.co/settings/tokens
# 2. Get Pusher credentials from dashboard.pusher.com

# 3. Update .env file:
echo "EMBEDDING_PROVIDER=huggingface" >> .env
echo "HUGGINGFACE_API_KEY=hf_your_token_here" >> .env
echo "PUSHER_APP_ID=your_app_id" >> .env
echo "PUSHER_APP_KEY=your_key" >> .env
echo "PUSHER_APP_SECRET=your_secret" >> .env

# 4. Install dependencies
composer install
npm install

# 5. Run migrations
php artisan migrate

# 6. Start development
composer run dev
```

**Your system will be running with:**
- ✅ Claude API for chat responses
- ✅ Hugging Face for embeddings (FREE)
- ✅ Pusher for real-time updates (FREE tier)
- ✅ Local file storage
- ✅ SQLite database

---

## 📊 Cost Comparison (Per 1M tokens)

| Provider | Cost | Dimensions | Quality |
|----------|------|------------|---------|
| Hugging Face | FREE | 384-768 | Good |
| Cohere | $0.10 | 1024 | Excellent |
| OpenAI | $0.02 | 1536 | Excellent |
| Local | $0 | Variable | Good-Excellent |

---

## 🔧 Troubleshooting

**Common Issues:**

1. **Hugging Face rate limit**: Implement queue throttling
2. **Pusher connection failed**: Check cluster configuration
3. **Embedding dimension mismatch**: Update vector DB settings
4. **API key errors**: Verify environment variables are loaded

**Testing Your Setup:**
```bash
# Test Claude API
php artisan tinker
>>> app('App\Services\ClaudeApiService')->validateApiKey()

# Test embeddings
php artisan tinker
>>> $job = new App\Jobs\GenerateEmbeddings(App\Models\Document::first());
>>> $job->handle();
```

This guide should help you get your AI chatbot running without needing OpenAI for embeddings! 🚀