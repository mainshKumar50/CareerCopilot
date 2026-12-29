<?php

namespace Tests\Feature;

use App\Models\AiAnalysis;
use App\Models\Resume;
use App\Models\User;
use App\Services\Ai\GeminiAnalysisException;
use App\Services\Ai\ResumeAnalysisService;
use App\Services\Ai\ResumeTextExtractionException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class ResumeIntelligenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_resume_analysis_extracts_and_saves_recommendations_and_roadmap(): void
    {
        Storage::fake('local');
        config(['services.gemini.key' => null]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/resumes', [
                'title' => 'Uploaded engineer resume',
                'file' => UploadedFile::fake()->createWithContent('resume.txt', $this->sampleResume()),
            ])
            ->assertRedirect(route('resumes.index'));

        $resume = $user->resumes()->firstOrFail();

        $this->actingAs($user)
            ->post('/ai-analysis', ['resume_id' => $resume->id])
            ->assertRedirect(route('ai-analysis.index'));

        $analysis = AiAnalysis::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('local', $analysis->analysis_source);
        $this->assertSame(['Bachelor of Science in Computer Science'], $analysis->structured_profile['education']);
        $this->assertContains('laravel', $analysis->structured_profile['skills']);
        $this->assertContains('Built an internal reporting API.', $analysis->structured_profile['projects']);
        $this->assertNotEmpty($analysis->role_recommendations);
        $this->assertNotEmpty($analysis->career_roadmap);

        $this->actingAs($user)
            ->get('/ai-analysis')
            ->assertOk()
            ->assertSee('AI Resume Analysis')
            ->assertSee('Upload New Resume')
            ->assertSee('Analyze Resume')
            ->assertSee('Previous Analyses')
            ->assertSee('View Analysis')
            ->assertSee('Resume Score')
            ->assertSee('Professional Summary')
            ->assertSee('Recommended Job Roles')
            ->assertSee('Technical Skills')
            ->assertSee('Missing Skills')
            ->assertSee('Career Roadmap')
            ->assertSee('Uploaded engineer resume')
            ->assertSee('Local resume-based analysis');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Recommended Job Profiles')
            ->assertSee($analysis->role_recommendations[0]['role_title'])
            ->assertSee('Track this role');

        $this->actingAs($user)
            ->get(route('jobs.index', ['job_title' => $analysis->role_recommendations[0]['role_title']]))
            ->assertOk()
            ->assertSee('value="'.$analysis->role_recommendations[0]['role_title'].'"', false);
    }

    public function test_ai_analysis_page_renders_the_requested_heading_and_form_fields(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/ai-analysis')
            ->assertOk()
            ->assertSee('AI Resume Analysis')
            ->assertSee('Understand your strengths, identify skill gaps, and discover suitable career opportunities.')
            ->assertDontSee('Start a resume analysis')
            ->assertSee('Select Saved Resume')
            ->assertSee('Upload New Resume')
            ->assertSee('Choose from My Resumes')
            ->assertSee('Supported: PDF, DOCX, TXT')
            ->assertSee('Max size: 5MB')
            ->assertSee('Resume Name')
            ->assertSee('Target Job Title')
            ->assertSee('Target Job Description')
            ->assertSee('Previous Analyses')
            ->assertSee('Analysis Date')
            ->assertSee('Score')
            ->assertSee('Match')
            ->assertSee('Action');
    }

    public function test_ai_analysis_page_uploads_and_analyzes_a_resume_in_one_submission(): void
    {
        Storage::fake('local');
        config(['services.gemini.key' => null]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/ai-analysis', [
                'file' => UploadedFile::fake()->createWithContent('backend-resume.txt', $this->sampleResume()),
                'title' => 'Backend Developer Resume',
                'job_title' => 'Backend Developer',
                'job_description' => 'We need PHP and Laravel experience to build APIs.',
            ])
            ->assertRedirect(route('ai-analysis.index'));

        $resume = $user->resumes()->firstOrFail();
        $analysis = AiAnalysis::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertSame('Backend Developer Resume', $resume->title);
        $this->assertSame($resume->id, $analysis->resume_id);
        $this->assertSame('Backend Developer', $analysis->job_title);
        $this->assertTrue(Storage::disk('local')->exists($resume->file_path));
    }

    public function test_ai_analysis_rejects_submitting_a_saved_resume_and_upload_together(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $resume = $this->createTextResume($user);

        $this->actingAs($user)
            ->from(route('ai-analysis.index'))
            ->post('/ai-analysis', [
                'resume_id' => $resume->id,
                'file' => UploadedFile::fake()->createWithContent('another-resume.txt', $this->sampleResume()),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('ai_analyses', 0);
    }

    public function test_saved_resume_is_sent_to_gemini_and_analysis_is_saved_for_history(): void
    {
        Storage::fake('local');
        config([
            'services.gemini.key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-test-model',
        ]);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response($this->geminiResponse()),
        ]);
        $user = User::factory()->create();
        $resume = $this->createTextResume($user);

        $this->actingAs($user)
            ->post('/ai-analysis', [
                'resume_id' => $resume->id,
                'job_title' => 'Backend Developer',
                'job_description' => 'We need PHP and Laravel experience to build APIs.',
            ])
            ->assertRedirect(route('ai-analysis.index'))
            ->assertSessionHas('success');

        Http::assertSent(fn ($request): bool => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-model:generateContent'
            && $request->hasHeader('x-goog-api-key', 'test-gemini-key')
            && ! Str::contains($request->url(), 'test-gemini-key')
            && Str::contains($request['contents'][0]['parts'][0]['text'], 'Built an internal reporting API.')
            && Str::contains($request['contents'][0]['parts'][0]['text'], 'Backend Developer'));

        $analysis = AiAnalysis::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('gemini', $analysis->analysis_source);
        $this->assertSame(5, count($analysis->role_recommendations));
        $this->assertSame(['Days 1-30', 'Days 31-60', 'Days 61-90'], array_column($analysis->career_roadmap, 'timeframe'));
        $this->assertSame('A backend-focused profile grounded in the supplied resume.', $analysis->summary);

        $this->get(route('ai-analysis.index'))
            ->assertOk()
            ->assertSee('Backend Developer')
        ->assertSee('Resume Score')
            ->assertSee('Days 1-30')
            ->assertSee('Soft skills')
            ->assertSee('A backend-focused profile grounded in the supplied resume.');
    }

    public function test_gemini_quota_failure_is_shown_without_saving_an_analysis_or_losing_resume(): void
    {
        Storage::fake('local');
        config(['services.gemini.key' => 'test-gemini-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'quota exceeded'],
            ], 429),
        ]);
        $user = User::factory()->create();
        $resume = $this->createTextResume($user);

        $this->actingAs($user)
            ->from(route('ai-analysis.index'))
            ->post('/ai-analysis', ['resume_id' => $resume->id])
            ->assertRedirect(route('ai-analysis.index'))
            ->assertSessionHas('error', "Gemini's free-tier quota or rate limit has been reached. Please try again later or review the Google AI Studio quota.");

        $this->assertDatabaseCount('ai_analyses', 0);
        $this->assertDatabaseHas('resumes', ['id' => $resume->id, 'user_id' => $user->id]);
        $this->get(route('ai-analysis.index'))
            ->assertOk()
            ->assertSee('free-tier quota or rate limit');
    }

    public function test_student_cannot_analyze_another_users_resume(): void
    {
        Storage::fake('local');
        $student = User::factory()->create();
        $otherStudent = User::factory()->create();
        $resume = $this->createTextResume($otherStudent);

        $this->actingAs($student)
            ->post('/ai-analysis', ['resume_id' => $resume->id])
            ->assertNotFound();

        $this->assertDatabaseCount('ai_analyses', 0);
    }

    public function test_api_analysis_persists_structured_resume_intelligence(): void
    {
        Storage::fake('local');
        config(['services.gemini.key' => null]);
        $user = User::factory()->create();
        $resume = $this->createTextResume($user);
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/ai/resume-analysis', [
                'resume_id' => $resume->id,
                'job_title' => 'Backend Developer',
                'job_description' => 'We need PHP, Laravel, SQL, Docker, and AWS experience.',
            ])
            ->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'matched_skills',
                    'missing_skills',
                    'structured_profile',
                    'role_recommendations',
                    'skill_gaps',
                    'career_roadmap',
                    'learning_recommendations',
                    'analysis_source',
                ],
            ]);

        $this->assertDatabaseHas('ai_analyses', [
            'user_id' => $user->id,
            'job_title' => 'Backend Developer',
            'analysis_source' => 'local',
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'latest_resume_analysis' => ['role_recommendations', 'career_roadmap'],
            ]);
    }

    public function test_api_rejects_a_resume_file_that_cannot_be_extracted(): void
    {
        Storage::fake('local');
        config(['services.gemini.key' => null]);
        $user = User::factory()->create();
        $resume = Resume::create([
            'user_id' => $user->id,
            'title' => 'Missing resume',
            'file_path' => 'resumes/'.$user->id.'/missing.txt',
            'original_name' => 'missing.txt',
            'mime_type' => 'text/plain',
            'size' => 100,
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/ai/resume-analysis', ['resume_id' => $resume->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('resume_id');

        $this->assertDatabaseCount('ai_analyses', 0);
    }

    public function test_pdf_extraction_reads_complete_text_from_a_real_pdf(): void
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'careerpilot-resume-');
        $path = $temporaryPath.'.pdf';
        rename($temporaryPath, $path);
        file_put_contents($path, $this->makePdf('Senior Product Manager'));

        try {
            $text = app(ResumeAnalysisService::class)->extractTextFromFile($path, 'application/pdf');
            $this->assertStringContainsString('Senior Product Manager', $text);
        } finally {
            unlink($path);
        }
    }

    public function test_resume_extraction_reports_empty_corrupt_unsupported_and_scanned_files(): void
    {
        $basePath = tempnam(sys_get_temp_dir(), 'careerpilot-invalid-resume-');
        unlink($basePath);
        $emptyPath = $basePath.'.txt';
        $unsupportedPath = $basePath.'.rtf';
        $corruptPdfPath = $basePath.'-corrupt.pdf';
        $scannedPdfPath = $basePath.'-scanned.pdf';
        file_put_contents($emptyPath, '');
        file_put_contents($unsupportedPath, 'unsupported document');
        file_put_contents($corruptPdfPath, '%PDF-1.4 invalid content');
        file_put_contents($scannedPdfPath, $this->makePdf(' '));

        try {
            $service = app(ResumeAnalysisService::class);
            $this->assertResumeTextError($service, $emptyPath, 'text/plain', 'No readable text');
            $this->assertResumeTextError($service, $unsupportedPath, 'application/rtf', 'Unsupported resume format');
            $this->assertResumeTextError($service, $corruptPdfPath, 'application/pdf', 'Could not extract text');
            $this->assertResumeTextError($service, $scannedPdfPath, 'application/pdf', 'Scanned PDFs require OCR');
        } finally {
            foreach ([$emptyPath, $unsupportedPath, $corruptPdfPath, $scannedPdfPath] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }

    public function test_docx_extraction_reads_paragraphs_and_tables(): void
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'careerpilot-resume-');
        $path = $temporaryPath.'.docx';
        rename($temporaryPath, $path);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);
        $zip->addFromString(
            'word/document.xml',
            '<?xml version="1.0" encoding="UTF-8"?>'.
            '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.
            '<w:p><w:r><w:t>Experience</w:t></w:r></w:p>'.
            '<w:p><w:r><w:t>Built reporting tools</w:t></w:r></w:p>'.
            '<w:tbl><w:tr><w:tc><w:p><w:r><w:t>Project delivery</w:t></w:r></w:p></w:tc></w:tr></w:tbl>'.
            '</w:body></w:document>'
        );
        $zip->close();

        try {
            $text = app(ResumeAnalysisService::class)->extractTextFromFile(
                $path,
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            );
            $this->assertStringContainsString('Built reporting tools', $text);
            $this->assertStringContainsString('Project delivery', $text);
        } finally {
            unlink($path);
        }
    }

    public function test_gemini_response_is_used_when_configured_and_valid(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response($this->geminiResponse()),
        ]);

        $result = app(ResumeAnalysisService::class)->analyze('Laravel backend developer', 'Laravel and Docker role', 'Backend Engineer');

        $this->assertSame('gemini', $result['analysis_source']);
        $this->assertSame(75, $result['match_percentage']);
        $this->assertSame('Docker', $result['missing_skills'][0]);
        $this->assertSame('Backend Engineer', $result['role_recommendations'][0]['role_title']);
        $this->assertSame('Clear scoring rationale based on the resume evidence.', $result['profile']['score_explanation']);
        $this->assertCount(5, $result['role_recommendations']);
        $this->assertSame(['Days 1-30', 'Days 31-60', 'Days 61-90'], array_column($result['career_roadmap'], 'timeframe'));
    }

    public function test_gemini_invalid_json_is_rejected_instead_of_saved_as_local_analysis(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => '{"overall_score":85}']]],
                ]],
            ]),
        ]);

        $this->expectException(GeminiAnalysisException::class);
        app(ResumeAnalysisService::class)->analyze('PHP Laravel SQL backend engineer');
    }

    public function test_my_resumes_page_displays_uploaded_files_and_existing_actions(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('resumes.store'), [
                'title' => 'Product Analyst Resume',
                'file' => UploadedFile::fake()->createWithContent('resume.txt', $this->sampleResume()),
            ])
            ->assertRedirect(route('resumes.index'));

        $resume = $user->resumes()->firstOrFail();

        $this->get(route('resumes.index'))
            ->assertOk()
            ->assertSee('My Resumes')
            ->assertSee('Upload Your Resume')
            ->assertSee('Your Resumes')
            ->assertSee('Product Analyst Resume')
            ->assertSee('resume.txt')
            ->assertSee('TXT')
            ->assertSee('Primary')
            ->assertSee(route('resumes.download', $resume->id), false)
            ->assertSee(route('resumes.destroy', $resume->id), false);
    }

    private function createTextResume(User $user): Resume
    {
        $path = 'resumes/'.$user->id.'/resume.txt';
        Storage::disk('local')->put($path, $this->sampleResume());

        return Resume::create([
            'user_id' => $user->id,
            'title' => 'Software Engineer Resume',
            'file_path' => $path,
            'original_name' => 'resume.txt',
            'mime_type' => 'text/plain',
            'size' => 300,
            'is_primary' => true,
        ]);
    }

    private function sampleResume(): string
    {
        return implode("\n", [
            'Education',
            'Bachelor of Science in Computer Science',
            'Skills',
            'PHP, Laravel, SQL, Git, Docker, AWS, Python, Tableau',
            'Experience',
            'Software Engineer at Example Co.',
            'Delivered backend services used by 10,000 customers.',
            'Projects',
            'Built an internal reporting API.',
        ]);
    }

    private function geminiResponse(): array
    {
        $analysis = [
            'overall_score' => 88,
            'score_explanation' => 'Clear scoring rationale based on the resume evidence.',
            'match_percentage' => 75,
            'match_explanation' => 'The resume matches three of four requirements.',
            'summary' => 'A backend-focused profile grounded in the supplied resume.',
            'strengths' => ['Relevant backend experience'],
            'weaknesses' => ['Add more impact metrics'],
            'ats_suggestions' => ['Use standard headings'],
            'profile' => [
                'education' => ['BSc Computer Science'],
                'skills' => ['PHP', 'Laravel'],
                'soft_skills' => ['Communication'],
                'experience' => ['Backend engineer'],
                'certifications' => [],
                'projects' => ['Reporting API'],
            ],
            'matched_skills' => ['Laravel'],
            'missing_skills' => ['Docker'],
            'role_recommendations' => [],
            'skill_gaps' => [[
                'skill' => 'Docker',
                'priority' => 'high',
                'reason' => 'Role requirement',
                'learning_recommendation' => 'Build a containerized app.',
            ]],
            'career_roadmap' => [
                ['timeframe' => 'Days 1-30', 'focus' => 'Containers', 'actions' => ['Learn Docker fundamentals.']],
                ['timeframe' => 'Days 31-60', 'focus' => 'Build', 'actions' => ['Containerize a Laravel app.']],
                ['timeframe' => 'Days 61-90', 'focus' => 'Showcase', 'actions' => ['Document the project.']],
            ],
            'learning_recommendations' => [[
                'skill' => 'Docker',
                'recommendation' => 'Build a containerized app.',
            ]],
        ];

        foreach (['Backend Engineer', 'Software Engineer', 'API Developer', 'PHP Developer', 'Application Developer'] as $role) {
            $analysis['role_recommendations'][] = [
                'role_title' => $role,
                'match_percentage' => 75,
                'explanation' => 'Laravel experience aligns with this role.',
                'matched_skills' => ['Laravel'],
                'missing_skills' => ['Docker'],
            ];
        }

        return [
            'candidates' => [[
                'content' => ['parts' => [['text' => json_encode($analysis)]]],
            ]],
        ];
    }

    private function makePdf(string $text): string
    {
        $stream = "BT /F1 12 Tf 72 720 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";
    }

    private function assertResumeTextError(
        ResumeAnalysisService $service,
        string $path,
        string $mimeType,
        string $message
    ): void {
        try {
            $extractedText = $service->extractTextFromFile($path, $mimeType);
            $this->fail('Expected resume text extraction to fail, got: '.json_encode($extractedText));
        } catch (ResumeTextExtractionException $exception) {
            $this->assertStringContainsString($message, $exception->getMessage());
        }
    }
}
