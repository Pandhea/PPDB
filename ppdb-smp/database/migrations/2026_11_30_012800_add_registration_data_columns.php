<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->string('nik', 16);
            $table->string('nisn', 10);
        });

        Schema::table('student_parents', function (Blueprint $table) {
            $table->foreignId('registration_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('mother_name');
            $table->string('mother_nik', 16);
            $table->string('mother_job');
            $table->string('mother_phone', 20);
            $table->string('father_name');
            $table->string('father_nik', 16);
            $table->string('father_job');
            $table->string('father_phone', 20);
        });

        Schema::table('report_card_scores', function (Blueprint $table) {
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->decimal('average_score', 5, 2);
            $table->unique(['registration_id', 'semester']);
        });

        Schema::table('registration_documents', function (Blueprint $table) {
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->string('document_type');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size');
            $table->unique(['registration_id', 'document_type']);
        });
    }

    public function down(): void
    {
        Schema::table('registration_documents', function (Blueprint $table) {
            $table->dropUnique(['registration_id', 'document_type']);
            $table->dropConstrainedForeignId('registration_id');
            $table->dropColumn(['document_type', 'file_path', 'original_name', 'mime_type', 'file_size']);
        });

        Schema::table('report_card_scores', function (Blueprint $table) {
            $table->dropUnique(['registration_id', 'semester']);
            $table->dropConstrainedForeignId('registration_id');
            $table->dropColumn(['semester', 'average_score']);
        });

        Schema::table('student_parents', function (Blueprint $table) {
            $table->dropUnique(['registration_id']);
            $table->dropConstrainedForeignId('registration_id');
            $table->dropColumn([
                'mother_name',
                'mother_nik',
                'mother_job',
                'mother_phone',
                'father_name',
                'father_nik',
                'father_job',
                'father_phone',
            ]);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['registration_id']);
            $table->dropConstrainedForeignId('registration_id');
            $table->dropColumn(['full_name', 'nik', 'nisn']);
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('status');
        });
    }
};
