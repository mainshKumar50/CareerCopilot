@extends('layouts.dashboard')

@section('title', 'AI Resume Analysis | CareerPilot AI')

@section('content')
<div class="ai-analysis-page">
    <header class="ai-analysis-hero">
        <div class="ai-analysis-hero__copy">
            <span class="ai-analysis-hero__eyebrow">CAREER INTELLIGENCE</span>
            <h1>AI Resume Analysis</h1>
            <p>Understand your strengths, find skill gaps, and discover roles that fit. Analyze a saved resume or upload one right here.</p>
        </div>
        <div class="ai-analysis-hero__badge" aria-hidden="true">✦</div>
    </header>

    <section class="ai-analysis-workspace" aria-labelledby="analysis-form-title">
        <div class="ai-analysis-workspace__heading">
            <div>
                <h2 id="analysis-form-title">Start a resume analysis</h2>
                <p>Choose one resume source, then add a target role for a more focused match.</p>
            </div>
            <a href="{{ route('resumes.index') }}" class="ai-analysis-manage-link">Manage My Resumes <span aria-hidden="true">↗</span></a>
        </div>

        @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if(session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        <form id="ai-analysis-form" method="POST" action="{{ route('ai-analysis.store') }}" enctype="multipart/form-data" class="ai-analysis-form">
            @csrf
            <div class="alert alert-info py-2 small" role="note">
                Your resume text is sent from this server to Google Gemini. On the free tier, Google may use submitted content to improve its products; avoid information you do not want processed.
            </div>
            <div class="ai-analysis-source-grid">
                <div class="ai-analysis-source-card">
                    <label class="ai-analysis-field-label" for="resume_id">Use a saved resume</label>
                    <select id="resume_id" name="resume_id" class="form-select">
                        <option value="">Select from My Resumes</option>
                        @foreach($resumes as $resume)
                        <option value="{{ $resume->id }}" @selected(old('resume_id') == $resume->id)>{{ $resume->title }} · {{ $resume->original_name }}</option>
                        @endforeach
                    </select>
                    <p class="ai-analysis-field-hint">
                        @if($resumes->isEmpty())
                        No saved resumes yet. You can upload one in the next panel.
                        @else
                        {{ $resumes->count() }} {{ Str::plural('resume', $resumes->count()) }} available in your library.
                        @endif
                    </p>
                    @error('resume_id')
                    <p class="ai-analysis-field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ai-analysis-source-card">
                    <label class="ai-analysis-field-label" for="analysis-resume-file">Or upload a new resume</label>
                    <input id="analysis-resume-file" type="file" name="file" class="form-control" accept=".pdf,.docx,.txt">
                    <p class="ai-analysis-field-hint">PDF, DOCX, or TXT · Up to 5 MB. Uploading here also saves it to My Resumes.</p>
                    <label class="ai-analysis-field-label ai-analysis-title-label" for="analysis-resume-title">Resume name <span>(optional)</span></label>
                    <input id="analysis-resume-title" type="text" name="title" value="{{ old('title') }}" class="form-control" maxlength="150" placeholder="e.g. Product Analyst Resume">
                    @error('file')
                    <p class="ai-analysis-field-error">{{ $message }}</p>
                    @enderror
                    @error('title')
                    <p class="ai-analysis-field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="ai-analysis-target">
                <div>
                    <label class="ai-analysis-field-label" for="job_title">Target job title <span>(optional)</span></label>
                    <input id="job_title" type="text" name="job_title" value="{{ old('job_title') }}" class="form-control" maxlength="150" placeholder="e.g. Backend Developer">
                    @error('job_title')
                    <p class="ai-analysis-field-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="ai-analysis-field-label" for="job_description">Target job description <span>(optional)</span></label>
                    <textarea id="job_description" name="job_description" rows="4" class="form-control" maxlength="4000" placeholder="Paste the job description to compare its requirements with your resume...">{{ old('job_description') }}</textarea>
                    <p class="ai-analysis-field-hint">Add at least 20 characters if you provide a description.</p>
                    @error('job_description')
                    <p class="ai-analysis-field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="ai-analysis-form__footer">
                <p>Your resume is analyzed for experience, skills, role matches, and practical next steps.</p>
                <button id="ai-analysis-submit" type="submit" class="btn btn-primary-custom text-white">
                    <span class="ai-analysis-submit__label">Analyze Resume <span aria-hidden="true">→</span></span>
                    <span class="ai-analysis-submit__loading" hidden><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Analyzing resume…</span>
                </button>
            </div>
        </form>
    </section>

    <div class="ai-analysis-history-heading">
        <div>
            <h2>Your analysis history</h2>
            <p>Review previous results and recommendations.</p>
        </div>
    </div>

<div class="row g-4">
    @forelse($analyses as $analysis)
    <div class="col-lg-6">
        <div class="card-soft p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-1">{{ $analysis->job_title ?: 'Resume-based recommendations' }}</h5>
                    <div class="small text-secondary-custom">{{ $analysis->created_at->format('M d, Y') }} · {{ $analysis->analysis_source === 'gemini' ? 'Gemini AI' : 'Local resume-based analysis' }}</div>
                </div>
                <span class="badge bg-success-subtle text-success fw-semibold">{{ $analysis->overall_score }}%</span>
            </div>
            @if($analysis->analysis_source !== 'gemini')
            <div class="alert alert-info py-2 small">Gemini is not configured. These results use local resume-based matching and may be less detailed.</div>
            @endif
            <div class="mb-3">
                <div class="small text-secondary-custom">{{ $analysis->job_description ? 'Target job match' : 'Top role match' }}</div>
                <div class="fw-bold display-6">{{ $analysis->match_percentage }}%</div>
                <p class="small text-secondary-custom mb-0">{{ $analysis->structured_profile['match_explanation'] ?? '' }}</p>
            </div>
            <div class="mb-3">
                <h6 class="fw-bold">Resume score explanation</h6>
                <p class="small text-secondary-custom mb-0">{{ $analysis->structured_profile['score_explanation'] ?? '' }}</p>
            </div>
            <div class="mb-3">
                <h6 class="fw-bold">Professional summary</h6>
                <p class="text-secondary-custom mb-0">{{ $analysis->summary }}</p>
            </div>
            <div class="mb-3">
                <h6 class="fw-bold">Strengths</h6>
                <ul class="mb-0 text-secondary-custom">
                    @foreach($analysis->strengths ?? [] as $strength)
                    <li>{{ $strength }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="mb-3">
                <h6 class="fw-bold">Matched skills</h6>
                <div class="d-flex flex-wrap gap-2">
                    @forelse($analysis->matched_skills ?? [] as $skill)
                    <span class="badge bg-success-subtle text-success">{{ $skill }}</span>
                    @empty
                    <span class="small text-secondary-custom">No explicit skill matches found{{ $analysis->job_description ? ' for this target.' : '.' }}</span>
                    @endforelse
                </div>
            </div>
            <div class="mb-3">
                <h6 class="fw-bold">Missing skills</h6>
                <ul class="mb-0 text-secondary-custom">
                    @forelse($analysis->missing_skills ?? [] as $skill)
                    <li>{{ $skill }}</li>
                    @empty
                    <li>None identified.</li>
                    @endforelse
                </ul>
            </div>
            <div class="mb-3">
                <h6 class="fw-bold">Recommended job profiles</h6>
                @forelse($analysis->role_recommendations ?? [] as $role)
                <div class="border rounded-3 p-3 mb-2">
                    <div class="d-flex justify-content-between gap-2">
                        <strong>{{ $role['role_title'] }}</strong>
                        <span class="badge bg-soft-blue text-primary-custom">{{ $role['match_percentage'] }}%</span>
                    </div>
                    <p class="small text-secondary-custom my-2">{{ $role['explanation'] }}</p>
                    @if(!empty($role['matched_skills']))
                    <div class="small"><strong>Matches:</strong> {{ implode(', ', $role['matched_skills']) }}</div>
                    @endif
                    @if(!empty($role['missing_skills']))
                    <div class="small"><strong>To develop:</strong> {{ implode(', ', $role['missing_skills']) }}</div>
                    @endif
                    <a href="{{ route('jobs.index', ['job_title' => $role['role_title']]) }}" class="btn btn-sm btn-outline-custom mt-2">Track this role</a>
                </div>
                @empty
                <p class="small text-secondary-custom mb-0">No role profiles were returned for this analysis.</p>
                @endforelse
            </div>
            @if($analysis->structured_profile)
            <div class="mb-3">
                <h6 class="fw-bold">Extracted from resume</h6>
                @foreach(['education' => 'Education', 'skills' => 'Technical skills', 'soft_skills' => 'Soft skills', 'experience' => 'Work experience', 'certifications' => 'Certifications', 'projects' => 'Projects'] as $key => $label)
                <div class="small mb-2">
                    <strong>{{ $label }}:</strong>
                    {{ !empty($analysis->structured_profile[$key]) ? implode(' · ', $analysis->structured_profile[$key]) : 'No details identified' }}
                </div>
                @endforeach
            </div>
            @endif
            @if(!empty($analysis->skill_gaps))
            <div class="mb-3">
                <h6 class="fw-bold">Skill gaps and learning recommendations</h6>
                @foreach($analysis->skill_gaps as $gap)
                <div class="small border-start border-3 ps-2 mb-2">
                    <strong>{{ $gap['skill'] }}</strong> · {{ ucfirst($gap['priority']) }} priority
                    <div class="text-secondary-custom">{{ $gap['reason'] }}</div>
                    <div>{{ $gap['learning_recommendation'] }}</div>
                </div>
                @endforeach
            </div>
            @endif
            @if(!empty($analysis->career_roadmap))
            <div class="mb-3">
                <h6 class="fw-bold">Career roadmap</h6>
                @foreach($analysis->career_roadmap as $phase)
                <div class="small mb-2">
                    <strong>{{ $phase['timeframe'] }} · {{ $phase['focus'] }}</strong>
                    <ul class="mb-0">
                        @foreach($phase['actions'] as $action)
                        <li>{{ $action }}</li>
                        @endforeach
                    </ul>
                </div>
                @endforeach
            </div>
            @endif
            @if(!empty($analysis->learning_recommendations))
            <div class="mb-3">
                <h6 class="fw-bold">Learning recommendations</h6>
                <ul class="mb-0 text-secondary-custom">
                    @foreach($analysis->learning_recommendations as $recommendation)
                    <li><strong>{{ $recommendation['skill'] }}:</strong> {{ $recommendation['recommendation'] }}</li>
                    @endforeach
                </ul>
            </div>
            @endif
            <div>
                <h6 class="fw-bold">ATS suggestions</h6>
                <ul class="mb-0 text-secondary-custom">
                    @foreach($analysis->ats_suggestions ?? [] as $suggestion)
                    <li>{{ $suggestion }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="card-soft p-5 text-center">
            <p class="text-secondary-custom mb-0">No analyses yet. Choose or upload a resume above to get your first personalized report.</p>
        </div>
    </div>
    @endforelse
</div>
</div>
<script>
    document.getElementById('ai-analysis-form')?.addEventListener('submit', function () {
        const button = document.getElementById('ai-analysis-submit');
        button.disabled = true;
        button.querySelector('.ai-analysis-submit__label').hidden = true;
        button.querySelector('.ai-analysis-submit__loading').hidden = false;
    });
</script>
@endsection