# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is an AI Chatbot with RAG (Retrieval-Augmented Generation) system built with Laravel Inertia and Vue.js. The application integrates with Anthropic's Claude API to provide intelligent conversational AI with document-based knowledge retrieval.

## Tech Stack

- **Backend**: Laravel 12 (PHP 8.2+) with Inertia.js
- **Frontend**: Vue.js 3 + TypeScript with Vite
- **Authentication**: Laravel Fortify
- **Styling**: Tailwind CSS v4
- **Database**: SQLite (default), configurable for PostgreSQL
- **Queue System**: Laravel Queues with Redis/Database driver
- **Real-time**: Laravel WebSockets/Pusher
- **Testing**: Pest PHP for backend, Vue Test Utils for frontend

## Development Commands

### Backend Development
```bash
# Start development server with all services
composer run dev

# Start just the Laravel server
php artisan serve

# Run queue worker
php artisan queue:listen --tries=1

# Run migrations
php artisan migrate

# Fresh migration with seeding
php artisan migrate:fresh --seed

# Clear caches
php artisan config:clear
php artisan cache:clear
php artisan route:clear
```

### Frontend Development
```bash
# Install dependencies
npm install

# Start Vite development server
npm run dev

# Build for production
npm run build

# Build with SSR
npm run build:ssr

# Lint and format
npm run lint
npm run format
npm run format:check
```

### Testing
```bash
# Run all tests
composer run test
# or
php artisan test

# Run specific test file
php artisan test --filter Feature/ChatTest

# Run pest tests with coverage
php artisan test --coverage

# Run Dusk browser tests
php artisan dusk
```

## Architecture Overview

### Directory Structure
- `app/Http/Controllers/` - Laravel controllers for API endpoints
- `app/Models/` - Eloquent models (Conversation, Message, Document, User)
- `app/Services/` - Business logic (ClaudeApiService, RAGService, DocumentProcessor)
- `app/Jobs/` - Background jobs for document processing
- `resources/js/pages/` - Vue.js page components rendered by Inertia
- `resources/js/components/` - Reusable Vue components
- `database/migrations/` - Database schema migrations
- `database/factories/` - Model factories for testing
- `routes/web.php` - Web routes with Inertia rendering
- `routes/api.php` - API routes for chat functionality

### Key Components

#### Models & Database
- **User**: Standard Laravel user with Fortify authentication
- **Conversation**: Chat session belonging to a user
- **Message**: Individual messages within conversations (user/assistant)
- **Document**: Uploaded documents for RAG knowledge base
- **DocumentChunk**: Processed text chunks with embeddings

#### Services
- **ClaudeApiService**: Handles communication with Claude API
- **RAGService**: Manages retrieval-augmented generation logic
- **DocumentProcessor**: Handles text extraction and chunking
- **EmbeddingService**: Generates and manages vector embeddings

#### Frontend Architecture
- Uses Inertia.js for SPA-like experience without separate API
- State management with Pinia stores for real-time data
- Vue components use TypeScript and Tailwind CSS
- Real-time updates via Laravel Echo and WebSockets

### Authentication Flow
- Laravel Fortify handles authentication (login, registration, password reset)
- Authentication middleware protects chat and document management routes
- User data shared globally via Inertia middleware

### RAG Pipeline
1. Document upload → Storage → Processing Queue
2. Text extraction and chunking → Generate embeddings
3. Store chunks in vector database (Pinecone/Weaviate)
4. User query → Vector similarity search → Context retrieval
5. Enhanced prompt with context → Claude API → Response with citations

## Environment Configuration

Key environment variables for RAG functionality:
- `CLAUDE_API_KEY` - Anthropic Claude API key
- `VECTOR_DB_TYPE` - Type of vector database (pinecone, weaviate)
- `PINECONE_API_KEY` - Pinecone API credentials
- `QUEUE_CONNECTION` - Queue driver (redis recommended)

## Development Workflow

1. **Feature Development**: Create Laravel migrations first, then models, services, controllers, finally Vue components
2. **Testing**: Write Pest tests for models and services, feature tests for user workflows
3. **Frontend**: Use Vite HMR for rapid development, test components with Vue Test Utils
4. **Background Jobs**: Test queue jobs with `php artisan queue:work --timeout=0`

## Important Patterns

- Use Laravel's HTTP client for external API calls (Claude, vector DB)
- Leverage Inertia's lazy loading for large data sets
- Implement proper error handling and user feedback in Vue components
- Use Laravel's validation rules for both web and API requests
- Follow PSR-4 autoloading standards for all PHP classes

## Security Considerations

- Validate all file uploads using Laravel's validation rules
- Sanitize user inputs before processing with AI services
- Implement proper rate limiting for Claude API calls
- Use Laravel's built-in CSRF protection
- Secure API keys in environment variables, never commit to repo