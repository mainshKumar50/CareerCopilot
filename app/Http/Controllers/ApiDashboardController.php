<?php

namespace App\Http\Controllers;

use App\Http\Resources\AiAnalysisResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiDashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing('profile');
        $user->loadCount(['resumes', 'jobApplications', 'interviewSessions']);
        $user->loadAvg('interviewSessions', 'total_score');
        $latestAnalysis = $user->aiAnalyses()->latest()->first();

        return response()->json([
            'profile_completion' => $user->profile?->profile_score ?? 0,
            'total_resumes' => $user->resumes_count,
            'total_applications' => $user->job_applications_count,
            'interviews_completed' => $user->interview_sessions_count,
            'average_interview_score' => (int) round($user->interview_sessions_avg_total_score ?? 0),
            'latest_resume_analysis' => $latestAnalysis
                ? (new AiAnalysisResource($latestAnalysis))->toArray($request)
                : null,
        ]);
    }
}
