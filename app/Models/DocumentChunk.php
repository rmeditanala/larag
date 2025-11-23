<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentChunk extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_id',
        'content',
        'embedding',
        'chunk_order',
        'vector_id',
    ];

    protected $casts = [
        'embedding' => 'array',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function hasEmbedding(): bool
    {
        return !is_null($this->embedding) && !empty($this->embedding);
    }

    public function getWordCountAttribute(): int
    {
        return str_word_count(strip_tags($this->content));
    }

    public function scopeForDocument($query, $documentId)
    {
        return $query->where('document_id', $documentId);
    }

    public function scopeWithEmbedding($query)
    {
        return $query->whereNotNull('embedding')->where('embedding', '!=', '');
    }

    public function scopeByOrder($query, $order = 'asc')
    {
        return $query->orderBy('chunk_order', $order);
    }
}