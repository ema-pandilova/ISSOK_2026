<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::ensureVectorExtensionExists();   // CREATE EXTENSION IF NOT EXISTS vector

        Schema::create('chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');            // 0, 1, 2... inside the document
            $table->string('heading')->nullable();          // the section the chunk comes from
            $table->string('anchor')->nullable();           // #anchor of that section, for links
            $table->text('content');
            $table->unsignedInteger('tokens');              // estimate: characters / 4
            $table->vector('embedding', dimensions: config('rag.dimensions'))->index();   // HNSW index, cosine
            $table->fullText('content');                    // for keyword search
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chunks');
    }
};
