<?php

namespace App\Http\Controllers;

use App\Http\Requests\JobApplicationRequest;
use App\Mail\JobApplicationSubmitted;
use App\Models\JobApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class JobApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $jobs = Auth::user()->jobApplications()->latest('applied_at')->get();
        $suggestedJobTitle = $request->query('job_title');

        return view('jobs.index', compact('jobs', 'suggestedJobTitle'));
    }

    public function store(JobApplicationRequest $request): RedirectResponse
    {
        $jobApplication = $request->user()
            ->jobApplications()
            ->create($request->validated())
            ->load('user');
        $failedRecipients = [];
        $adminEmail = config('mail.job_application_admin_address');

        if (is_string($adminEmail) && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            if (! $this->sendNotification($adminEmail, $jobApplication, true)) {
                $failedRecipients[] = 'the site administrator';
            }
        } else {
            Log::warning('Job application admin email is not configured.', [
                'job_application_id' => $jobApplication->getKey(),
            ]);
            $failedRecipients[] = 'the site administrator (email not configured)';
        }

        if (! $this->sendNotification($request->user()->email, $jobApplication, false)) {
            $failedRecipients[] = 'you';
        }

        if ($failedRecipients !== []) {
            return redirect()->route('jobs.index')
                ->with('warning', 'Job application saved, but notification email could not be delivered to '.implode(' and ', $failedRecipients).'. Please check the email configuration.');
        }

        return redirect()->route('jobs.index')->with('success', 'Job application saved and notification emails submitted.');
    }

    public function update(JobApplicationRequest $request, int $id): RedirectResponse
    {
        $job = Auth::user()->jobApplications()->findOrFail($id);
        $job->update($request->validated());

        return redirect()->route('jobs.index')->with('success', 'Job application updated successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $job = Auth::user()->jobApplications()->findOrFail($id);
        $job->delete();

        return redirect()->route('jobs.index')->with('success', 'Job application removed.');
    }

    private function sendNotification(string $recipient, JobApplication $jobApplication, bool $adminNotification): bool
    {
        try {
            Mail::to($recipient)->send(new JobApplicationSubmitted($jobApplication, $adminNotification));
        } catch (TransportExceptionInterface $exception) {
            Log::error('Job application notification email failed.', [
                'job_application_id' => $jobApplication->getKey(),
                'recipient_type' => $adminNotification ? 'admin' : 'applicant',
                'exception' => $exception,
            ]);

            return false;
        }

        return true;
    }
}
