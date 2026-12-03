@extends('layouts.app')

@section('title', 'Advanced notes')

@section('content')
<div class="dashboard-container" id="advanced-notes" data-api="{{ url('/advanced-notes') }}" data-notes-api="{{ url('/api/notes') }}">
    <div class="dashboard-heading">
        <div>
            <div class="page-eyebrow">YOUR WORKSPACE</div>
            <h1>Advanced & shared notes</h1>
            <p>Protect notes with a password and share them with other registered users.</p>
        </div>
    </div>

    <div id="advanced-message" class="alert d-none" role="status" aria-live="polite"></div>
    <div class="row g-4">
        <div class="col-lg-4">
            <section class="card shadow-sm mb-3"><div class="card-body">
                <h2 class="h5">Create a note</h2>
                <form id="note-create">
                    <label class="form-label" for="new-title">Title</label>
                    <input class="form-control mb-2" id="new-title" maxlength="255" required>
                    <label class="form-label" for="new-content">Content</label>
                    <textarea class="form-control mb-3" id="new-content" rows="3"></textarea>
                    <button class="btn btn-primary" type="submit">Create note</button>
                </form>
            </div></section>
            <section class="card shadow-sm mb-3 my-notes-card" aria-labelledby="my-notes-heading"><div class="card-body">
                <div class="my-notes-header">
                    <div>
                        <h2 id="my-notes-heading">My notes</h2>
                        <p>Your personal collection</p>
                    </div>
                    <span id="owned-count" class="my-notes-count" aria-label="Number of notes">0</span>
                </div>
                <div id="owned-list" class="my-notes-list" aria-live="polite"><p class="my-notes-empty">Loading your notes...</p></div>
            </div></section>
            <section class="card shadow-sm"><div class="card-body">
                <h2 class="h5">Shared with me</h2>
                <div id="shared-list" class="list-group list-group-flush"></div>
            </div></section>
        </div>
        <div class="col-lg-8">
            <section class="card shadow-sm"><div class="card-body">
                <div id="note-placeholder" class="text-muted">Choose a note to open it.</div>
                <div id="note-panel" hidden>
                    <h2 class="h5" id="note-heading"></h2>
                    <p class="text-muted" id="note-meta"></p>
                    <form id="unlock-form" hidden>
                        <label class="form-label" for="current-password">Note password</label>
                        <div class="input-group mb-3">
                            <input id="current-password" type="password" class="form-control" autocomplete="off">
                            <button class="btn btn-outline-primary" type="submit">Unlock</button>
                        </div>
                    </form>
                    <div id="note-details" hidden>
                        <form id="note-edit">
                            <label class="form-label" for="edit-title">Title</label>
                            <input class="form-control mb-2" id="edit-title" maxlength="255" required>
                            <label class="form-label" for="edit-content">Content</label>
                            <textarea class="form-control mb-3" id="edit-content" rows="6"></textarea>
                            <button class="btn btn-primary" id="save-note" type="submit">Save changes</button>
                        </form>
                        <div id="owner-controls" hidden>
                            <hr>
                            <h3 class="h6">Password protection</h3>
                            <form id="password-form" class="row g-2">
                                <div class="col-12" id="current-confirm-row" hidden><label class="form-label" for="confirm-current-password">Current password (required to change or remove protection)</label><input id="confirm-current-password" class="form-control" type="password" autocomplete="off"></div>
                                <div class="col-md-5"><label class="form-label" for="new-password">New password</label><input id="new-password" class="form-control" type="password" minlength="8" maxlength="72" autocomplete="new-password" required></div>
                                <div class="col-md-5"><label class="form-label" for="confirm-password">Confirm password</label><input id="confirm-password" class="form-control" type="password" minlength="8" maxlength="72" autocomplete="new-password" required></div>
                                <div class="col-12"><button class="btn btn-outline-primary" type="submit">Set or change password</button> <button class="btn btn-outline-secondary" id="remove-password" type="button">Remove password</button></div>
                            </form>
                            <hr>
                            <h3 class="h6">Share with registered users</h3>
                            <form id="share-form" class="row g-2">
                                <div class="col-md-7"><label class="form-label" for="share-emails">Emails (separated by commas)</label><input id="share-emails" class="form-control" required></div>
                                <div class="col-md-5"><label class="form-label" for="share-permission">Permission</label><select id="share-permission" class="form-select"><option value="read">Read only</option><option value="edit">Can edit</option></select></div>
                                <div class="col-12"><button class="btn btn-outline-primary" type="submit">Share or update permission</button></div>
                            </form>
                            <div id="share-list" class="mt-3"></div>
                            <hr>
                            <button id="delete-note" class="btn btn-outline-danger" type="button">Delete note</button>
                        </div>
                    </div>
                </div>
            </div></section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/advanced-notes.js') }}?v={{ filemtime(public_path('js/advanced-notes.js')) }}" defer></script>
@endpush
