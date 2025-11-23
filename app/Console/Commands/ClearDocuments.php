<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Document;
use App\Models\DocumentChunk;

class ClearDocuments extends Command
{
    protected $signature = 'documents:clear {--force : Force clear without confirmation}';
    protected $description = 'Clear all documents and chunks';

    public function handle()
    {
        if (!$this->option('force')) {
            if (!$this->confirm('Are you sure you want to delete ALL documents and chunks?')) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }

        $docCount = Document::count();
        $chunkCount = DocumentChunk::count();

        $this->info("Deleting {$docCount} documents and {$chunkCount} chunks...");

        // Delete chunks first (foreign key constraint)
        DocumentChunk::truncate();
        Document::truncate();

        $this->info('✅ All documents and chunks deleted successfully!');
        return 0;
    }
}