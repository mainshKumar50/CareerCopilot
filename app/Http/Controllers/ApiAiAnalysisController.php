<?php

namespace App\Http\Controllers;

use App\Http\Requests\AiAnalysisRequest;
use App\Http\Resources\AiAnalysisResource;
use App\Services\Ai\GeminiAnalysisException;
use App\Services\Ai\ResumeAnalysisService;
use App\Services\Ai\ResumeTextExtractionException;
use App\Services\ResumeUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ApiAiAnalysisController extends Controller
{
    public function resumeAnalysis(
        AiAnalysisRequest $request,
        ResumeAnalysisService $service,
        ResumeUploadService $resumeUploadService
    ): JsonResponse {
        $user = $request->user();
        $isUploadedFile = $request->hasFile('file');
        $resume = $isUploadedFile
            ? $resumeUploadService->store($user, $request->file('file'), $request->input('title'))
            : $user->resumes()->findOrFail($request->input('resume_id'));
        $jobTitle = $request->input('job_title');
        $jobDescription = $request->input('job_description');

        $existingAnalysis = $service->findCompletedAnalysis($user, $resume, $jobTitle, $jobDescription);
        if ($existingAnalysis) {
            return response()->json([
                'message' => 'A saved analysis for this resume and target was reused.',
                'data' => new AiAnalysisResource($existingAnalysis),
            ]);
        }

        try {
            $resumeText = $service->extractResumeText($resume);
        } catch (ResumeTextExtractionException $exception) {
            $errorField = $isUploadedFile ? 'file' : 'resume_id';
            throw ValidationException::withMessages([$errorField => $exception->getMessage()]);
        }

        try {
            $result = $service->analyze($resumeText, $jobDescription, $jobTitle);
        } catch (GeminiAnalysisException $exception) {
            $status = $exception->providerStatus === 429 ? 429 : 502;

            return response()->json(['message' => $exception->getMessage()], $status);
        }

        $analysis = $user->aiAnalyses()->create([
            'resume_id' => $resume->id,
            'job_title' => $jobTitle,
            'job_description' => $jobDescription,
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
        ]);

        return response()->json(['message' => 'Resume analyzed', 'data' => new AiAnalysisResource($analysis)], 201);
    }

    public function index(Request $request): JsonResponse
    {
        return AiAnalysisResource::collection($request->user()->aiAnalyses()->latest()->paginate(10))->response();
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $analysis = $request->user()->aiAnalyses()->findOrFail($id);

        return response()->json(['data' => new AiAnalysisResource($analysis)]);
    }
}
