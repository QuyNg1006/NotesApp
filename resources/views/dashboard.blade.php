
@extends('layouts.app')

@section('title', 'All Notes')

@section('content')

<div class="dashboard-container">

    <!-- Heading -->
    <div class="dashboard-heading">

        <div>
            <div class="page-eyebrow">YOUR WORKSPACE</div>

            <h1>All Notes</h1>

            <p>
                Capture your thoughts and keep everything organized.
            </p>
        </div>

        <button
            class="btn btn-primary create-note-btn"
            type="button"
            data-bs-toggle="modal"
            data-bs-target="#createNoteModal"
        >
            <span>+</span> Create note
        </button>

    </div>

    <!-- Mobile Search -->
    <div class="mobile-search d-md-none">
        <input
            type="search"
            class="form-control"
            placeholder="Search your notes..."
            aria-label="Search your notes"
        >
    </div>

    <!-- Statistics -->
    <div class="row g-3 stats-row">

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon icon-purple">▤</div>
                <div class="stat-label">Total notes</div>
                <div class="stat-value">0</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon icon-yellow">☆</div>
                <div class="stat-label">Favorites</div>
                <div class="stat-value">0</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon icon-blue">♧</div>
                <div class="stat-label">Shared notes</div>
                <div class="stat-value">0</div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon icon-green">✓</div>
                <div class="stat-label">Pinned notes</div>
                <div class="stat-value">0</div>
            </div>
        </div>

    </div>

    <!-- Notes Toolbar -->
    <div class="notes-toolbar">

        <div>
            <h2>Recent notes</h2>
            <span>Your latest activity</span>
        </div>

        <div class="d-flex gap-2">

            <select
                class="form-select sort-select"
                aria-label="Sort notes"
            >
                <option>Recently updated</option>
                <option>Recently created</option>
                <option>Alphabetical</option>
            </select>

            <button
                class="btn btn-light view-btn"
                type="button"
                aria-label="Grid view"
            >
                ▦
            </button>

        </div>

    </div>

    <!-- Empty State -->
    <div class="empty-state">

        <div class="empty-illustration">

            <div class="empty-paper">
                <span>✎</span>
                <div></div>
                <div></div>
                <div></div>
            </div>

        </div>

        <h3>Your workspace is ready!</h3>

        <p>
            You haven't created any notes yet.
            Start by capturing your first idea.
        </p>

        <button
            class="btn btn-primary"
            type="button"
            data-bs-toggle="modal"
            data-bs-target="#createNoteModal"
        >
            + Create your first note
        </button>

    </div>

</div>

<!-- Create Note Modal -->
<div
    class="modal fade"
    id="createNoteModal"
    tabindex="-1"
    aria-labelledby="createNoteModalLabel"
    aria-hidden="true"
>

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title" id="createNoteModalLabel">
                    Create a new note
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close"
                ></button>

            </div>

            <div class="modal-body">

                <div class="mb-3">

                    <label for="noteTitle" class="form-label">
                        Note title
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="noteTitle"
                        placeholder="Enter your note title..."
                    >

                </div>

                <div class="mb-3">

                    <label for="noteContent" class="form-label">
                        Content
                    </label>

                    <textarea
                        class="form-control"
                        id="noteContent"
                        rows="5"
                        placeholder="Write something..."
                    ></textarea>

                </div>

            </div>

            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-light"
                    data-bs-dismiss="modal"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    class="btn btn-primary"
                    disabled
                >
                    Save note
                </button>

            </div>

        </div>

    </div>

</div>

@endsection
