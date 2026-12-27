<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable();
            $table->string('role')->default('applicant');
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('registration_number')->nullable()->unique();
            $table->string('academic_year', 9)->nullable();
            $table->string('pathway');
            $table->longText('form_data');
            $table->string('status')->default('submitted');
            $table->string('verification_status')->default('pending');
            $table->decimal('test_score', 5, 2)->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->string('selection_result')->default('pending');
            $table->timestamp('announced_at')->nullable();
            $table->string('readmission_status')->default('not_started');
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->text('nik');
            $table->text('nisn');
            $table->timestamps();
        });

        Schema::create('student_parents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('mother_name')->nullable();
            $table->text('mother_nik')->nullable();
            $table->string('mother_job')->nullable();
            $table->string('mother_phone', 30)->nullable();
            $table->string('father_name')->nullable();
            $table->text('father_nik')->nullable();
            $table->string('father_job')->nullable();
            $table->string('father_phone', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('report_card_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->decimal('average_score', 5, 2);
            $table->unique(['registration_id', 'semester']);
            $table->timestamps();
        });

        Schema::create('registration_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->string('document_type');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size');
            $table->string('verification_status')->default('pending');
            $table->text('verification_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->unique(['registration_id', 'document_type']);
            $table->timestamps();
        });

        Schema::create('selection_pathways', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedInteger('quota')->nullable();
            $table->boolean('requires_test')->default(false);
            $table->json('rules')->nullable();
            $table->boolean('active')->default(false);
            $table->timestamps();
        });

        Schema::create('registration_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('test_at')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('amount')->nullable();
            $table->string('method')->default('manual_transfer');
            $table->string('proof_path')->nullable();
            $table->string('status')->default('not_submitted');
            $table->text('verification_note')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('registration_announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('result')->default('pending');
            $table->text('message')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_announcements');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('registration_tests');
        Schema::dropIfExists('selection_pathways');
        Schema::dropIfExists('registration_documents');
        Schema::dropIfExists('report_card_scores');
        Schema::dropIfExists('student_parents');
        Schema::dropIfExists('students');
        Schema::dropIfExists('registrations');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'role']);
        });
    }
};
