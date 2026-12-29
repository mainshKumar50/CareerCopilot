<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiReportController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadCount(['jobApplications', 'interviewSessions', 'resumes']);
        $user->loadAvg('interviewSessions', 'total_score');

        return response()->json([
            'applications' => $user->job_applications_count,
            'interviews' => $user->interview_sessions_count,
            'resumes' => $user->resumes_count,
            'average_score' => (int) round($user->interview_sessions_avg_total_score ?? 0),
            'status_breakdown' => $user->jobApplications()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }
}
