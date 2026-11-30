<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            
            // Media Type: photo, video, document
            $table->string('type')->index(); 
            
            // Storage path
            $table->string('file_path');
            
            // Original filename (e.g. "Contract.pdf")
            $table->string('file_name')->nullable();
            
            // File metadata
            $table->string('file_size')->nullable(); 
            $table->string('extension')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_media');
    }
};