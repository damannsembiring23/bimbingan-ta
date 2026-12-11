<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('identity_number', 30)->nullable()->unique()->after('email');
            $table->foreignId('study_program_id')->nullable()->after('identity_number')->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('supervision_quota')->nullable()->after('study_program_id');
            $table->string('expertise', 150)->nullable()->after('supervision_quota');
        });

        Schema::create('theses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('study_program_id')->constrained();
            $table->string('kind', 20)->default('skripsi');
            $table->string('title', 300);
            $table->string('field', 100);
            $table->text('background');
            $table->text('method')->nullable();
            $table->string('proposal_path')->nullable();
            $table->string('proposal_name')->nullable();
            $table->string('status', 20)->default('submitted');
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('final_path')->nullable();
            $table->string('final_name')->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->string('final_letter', 2)->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['study_program_id', 'status']);
        });

        Schema::create('thesis_supervisors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('users');
            $table->unsignedTinyInteger('position');
            $table->timestamps();
            $table->unique(['thesis_id', 'lecturer_id']);
            $table->unique(['thesis_id', 'position']);
        });

        Schema::create('supervision_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('users');
            $table->date('met_on');
            $table->string('mode', 10)->default('luring');
            $table->string('topic', 200);
            $table->text('student_notes');
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('status', 12)->default('pending');
            $table->text('lecturer_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['lecturer_id', 'status']);
        });

        Schema::create('thesis_exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 12);
            $table->string('status', 12)->default('requested');
            $table->text('request_note')->nullable();
            $table->string('draft_path')->nullable();
            $table->string('draft_name')->nullable();
            $table->dateTime('scheduled_at')->nullable();
            $table->string('room', 60)->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->string('result', 12)->nullable();
            $table->text('result_note')->nullable();
            $table->string('minutes_number', 40)->nullable()->unique();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('exam_examiners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thesis_exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('users');
            $table->string('role', 12);
            $table->decimal('score', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('scored_at')->nullable();
            $table->timestamps();
            $table->unique(['thesis_exam_id', 'lecturer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_examiners');
        Schema::dropIfExists('thesis_exams');
        Schema::dropIfExists('supervision_logs');
        Schema::dropIfExists('thesis_supervisors');
        Schema::dropIfExists('theses');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('study_program_id');
            $table->dropColumn(['identity_number', 'supervision_quota', 'expertise']);
        });
    }
};
