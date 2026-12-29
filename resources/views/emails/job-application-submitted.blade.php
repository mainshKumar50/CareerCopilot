<p>Hello{{ $adminNotification ? '' : ' ' . $jobApplication->user->name }},</p>

@if ($adminNotification)
    <p>{{ $jobApplication->user->name }} ({{ $jobApplication->user->email }}) added a job application to CareerPilot.</p>
@else
    <p>This email confirms that your job application was saved to your CareerPilot account.</p>
@endif

<ul>
    <li><strong>Company:</strong> {{ $jobApplication->company_name }}</li>
    <li><strong>Job title:</strong> {{ $jobApplication->job_title }}</li>
    <li><strong>Status:</strong> {{ $jobApplication->status }}</li>
    @if ($jobApplication->applied_at)
        <li><strong>Applied date:</strong> {{ $jobApplication->applied_at->format('M j, Y') }}</li>
    @endif
    @if ($jobApplication->job_url)
        <li><strong>Job link:</strong> <a href="{{ $jobApplication->job_url }}">View job</a></li>
    @endif
</ul>

<p>CareerPilot AI</p>
