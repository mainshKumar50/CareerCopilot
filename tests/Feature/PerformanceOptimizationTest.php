<?php

namespace Tests\Feature;

use App\Models\AiAnalysis;
use App\Models\InterviewSession;
use App\Models\JobApplication;
use App\Models\Resume;
use App\Models\ResumeBuilderDocument;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_and_api_lists_are_paginated(): void
    {
        $user = User::factory()->create();
        JobApplication::factory()->count(21)->create(['user_id' => $user->id]);
        Resume::factory()->count(21)->create(['user_id' => $user->id]);
        AiAnalysis::factory()->count(11)->create(['user_id' => $user->id, 'resume_id' => null]);
        InterviewSession::factory()->count(10)->create(['user_id' => $user->id]);
        $latestSession = InterviewSession::factory()->create([
            'user_id' => $user->id,
            'created_at' => now()->addMinute(),
        ]);
        $latestSession->questions()->create([
            'question' => 'Describe a recent project.',
            'difficulty' => 'Medium',
            'category' => 'Technical',
        ]);
        foreach (range(1, 13) as $number) {
            ResumeBuilderDocument::create([
                'user_id' => $user->id,
                'title' => 'Resume '.$number,
                'personal_information' => [],
                'work_experience' => [],
                'education' => [],
                'skills' => [],
                'projects' => [],
                'certifications' => [],
                'languages' => [],
                'additional_sections' => [],
            ]);
        }
        $token = $user->createToken('test')->plainTextToken;

        $this->actingAs($user)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('Next');

        $this->actingAs($user)
            ->get(route('resumes.index'))
            ->assertOk()
            ->assertSee('Next');

        $this->actingAs($user)
            ->get(route('ai-analysis.index'))
            ->assertOk()
            ->assertSee('Next');

        $this->actingAs($user)
            ->get(route('interviews.index'))
            ->assertOk()
            ->assertSee('Next')
            ->assertSee('1 questions');

        $this->actingAs($user)
            ->get(route('resume-builder.index'))
            ->assertOk()
            ->assertSee('Next');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/jobs')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.total', 21)
            ->assertJsonPath('meta.per_page', 20);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/ai/analyses')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 11)
            ->assertJsonPath('meta.per_page', 10);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/interviews')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 11)
            ->assertJsonPath('meta.per_page', 10);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/resumes')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.total', 21)
            ->assertJsonPath('meta.per_page', 20);
    }

    public function test_dashboard_uses_aggregate_queries_for_job_application_metrics(): void
    {
        $user = User::factory()->create();
        JobApplication::factory()->count(25)->create(['user_id' => $user->id]);
        $applicationQueries = [];

        DB::listen(function (QueryExecuted $query) use (&$applicationQueries): void {
            if (str_contains(strtolower($query->sql), 'job_applications')) {
                $applicationQueries[] = strtolower($query->sql);
            }
        });

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        $this->assertCount(2, $applicationQueries);
        foreach ($applicationQueries as $query) {
            $this->assertStringNotContainsString('select *', $query);
        }
    }

    public function test_interview_score_aggregation_counts_unanswered_questions_as_zero(): void
    {
        $user = User::factory()->create();
        $session = InterviewSession::factory()->create(['user_id' => $user->id]);
        $questions = $session->questions()->createMany([
            ['question' => 'Describe your approach.', 'difficulty' => 'Medium', 'category' => 'Technical'],
            ['question' => 'What did you learn?', 'difficulty' => 'Medium', 'category' => 'Technical'],
        ]);

        $this->actingAs($user)
            ->post(route('interviews.answer', $session->id), [
                'role' => $session->role,
                'difficulty' => $session->difficulty,
                'category' => $session->category,
                'question_id' => $questions->first()->id,
                'answer' => 'A clear answer.',
            ])
            ->assertRedirect(route('interviews.show', $session->id));

        $this->assertDatabaseHas('interview_sessions', [
            'id' => $session->id,
            'total_score' => 25,
        ]);
    }

    public function test_web_analysis_reuses_a_completed_result_for_the_same_resume_and_target(): void
    {
        Storage::fake('local');
        config([
            'services.gemini.key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-test-model',
        ]);
        Http::fake();

        $user = User::factory()->create();
        $resume = $this->createTextResume($user);
        $user->aiAnalyses()->create([
            'resume_id' => $resume->id,
            'job_title' => 'Backend Developer',
            'job_description' => 'PHP and Laravel experience.',
            'overall_score' => 82,
            'summary' => 'Previously saved analysis.',
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->post(route('ai-analysis.store'), [
                'resume_id' => $resume->id,
                'job_title' => 'Backend Developer',
                'job_description' => 'PHP and Laravel experience.',
            ])
            ->assertRedirect(route('ai-analysis.index'))
            ->assertSessionHas('success', 'A saved analysis for this resume and target was reused.');

        $this->assertDatabaseCount('ai_analyses', 1);
        Http::assertNothingSent();
    }

    public function test_api_analysis_reuses_a_completed_result_without_calling_gemini(): void
    {
        Storage::fake('local');
        config([
            'services.gemini.key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-test-model',
        ]);
        Http::fake();

        $user = User::factory()->create();
        $resume = $this->createTextResume($user);
        $user->aiAnalyses()->create([
            'resume_id' => $resume->id,
            'job_title' => 'Backend Developer',
            'job_description' => 'PHP and Laravel experience.',
            'overall_score' => 82,
            'summary' => 'Previously saved analysis.',
            'status' => 'completed',
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/ai/resume-analysis', [
                'resume_id' => $resume->id,
                'job_title' => 'Backend Developer',
                'job_description' => 'PHP and Laravel experience.',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'A saved analysis for this resume and target was reused.')
            ->assertJsonPath('data.summary', 'Previously saved analysis.');

        $this->assertDatabaseCount('ai_analyses', 1);
        Http::assertNothingSent();
    }

    private function createTextResume(User $user): Resume
    {
        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => 'Backend Developer Resume',
            'file_path' => 'resumes/'.$user->id.'/resume.txt',
            'original_name' => 'resume.txt',
            'mime_type' => 'text/plain',
            'size' => 100,
            'is_primary' => true,
        ]);

        Storage::disk('local')->put($resume->file_path, 'PHP and Laravel engineer with API and SQL experience.');

        return $resume;
    }
}
