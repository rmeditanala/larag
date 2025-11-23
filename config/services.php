<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Claude AI Configuration
    'claude' => [
        'api_key' => env('CLAUDE_API_KEY'),
        'base_url' => env('CLAUDE_API_URL', 'https://api.anthropic.com/v1'),
        'default_model' => env('CLAUDE_DEFAULT_MODEL', 'claude-3-haiku-20240307'),
        'max_tokens' => env('CLAUDE_MAX_TOKENS', 4000),
        'timeout' => env('CLAUDE_TIMEOUT', 60),
    ],

    // Vector Database Configuration
    'vector_db' => [
        'type' => env('VECTOR_DB_TYPE', 'pinecone'), // pinecone, weaviate, chroma
        'pinecone' => [
            'api_key' => env('PINECONE_API_KEY'),
            'environment' => env('PINECONE_ENVIRONMENT'),
            'index' => env('PINECONE_INDEX', 'chatbot-docs'),
            'dimension' => env('PINECONE_DIMENSION', 1536),
        ],
        'weaviate' => [
            'url' => env('WEAVIATE_URL'),
            'api_key' => env('WEAVIATE_API_KEY'),
            'class' => env('WEAVIATE_CLASS', 'Document'),
        ],
    ],

    // Embedding Configuration (support multiple providers)
    'embedding' => [
        'provider' => env('EMBEDDING_PROVIDER', 'huggingface'), // openai, cohere, huggingface, sentence_transformers

        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_EMBEDDING_MODEL', 'text-embedding-3-small'),
        ],

        'cohere' => [
            'api_key' => env('COHERE_API_KEY'),
            'model' => env('COHERE_EMBEDDING_MODEL', 'embed-english-v3.0'),
        ],

        'huggingface' => [
            'api_key' => env('HUGGINGFACE_API_KEY'),
            'model' => env('HUGGINGFACE_MODEL', 'sentence-transformers/all-MiniLM-L6-v2'),
        ],
    ],

];
