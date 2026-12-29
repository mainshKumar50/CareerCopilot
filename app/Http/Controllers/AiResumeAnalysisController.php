<?php

namespace App\Http\Controllers;

use App\Http\Requests\AiAnalysisRequest;
use App\Services\Ai\GeminiAnalysisException;
use App\Services\Ai\ResumeAnalysisService;
use App\Services\Ai\ResumeTextExtractionException;
use App\Services\ResumeUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AiResumeAnalysisController extends Controller
{
    public function index(): View
    {
        $analyses = Auth::user()->aiAnalyses()->latest()->get();
        $resumes = Auth::user()->resumes()->latest()->get();

        return view('ai.index', compact('analyses', 'resumes'));
    }

    public function store(
        AiAnalysisRequest $request,
        ResumeAnalysisService $analysisService,
        ResumeUploadService $resumeUploadService
    ): RedirectResponse {
        $user = Auth::user();
        $isUploadedFile = $request->hasFile('file');
        $resume = $isUploadedFile
            ? $resumeUploadService->store($user, $request->file('file'), $request->input('title'))
            : $user->resumes()->findOrFail($request->input('resume_id'));

        try {
            $text = $analysisService->extractResumeText($resume);
        } catch (ResumeTextExtractionException $exception) {
            $errorField = $isUploadedFile ? 'file' : 'resume_id';
            throw ValidationException::withMessages([$errorField => $exception->getMessage()]);
        }

        try {
            $result = $analysisService->analyze(
                $text,
                $request->input('job_description'),
                $request->input('job_title')
            );
        } catch (GeminiAnalysisException $exception) {
            return redirect()
                ->route('ai-analysis.index')
                ->withInput($request->except('file'))
                ->with('error', $exception->getMessage());
        }

        $user->aiAnalyses()->create([
            'resume_id' => $resume->id,
            'job_title' => $request->input('job_title'),
            'job_description' => $request->input('job_description'),
            'overall_score' => $result['overall_score'],
            'match_percentage' => $result['match_percentage'],
            'strengths' => $result['strengths'],
            'weaknesses' => $result['weaknesses'],
            'missing_skills' => $result['missing_skills'],
            'recommended_skills' => $result['recommended_skills'],
            'ats_suggestions' => $result['ats_suggestions'],
            'summary' => $result['summary'],
            'structured_profile' => $result['profile'],
            'role_recommendations' => $result['role_recommendations'],
            'matched_skills' => $result['matched_skills'],
            'skill_gaps' => $result['skill_gaps'],
            'career_roadmap' => $result['career_roadmap'],
            'learning_recommendations' => $result['learning_recommendations'],
            'analysis_source' => $result['analysis_source'],
            'status' => 'completed',
        ]);

        return redirect()->route('ai-analysis.index')->with('success', 'Resume analysis completed successfully.');
    }
}
