<?php

namespace App\Http\Controllers;

use App\Models\ResumeBuilderDocument;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $profile = $user?->profile;
        $profile?->loadMissing('skills');
        $resumeBuilderDocuments = ResumeBuilderDocument::query()
            ->where('user_id', $user?->id)
            ->latest('updated_at')
            ->limit(2)
            ->get(['id', 'title', 'updated_at']);
        $uploadedResumes = $user?->resumes()
            ->latest()
            ->limit(2)
            ->get(['id', 'title', 'original_name']) ?? collect();
        $hasAnyResume = $resumeBuilderDocuments->isNotEmpty() || $uploadedResumes->isNotEmpty();

        $activeStatuses = ['applied', 'saved', 'shortlisted', 'interviewing', 'in progress', 'pending'];
        $interviewStatuses = ['interviewing', 'in progress', 'shortlisted'];
        $offerStatuses = ['accepted', 'offered'];
        $applicationStats = $user?->jobApplications()
            ->selectRaw(
                "COUNT(*) AS total,
                SUM(CASE WHEN LOWER(COALESCE(status, '')) IN (".implode(', ', array_fill(0, count($activeStatuses), '?')).") THEN 1 ELSE 0 END) AS active,
                SUM(CASE WHEN LOWER(COALESCE(status, '')) IN (".implode(', ', array_fill(0, count($interviewStatuses), '?')).") THEN 1 ELSE 0 END) AS interviews,
                SUM(CASE WHEN LOWER(COALESCE(status, '')) IN (".implode(', ', array_fill(0, count($offerStatuses), '?')).') THEN 1 ELSE 0 END) AS offers',
                [...$activeStatuses, ...$interviewStatuses, ...$offerStatuses]
            )
            ->first();

        $allApplications = (int) ($applicationStats?->total ?? 0);
        $activeApplications = (int) ($applicationStats?->active ?? 0);
        $waitingInterview = (int) ($applicationStats?->interviews ?? 0);
        $offerReceived = (int) ($applicationStats?->offers ?? 0);
        $profileScore = min(100, max(0, (int) ($profile?->profile_score ?? 0)));

        $firstName = trim(explode(' ', $user?->name ?: 'User')[0] ?? 'User');
        $summaryCards = [
            [
                'label' => 'Total Applications',
                'value' => $allApplications,
                'description' => "Job applications you've sent so far.",
                'tone' => 'purple',
                'icon' => 'applications',
            ],
            [
                'label' => 'Active Applications',
                'value' => $activeApplications,
                'description' => 'Applications currently in progress.',
                'tone' => 'orange',
                'icon' => 'active',
            ],
            [
                'label' => 'Waiting for Interview',
                'value' => $waitingInterview,
                'description' => 'Applications pending an interview.',
                'tone' => 'green',
                'icon' => 'interview',
            ],
            [
                'label' => 'Offers Received',
                'value' => $offerReceived,
                'description' => "Job offers you've received.",
                'tone' => 'pink',
                'icon' => 'offers',
            ],
            [
                'label' => 'Profile Score',
                'value' => $profileScore.'%',
                'description' => 'Overall strength of your career profile.',
                'tone' => 'violet',
                'icon' => 'score',
            ],
        ];

        $profileChecklist = [
            ['label' => 'Basic Information', 'complete' => filled($user?->name) && filled($user?->email)],
            ['label' => 'Skills', 'complete' => $profile?->skills->isNotEmpty() ?? false],
            ['label' => 'Resume', 'complete' => $user?->resumes()->exists() ?? false],
            [
                'label' => 'Professional Details',
                'complete' => filled($profile?->professional_headline)
                    || filled($profile?->bio)
                    || (int) ($profile?->experience_years ?? 0) > 0,
            ],
            ['label' => 'Education', 'complete' => filled($profile?->education)],
        ];

        $weekPeriods = collect(range(0, 3))
            ->map(function (int $weekIndex): array {
                $start = now()->startOfWeek()->subWeeks(3 - $weekIndex);

                return [
                    'start' => $start,
                    'end' => $start->copy()->endOfWeek(),
                    'label' => 'Week '.($weekIndex + 1),
                ];
            });

        $weeklySelects = [];
        $weeklyBindings = [];
        foreach ($weekPeriods as $weekIndex => $period) {
            $dateRange = 'applied_at BETWEEN ? AND ?';
            $rangeBindings = [$period['start']->toDateString(), $period['end']->toDateString()];
            $weekPrefix = 'week_'.$weekIndex;
            $weeklySelects[] = "SUM(CASE WHEN {$dateRange} THEN 1 ELSE 0 END) AS {$weekPrefix}_total";
            array_push($weeklyBindings, ...$rangeBindings);

            foreach ([
                'applied' => ['NOT IN', [...$interviewStatuses, ...$offerStatuses]],
                'interviews' => ['IN', $interviewStatuses],
                'offers' => ['IN', $offerStatuses],
            ] as $category => [$operator, $statuses]) {
                $placeholders = implode(', ', array_fill(0, count($statuses), '?'));
                $weeklySelects[] = "SUM(CASE WHEN {$dateRange} AND LOWER(COALESCE(status, '')) {$operator} ({$placeholders}) THEN 1 ELSE 0 END) AS {$weekPrefix}_{$category}";
                array_push($weeklyBindings, ...$rangeBindings, ...$statuses);
            }
        }

        $weeklyStats = $user?->jobApplications()
            ->whereBetween('applied_at', [
                $weekPeriods->first()['start']->toDateString(),
                $weekPeriods->last()['end']->toDateString(),
            ])
            ->selectRaw(implode(', ', $weeklySelects), $weeklyBindings)
            ->first();

        $applicationOverview = $weekPeriods
            ->map(function (array $period, int $weekIndex) use ($weeklyStats): array {
                $weekPrefix = 'week_'.$weekIndex;

                return [
                    'label' => $period['label'],
                    'applied' => (int) data_get($weeklyStats, $weekPrefix.'_applied', 0),
                    'interviews' => (int) data_get($weeklyStats, $weekPrefix.'_interviews', 0),
                    'offers' => (int) data_get($weeklyStats, $weekPrefix.'_offers', 0),
                    'total' => (int) data_get($weeklyStats, $weekPrefix.'_total', 0),
                ];
            })
            ->all();

        $maxWeeklyApplications = max(array_column($applicationOverview, 'total'));
        $applicationChartMax = max(10, (int) (ceil($maxWeeklyApplications / 10) * 10));
        $applicationChartTicks = collect(range(0, 5))
            ->map(fn (int $tick) => (int) round($applicationChartMax * (1 - $tick / 5)))
            ->all();
        $hasApplicationChartData = collect($applicationOverview)->contains(fn ($week) => $week['total'] > 0);

        return view('dashboard', compact(
            'firstName',
            'summaryCards',
            'profileScore',
            'profileChecklist',
            'applicationOverview',
            'applicationChartMax',
            'applicationChartTicks',
            'hasApplicationChartData',
            'resumeBuilderDocuments',
            'uploadedResumes',
            'hasAnyResume'
        ));
    }
}
