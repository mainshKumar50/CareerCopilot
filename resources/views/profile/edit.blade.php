@extends('layouts.dashboard')

@section('title', 'Settings | CareerPilot AI')

@section('content')
@php
$user = Auth::user();
$profile = $user?->profile;
$profileImage = $profile && $profile->profile_image ? Storage::url($profile->profile_image) : null;
$displayName = $user?->name ?: 'User';
$initials = collect(explode(' ', trim($displayName)))
->map(fn ($part) => strtoupper(substr($part, 0, 1)))
->take(2)
->implode('');
@endphp

<section class="settings-page" aria-labelledby="settings-page-title">
    <header class="settings-page__heading">
        <span class="settings-page__heading-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none">
                <path d="M12 8.75a3.25 3.25 0 1 0 0 6.5 3.25 3.25 0 0 0 0-6.5Z" stroke="currentColor" stroke-width="1.7" />
                <path d="m19.4 15 .1.1a1.65 1.65 0 0 1-2.3 2.3l-.1-.1a1.7 1.7 0 0 0-2.9 1.2v.2a1.65 1.65 0 0 1-3.3 0v-.2a1.7 1.7 0 0 0-2.9-1.2l-.1.1a1.65 1.65 0 0 1-2.3-2.3l.1-.1a1.7 1.7 0 0 0-1.2-2.9H4.3a1.65 1.65 0 0 1 0-3.3h.2a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a1.65 1.65 0 0 1 2.3-2.3l.1.1a1.7 1.7 0 0 0 2.9-1.2v-.2a1.65 1.65 0 0 1 3.3 0v.2a1.7 1.7 0 0 0 2.9 1.2l.1-.1a1.65 1.65 0 0 1 2.3 2.3l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.2a1.65 1.65 0 0 1 0 3.3h-.2a1.7 1.7 0 0 0-1.2 2.9Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" />
            </svg>
        </span>
        <div class="settings-page__heading-copy">
            <span class="settings-page__eyebrow">Account preferences</span>
            <h1 id="settings-page-title">Settings</h1>
            <p>Manage your profile and keep your account secure.</p>
        </div>
        <span class="settings-page__heading-badge">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 3 5 6v5.3c0 4.2 2.8 7.4 7 9.2 4.2-1.8 7-5 7-9.2V6l-7-3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
                <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            Secure account
        </span>
    </header>

    <nav class="settings-tabs" aria-label="Settings sections">
        <a class="settings-tab is-active" href="#profile-information" aria-current="page">Profile</a>
        <a class="settings-tab" href="#security-settings">Security</a>
        <a class="settings-tab" href="#delete-account">Delete account</a>
    </nav>

    <div class="settings-grid">
        <div class="settings-card settings-profile-card" id="profile-information">
            @include('profile.partials.update-profile-information-form')
        </div>

        <aside class="settings-side-column">
            <div class="settings-card settings-password-card" id="security-settings">
                @include('profile.partials.update-password-form')
            </div>

            <div class="settings-card settings-danger-card" id="delete-account">
                @include('profile.partials.delete-user-form')
            </div>
        </aside>
    </div>
</section>
@endsection
