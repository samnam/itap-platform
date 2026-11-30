<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            
            $table->string('name'); // Certification Name
            $table->string('issuing_organization')->nullable(); // Issuing Organization
            $table->date('issue_date')->nullable(); // Date of Issue
            $table->string('credential_url')->nullable(); // Link to Credential
            $table->string('image')->nullable(); // Logo or Certificate Image
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_certifications');
    }
};