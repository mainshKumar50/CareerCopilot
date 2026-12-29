<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->index('created_at', 'users_created_at_idx');
        });

        Schema::table('resumes', function (Blueprint $table): void {
            $table->index(['user_id', 'created_at'], 'resumes_user_created_at_idx');
        });

        Schema::table('ai_analyses', function (Blueprint $table): void {
            $table->index(['user_id', 'created_at'], 'ai_analyses_user_created_at_idx');
            $table->index(['user_id', 'resume_id', 'status'], 'ai_analyses_user_resume_status_idx');
            $table->index(['status', 'user_id'], 'ai_analyses_status_user_idx');
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->index(['user_id', 'applied_at'], 'job_apps_user_applied_at_idx');
            $table->index(['user_id', 'status'], 'job_apps_user_status_idx');
        });

        Schema::table('interview_sessions', function (Blueprint $table): void {
            $table->index(['user_id', 'created_at'], 'interview_sessions_user_created_at_idx');
        });

        Schema::table('interview_questions', function (Blueprint $table): void {
            $table->index('interview_session_id', 'interview_questions_session_idx');
        });

        Schema::table('interview_answers', function (Blueprint $table): void {
            $table->index('interview_question_id', 'interview_answers_question_idx');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->index(['user_id', 'is_read'], 'notifications_user_read_idx');
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->index('created_at', 'activity_logs_created_at_idx');
        });

        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->index('created_at', 'contact_messages_created_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->dropIndex('contact_messages_created_at_idx');
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->dropIndex('activity_logs_created_at_idx');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('notifications_user_read_idx');
        });

        Schema::table('interview_answers', function (Blueprint $table): void {
            $table->dropIndex('interview_answers_question_idx');
        });

        Schema::table('interview_questions', function (Blueprint $table): void {
            $table->dropIndex('interview_questions_session_idx');
        });

        Schema::table('interview_sessions', function (Blueprint $table): void {
            $table->dropIndex('interview_sessions_user_created_at_idx');
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->dropIndex('job_apps_user_status_idx');
            $table->dropIndex('job_apps_user_applied_at_idx');
        });

        Schema::table('ai_analyses', function (Blueprint $table): void {
            $table->dropIndex('ai_analyses_status_user_idx');
            $table->dropIndex('ai_analyses_user_resume_status_idx');
            $table->dropIndex('ai_analyses_user_created_at_idx');
        });

        Schema::table('resumes', function (Blueprint $table): void {
            $table->dropIndex('resumes_user_created_at_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_created_at_idx');
        });
    }
};
