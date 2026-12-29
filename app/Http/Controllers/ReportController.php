<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function overview(): View
    {
        $user = Auth::user();

        $user->loadCount(['jobApplications', 'interviewSessions', 'resumes', 'aiAnalyses']);
        $user->loadAvg('interviewSessions', 'total_score');
        $totals = [
            'applications' => $user->job_applications_count,
            'interviews' => $user->interview_sessions_count,
            'resumes' => $user->resumes_count,
            'analyses' => $user->ai_analyses_count,
        ];

        $statusBreakdown = $user->jobApplications()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $averageScore = (int) round($user->interview_sessions_avg_total_score ?? 0);

        return view('reports.overview', compact('totals', 'statusBreakdown', 'averageScore'));
    }
}
