@extends('layouts.gridvoice')

@section('title', 'Profile')

@push('page-styles')
    <link rel="stylesheet" href="{{ asset('assets/gridvoice/gridvoice-profile.css') }}">
@endpush

@section('content')
<div id="gv-account" class="gv-account">
    <div class="gv-account-heading">
        <a class="gv-account-back" href="{{ url('/dashboard-preview') }}">← Overview</a>
        <h1>My profile</h1>
        <p>Kelola informasi akun dan kata sandi kamu.</p>
    </div>

    @if (session('success'))
        <div class="gv-account-result" role="status">{{ session('success') }}</div>
    @endif

    <section class="gv-account-banner" aria-label="Account summary">
        <div class="gv-account-identity">
            <span class="gv-account-avatar" aria-hidden="true">{{ $initials }}</span>
            <div class="gv-account-name">
                <strong>{{ $user->nama_lengkap ?: $user->username }}</strong>
                <span>{{ $user->email }}</span>
                <span class="gv-account-role">{{ $user->role?->role_name ?? '-' }}</span>
            </div>
        </div>
        <div class="gv-account-summary">
            <span>Privileges</span>
            <strong>{{ $user->role?->role_name ?? '-' }}</strong>
        </div>
    </section>

    <div class="gv-account-grid grid gap-6">
        <section class="gv-account-panel" aria-labelledby="gv-account-info">
            <div class="gv-account-section-top">
                <span class="gv-account-lock-label">Read-only</span>
            </div>
            <h2 id="gv-account-info">Account information</h2>
            <p class="gv-account-sub">Detail akun dikelola administrator lewat halaman Users.</p>
            <dl class="gv-account-details">
                <div>
                    <dt>Username</dt>
                    <dd>{{ $user->username }}</dd>
                </div>
                <div>
                    <dt>Nama lengkap</dt>
                    <dd>{{ $user->nama_lengkap ?: '-' }}</dd>
                </div>
                <div>
                    <dt>Email</dt>
                    <dd>{{ $user->email }}</dd>
                </div>
                <div>
                    <dt>Role</dt>
                    <dd>{{ $user->role?->role_name ?? '-' }}</dd>
                </div>
                <div>
                    <dt>Status</dt>
                    <dd>{{ $user->is_active ? 'Active' : 'Inactive' }}</dd>
                </div>
            </dl>
            <p class="gv-account-notice">Hanya kata sandi yang dapat diubah di halaman ini; perubahan lain melalui administrator.</p>
        </section>

        <section class="gv-account-panel gv-account-security" aria-labelledby="gv-account-security">
            <h2 id="gv-account-security">Change password</h2>
            <p class="gv-account-sub">Gunakan kata sandi baru minimal 8 karakter.</p>

            <form method="POST" action="{{ route('profile.password') }}" autocomplete="off">
                @csrf
                <div class="gv-account-field">
                    <label for="gv-current-password">Current password *</label>
                    <div class="gv-account-input">
                        <input id="gv-current-password" name="current_password" type="password"
                               autocomplete="current-password" required placeholder="Enter current password">
                    </div>
                    @error('current_password')
                        <p class="gv-account-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="gv-account-field">
                    <label for="gv-new-password">New password *</label>
                    <div class="gv-account-input">
                        <input id="gv-new-password" name="password" type="password"
                               autocomplete="new-password" required minlength="8" placeholder="Enter new password">
                    </div>
                    <p class="gv-account-hint">Minimum 8 characters.</p>
                    @error('password')
                        <p class="gv-account-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="gv-account-field">
                    <label for="gv-repeat-password">Re-type password *</label>
                    <div class="gv-account-input">
                        <input id="gv-repeat-password" name="password_confirmation" type="password"
                               autocomplete="new-password" required minlength="8" placeholder="Repeat new password">
                    </div>
                </div>

                <div class="gv-account-actions flex flex-wrap items-center gap-3">
                    <button type="submit" class="gv-primary">Save changes</button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection
