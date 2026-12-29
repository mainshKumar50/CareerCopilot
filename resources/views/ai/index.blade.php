@extends('layouts.dashboard')

@section('title', 'AI Resume Analysis | CareerPilot AI')

@section('content')
<div class="ai-analysis-page">
    <header class="ai-analysis-hero">
        <span class="ai-analysis-hero__icon" aria-hidden="true">
            <svg viewBox="0 0 64 64" fill="none">
                <path d="M13 5h26l15 15v33a5 5 0 0 1-5 5H13a5 5 0 0 1-5-5V10a5 5 0 0 1 5-5Z" fill="currentColor" />
                <path d="M39 5v15h15M17 27h19M17 35h19M17 43h13" stroke="#40349A" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" opacity=".7" />
            </svg>
            <span class="ai-analysis-hero__ai">AI</span>
        </span>
        <div class="ai-analysis-hero__copy">
            <h1>AI Resume Analysis</h1>
            <p>Understand your strengths, identify skill gaps, and discover suitable career opportunities.</p>
        </div>
    </header>

    <section class="ai-analysis-workspace" aria-label="Resume analysis form">
        @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if(session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        <form id="ai-analysis-form" method="POST" action="{{ route('ai-analysis.store') }}" enctype="multipart/form-data" class="ai-analysis-form">
            @csrf
            <div class="ai-analysis-form-grid">
                <div class="ai-analysis-field">
                    <label class="ai-analysis-field-label" for="resume_id">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><ellipse cx="12" cy="5" rx="7.5" ry="3" stroke="currentColor" stroke-width="1.8"/><path d="M4.5 5v5c0 1.65 3.36 3 7.5 3s7.5-1.35 7.5-3V5M4.5 10v5c0 1.65 3.36 3 7.5 3s7.5-1.35 7.5-3v-5" stroke="currentColor" stroke-width="1.8"/></svg>
                        Select Saved Resume
                    </label>
                    <select id="resume_id" name="resume_id" class="form-select">
                        <option value="">Choose from My Resumes</option>
                        @foreach($resumes as $resume)
                        <option value="{{ $resume->id }}" @selected(old('resume_id') == $resume->id)>{{ $resume->title }} · {{ $resume->original_name }}</option>
                        @endforeach
                    </select>
                    @if($resumes->isEmpty())
                    <p class="ai-analysis-field-hint">No saved resumes yet. Upload one here or add it in My Resumes.</p>
                    @endif
                    @error('resume_id')
                    <p class="ai-analysis-field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ai-analysis-field">
                    <label class="ai-analysis-field-label" for="analysis-resume-file">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14v4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Upload New Resume
                    </label>
                    <div class="ai-analysis-upload">
                        <div class="ai-analysis-upload__dropzone" role="group" aria-label="Resume file upload" data-ai-analysis-dropzone>
                            <span class="ai-analysis-upload__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14v4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                            <span class="ai-analysis-upload__copy">
                                <strong>Drag &amp; drop your resume here</strong>
                                <span>or</span>
                            </span>
                            <button class="ai-analysis-upload__choose" type="button" data-ai-analysis-file-choose>
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3.5 7.5A2.5 2.5 0 0 1 6 5h4l2 2h6a2.5 2.5 0 0 1 2.5 2.5v8A2.5 2.5 0 0 1 18 20H6a2.5 2.5 0 0 1-2.5-2.5v-10Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                                Select File
                            </button>
                            <span class="ai-analysis-upload__rules" id="analysis-file-rules">Supported: PDF, DOCX, TXT &nbsp;·&nbsp; Max size: 5MB</span>
                            <span class="ai-analysis-upload__filename" data-ai-analysis-file-name aria-live="polite" hidden></span>
                            <input id="analysis-resume-file" class="ai-analysis-upload__input" type="file" name="file" accept=".pdf,.docx,.txt" aria-describedby="analysis-file-rules">
                        </div>
                    </div>
                    @error('file')
                    <p class="ai-analysis-field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ai-analysis-field">
                    <label class="ai-analysis-field-label" for="analysis-resume-title">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3.75h7l4 4v12.5H7a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M14 3.75v4h4M8.5 12h7M8.5 15.5h7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Resume Name <span>(Optional)</span>
                    </label>
                    <input id="analysis-resume-title" type="text" name="title" value="{{ old('title') }}" class="form-control" maxlength="150" placeholder="e.g. Product Analyst Resume">
                    @error('title')
                    <p class="ai-analysis-field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ai-analysis-field">
                    <label class="ai-analysis-field-label" for="job_title">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="13" r="7.5" stroke="currentColor" stroke-width="1.8"/><path d="m11 9 1.6 3.7L16 14l-3.4 1.3L11 19l-1.4-3.7L6 14l3.6-1.3L11 9ZM17 3l.8 2.2L20 6l-2.2.8L17 9l-.8-2.2L14 6l2.2-.8L17 3Z" fill="currentColor"/></svg>
                        Target Job Title <span>(Optional)</span>
                    </label>
                    <input id="job_title" type="text" name="job_title" value="{{ old('job_title') }}" class="form-control" maxlength="150" placeholder="e.g. Backend Developer">
                    @error('job_title')
                    <p class="ai-analysis-field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ai-analysis-field ai-analysis-field--full">
                    <label class="ai-analysis-field-label" for="job_description">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7.5h16M7 4v3.5M17 4v3.5M5 6h14a1 1 0 0 1 1 1v12H4V7a1 1 0 0 1 1-1Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 11h8M8 15h5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                        Target Job Description <span>(Optional)</span>
                    </label>
                    <textarea id="job_description" name="job_description" rows="2" class="form-control" maxlength="4000" placeholder="Paste the job description to compare its requirements with your resume...">{{ old('job_description') }}</textarea>
                    @error('job_description')
                    <p class="ai-analysis-field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="ai-analysis-form__footer">
                <button id="ai-analysis-submit" type="submit" class="ai-analysis-submit">
                    <span class="ai-analysis-submit__label">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="m12 3 1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2L12 3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                            <path d="m19 3 .7 2.1L22 6l-2.3.8L19 9l-.7-2.2L16 6l2.3-.9L19 3Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" />
                        </svg>
                        Analyze Resume
                    </span>
                    <span class="ai-analysis-submit__loading" hidden><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Analyzing resume…</span>
                </button>
                <p class="ai-analysis-privacy-note">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 4.5 6v5.5c0 4.6 3.1 7.7 7.5 9.5 4.4-1.8 7.5-4.9 7.5-9.5V6L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Resume text is sent to Google Gemini; on the free tier, Google may use it to improve products.
                </p>
            </div>
        </form>
    </section>

    <section class="ai-analysis-history" aria-labelledby="ai-analysis-history-title">
        <header class="ai-analysis-history-heading">
            <span class="ai-analysis-history-heading__icon" aria-hidden="true">1</span>
            <h2 id="ai-analysis-history-title">Previous Analyses</h2>
            <a class="ai-analysis-history-heading__all" href="#ai-analysis-history-list">View All <span aria-hidden="true">→</span></a>
        </header>

        <div class="ai-analysis-history-table" id="ai-analysis-history-list">
            <div class="ai-analysis-history-table__head" aria-hidden="true">
                <span>Resume Name</span>
                <span>Analysis Date</span>
                <span>Score</span>
                <span>Match</span>
                <span>Action</span>
            </div>
            <div class="ai-analysis-history-list">
                @forelse($analyses as $analysis)
                @php
                $resumeRecord = $analysis->resume;
                $resumeTitle = $resumeRecord?->title ?? 'Resume-based analysis';
                $resumeFileType = strtoupper(pathinfo($resumeRecord?->original_name ?? '', PATHINFO_EXTENSION) ?: 'FILE');
                @endphp
                <details class="ai-analysis-report-card">
                    <summary class="ai-analysis-report-card__summary">
                        <span class="ai-analysis-history-name">
                            <span class="ai-analysis-report-card__file-icon ai-analysis-report-card__file-icon--{{ strtolower($resumeFileType) }}" aria-hidden="true">{{ $resumeFileType }}</span>
                            <span class="ai-analysis-report-card__name">{{ $resumeTitle }}</span>
                        </span>
                        <span class="ai-analysis-history-date">{{ $analysis->created_at->format('M d, Y · h:i A') }}</span>
                        <span class="ai-analysis-report-card__score"><strong>{{ $analysis->overall_score }}%</strong></span>
                        <span class="ai-analysis-match-badge {{ $analysis->match_percentage >= 75 ? 'ai-analysis-match-badge--high' : ($analysis->match_percentage >= 50 ? 'ai-analysis-match-badge--medium' : 'ai-analysis-match-badge--low') }}">
                            @if($analysis->match_percentage >= 75)
                            High Match
                            @elseif($analysis->match_percentage >= 50)
                            Good Match
                            @else
                            Low Match
                            @endif
                        </span>
                        <span class="ai-analysis-report-card__action">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.8"/></svg>
                            <span class="ai-analysis-report-card__view-label">View Analysis</span>
                            <span class="ai-analysis-report-card__hide-label">Hide Analysis</span>
                        </span>
                    </summary>
                    <div class="ai-analysis-report-card__body">
                        @if($analysis->analysis_source !== 'gemini')
                        <div class="alert alert-info py-2 small ai-analysis-local-note">Local resume-based analysis: Gemini is not configured. These results use local resume-based matching and may be less detailed.</div>
                        @endif

                        <div class="ai-analysis-report-metrics">
                            <article class="ai-analysis-metric-card ai-analysis-metric-card--score">
                                <span class="ai-analysis-metric-card__label">Resume Score</span>
                                <strong class="ai-analysis-metric-card__value">{{ $analysis->overall_score }}<small>/100</small></strong>
                                <p>{{ $analysis->structured_profile['score_explanation'] ?? 'A summary of the resume details identified by the analysis.' }}</p>
                            </article>
                            <article class="ai-analysis-metric-card ai-analysis-metric-card--match">
                                <span class="ai-analysis-metric-card__label">{{ $analysis->job_description ? 'Job Description Match' : 'Top Role Match' }}</span>
                                <strong class="ai-analysis-metric-card__value">{{ $analysis->match_percentage }}<small>%</small></strong>
                                <p>{{ $analysis->structured_profile['match_explanation'] ?? 'Based on skills and experience identified in your resume.' }}</p>
                            </article>
                        </div>

                        <div class="ai-analysis-results-grid">
                            <section class="ai-analysis-result-panel ai-analysis-result-panel--wide">
                                <header class="ai-analysis-result-panel__heading">
                                    <span class="ai-analysis-result-panel__icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none"><path d="M7 3.5h7l5 5V20a1 1 0 0 1-1 1H7a2 2 0 0 1-2-2V5.5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M14 4v5h5m-9 4h5m-5 3h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                    </span>
                                    <h3>Professional Summary</h3>
                                </header>
                                <p>{{ $analysis->summary }}</p>
                            </section>

                            <section class="ai-analysis-result-panel">
                                <header class="ai-analysis-result-panel__heading">
                                    <span class="ai-analysis-result-panel__icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7"/><path d="m12 7 1.6 3.8L17 12.5l-3.4 1.2L12 17l-1.3-3.3L7 12.5l3.7-1.7L12 7Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
                                    </span>
                                    <h3>Recommended Job Roles</h3>
                                </header>
                                @forelse($analysis->role_recommendations ?? [] as $role)
                                <article class="ai-analysis-role-card">
                                    <div class="ai-analysis-role-card__top">
                                        <strong>{{ $role['role_title'] }}</strong>
                                        <span>{{ $role['match_percentage'] }}% match</span>
                                    </div>
                                    <p>{{ $role['explanation'] }}</p>
                                    @if(!empty($role['matched_skills']))
                                    <div class="ai-analysis-role-card__skills"><strong>Matching:</strong> {{ implode(', ', $role['matched_skills']) }}</div>
                                    @endif
                                    @if(!empty($role['missing_skills']))
                                    <div class="ai-analysis-role-card__skills"><strong>To develop:</strong> {{ implode(', ', $role['missing_skills']) }}</div>
                                    @endif
                                    <a href="{{ route('jobs.index', ['job_title' => $role['role_title']]) }}" class="ai-analysis-track-link">Track this role <span aria-hidden="true">→</span></a>
                                </article>
                                @empty
                                <p class="ai-analysis-result-panel__empty">No role profiles were returned for this analysis.</p>
                                @endforelse
                            </section>

                            <section class="ai-analysis-result-panel">
                                <header class="ai-analysis-result-panel__heading">
                                    <span class="ai-analysis-result-panel__icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                                    </span>
                                    <h3>Technical Skills</h3>
                                </header>
                                <div class="ai-analysis-skill-list">
                                    @forelse($analysis->structured_profile['skills'] ?? [] as $skill)
                                    <span class="ai-analysis-skill-chip">{{ $skill }}</span>
                                    @empty
                                    <p class="ai-analysis-result-panel__empty">No technical skills were identified.</p>
                                    @endforelse
                                </div>
                                <h4>Matched Skills</h4>
                                <div class="ai-analysis-skill-list">
                                    @forelse($analysis->matched_skills ?? [] as $skill)
                                    <span class="ai-analysis-skill-chip ai-analysis-skill-chip--matched">{{ $skill }}</span>
                                    @empty
                                    <span class="ai-analysis-result-panel__empty">No explicit matches found.</span>
                                    @endforelse
                                </div>
                                <h4>Missing Skills</h4>
                                <div class="ai-analysis-skill-list">
                                    @forelse($analysis->missing_skills ?? [] as $skill)
                                    <span class="ai-analysis-skill-chip ai-analysis-skill-chip--missing">{{ $skill }}</span>
                                    @empty
                                    <span class="ai-analysis-result-panel__empty">None identified.</span>
                                    @endforelse
                                </div>
                                @if(!empty($analysis->skill_gaps))
                                <div class="ai-analysis-gap-list">
                                    @foreach($analysis->skill_gaps as $gap)
                                    <div class="ai-analysis-gap-item">
                                        <strong>{{ $gap['skill'] }}</strong>
                                        <span>{{ ucfirst($gap['priority']) }} priority · {{ $gap['reason'] }}</span>
                                        <p>{{ $gap['learning_recommendation'] }}</p>
                                    </div>
                                    @endforeach
                                </div>
                                @endif
                            </section>

                            <section class="ai-analysis-result-panel">
                                <header class="ai-analysis-result-panel__heading">
                                    <span class="ai-analysis-result-panel__icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none"><path d="M12 3 4 7v5c0 5 3.4 8 8 9 4.6-1 8-4 8-9V7l-8-4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m8.5 12 2.3 2.3 4.8-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </span>
                                    <h3>Resume Improvement Suggestions</h3>
                                </header>
                                @if(!empty($analysis->weaknesses))
                                <h4>Areas to strengthen</h4>
                                <ul class="ai-analysis-result-list">
                                    @foreach($analysis->weaknesses as $weakness)
                                    <li>{{ $weakness }}</li>
                                    @endforeach
                                </ul>
                                @endif
                                @if(!empty($analysis->ats_suggestions))
                                <h4>Recommended improvements</h4>
                                <ul class="ai-analysis-result-list">
                                    @foreach($analysis->ats_suggestions as $suggestion)
                                    <li>{{ $suggestion }}</li>
                                    @endforeach
                                </ul>
                                @endif
                                @if(!empty($analysis->strengths))
                                <h4>Strengths to highlight</h4>
                                <ul class="ai-analysis-result-list">
                                    @foreach($analysis->strengths as $strength)
                                    <li>{{ $strength }}</li>
                                    @endforeach
                                </ul>
                                @endif
                            </section>

                            @if($analysis->structured_profile)
                            <section class="ai-analysis-result-panel">
                                <header class="ai-analysis-result-panel__heading">
                                    <span class="ai-analysis-result-panel__icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.7"/><path d="M5 20v-1.5a7 7 0 0 1 14 0V20H5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                                    </span>
                                    <h3>Resume Profile</h3>
                                </header>
                                @foreach(['education' => 'Education', 'experience' => 'Work experience', 'soft_skills' => 'Soft skills', 'certifications' => 'Certifications', 'projects' => 'Projects'] as $key => $label)
                                <div class="ai-analysis-profile-row">
                                    <strong>{{ $label }}</strong>
                                    <span>{{ !empty($analysis->structured_profile[$key]) ? implode(' · ', $analysis->structured_profile[$key]) : 'No details identified' }}</span>
                                </div>
                                @endforeach
                            </section>
                            @endif

                            @if(!empty($analysis->career_roadmap) || !empty($analysis->learning_recommendations))
                            <section class="ai-analysis-result-panel">
                                <header class="ai-analysis-result-panel__heading">
                                    <span class="ai-analysis-result-panel__icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none"><path d="M4 19V9h4v10H4ZM10 19V5h4v14h-4ZM16 19v-7h4v7h-4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                                    </span>
                                    <h3>Career Roadmap</h3>
                                </header>
                                @foreach($analysis->career_roadmap ?? [] as $phase)
                                <div class="ai-analysis-roadmap-phase">
                                    <strong>{{ $phase['timeframe'] }} · {{ $phase['focus'] }}</strong>
                                    <ul class="ai-analysis-result-list">
                                        @foreach($phase['actions'] as $action)
                                        <li>{{ $action }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                                @endforeach
                                @if(!empty($analysis->learning_recommendations))
                                <h4>Learning Recommendations</h4>
                                <ul class="ai-analysis-result-list">
                                    @foreach($analysis->learning_recommendations as $recommendation)
                                    <li><strong>{{ $recommendation['skill'] }}:</strong> {{ $recommendation['recommendation'] }}</li>
                                    @endforeach
                                </ul>
                                @endif
                            </section>
                            @endif
                        </div>
                    </div>
                </details>
                @empty
                <div class="ai-analysis-history-empty">
                    <strong>No analyses yet</strong>
                    <span>Choose or upload a resume above to create your first personalized report.</span>
                </div>
                @endforelse
            </div>
        </div>
        @if($analyses->hasPages())
        <div class="ai-analysis-history-pagination">
            {{ $analyses->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </section>
</div>
<script>
    (function () {
        const form = document.getElementById('ai-analysis-form');
        if (!form) return;

        const fileInput = form.querySelector('#analysis-resume-file');
        const fileName = form.querySelector('[data-ai-analysis-file-name]');
        const dropzone = form.querySelector('[data-ai-analysis-dropzone]');
        const chooseFileButton = form.querySelector('[data-ai-analysis-file-choose]');

        const showFileName = function () {
            const file = fileInput.files && fileInput.files[0];
            fileName.textContent = file ? file.name : '';
            fileName.hidden = !file;
        };

        if (fileInput && fileName && chooseFileButton && dropzone) {
            fileInput.addEventListener('change', showFileName);
            chooseFileButton.addEventListener('click', function () {
                fileInput.click();
            });

            dropzone.addEventListener('dragover', function (event) {
                event.preventDefault();
                dropzone.classList.add('is-dragging');
            });
            dropzone.addEventListener('dragleave', function () {
                dropzone.classList.remove('is-dragging');
            });
            dropzone.addEventListener('drop', function (event) {
                event.preventDefault();
                dropzone.classList.remove('is-dragging');
                if (event.dataTransfer.files.length) {
                    fileInput.files = event.dataTransfer.files;
                    showFileName();
                }
            });
        }

        form.addEventListener('submit', function () {
            const button = document.getElementById('ai-analysis-submit');
            button.disabled = true;
            button.querySelector('.ai-analysis-submit__label').hidden = true;
            button.querySelector('.ai-analysis-submit__loading').hidden = false;
        });
    })();
</script>
@endsection