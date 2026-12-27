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

        Schema::table('registrations', function (Blueprint $table) {
            $table->string('registration_number')->nullable()->unique();
            $table->string('academic_year', 9)->nullable();
            $table->string('pathway')->nullable();
            $table->longText('form_data')->nullable();
            $table->string('verification_status')->default('pending');
            $table->decimal('test_score', 5, 2)->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->string('selection_result')->default('pending');
            $table->timestamp('announced_at')->nullable();
            $table->string('readmission_status')->default('not_started');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->text('nik')->change();
            $table->text('nisn')->change();
        });

        Schema::table('student_parents', function (Blueprint $table) {
            $table->text('mother_nik')->change();
            $table->text('father_nik')->change();
        });

        Schema::table('registration_documents', function (Blueprint $table) {
            $table->string('verification_status')->default('pending');
            $table->text('verification_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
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

        Schema::table('registration_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['verification_status', 'verification_note', 'verified_at']);
        });

        Schema::table('student_parents', function (Blueprint $table) {
            $table->string('mother_nik', 16)->change();
            $table->string('father_nik', 16)->change();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->string('nik', 16)->change();
            $table->string('nisn', 10)->change();
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropUnique(['registration_number']);
            $table->dropColumn([
                'registration_number',
                'academic_year',
                'pathway',
                'form_data',
                'verification_status',
                'test_score',
                'final_score',
                'rank',
                'selection_result',
                'announced_at',
                'readmission_status',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'role']);
        });
    }
};
