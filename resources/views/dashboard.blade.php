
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
            data-new-note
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

    <div id="notesStatus" class="alert alert-light py-2" role="status" aria-live="polite">Loading notes…</div>
    <div class="row g-3 stats-row">
        <div class="col-6 col-xl-4"><div class="stat-card"><div class="stat-icon icon-purple">▤</div><div class="stat-label">Total notes</div><div class="stat-value" id="totalNotes">0</div></div></div>
        <div class="col-6 col-xl-4"><div class="stat-card"><div class="stat-icon icon-blue">♧</div><div class="stat-label">Shared notes</div><div class="stat-value" id="sharedNotes">0</div></div></div>
        <div class="col-6 col-xl-4"><div class="stat-card"><div class="stat-icon icon-green">✓</div><div class="stat-label">Pinned notes</div><div class="stat-value" id="pinnedNotes">0</div></div></div>
    </div>
    <div class="notes-toolbar">
        <div><h2 id="notesHeading">Recent notes</h2><span id="notesCount"></span></div>
        <div class="d-flex gap-2 flex-wrap">
            <button class="btn btn-light view-btn" id="gridView" type="button" aria-label="Grid view" aria-pressed="true">▦ Grid</button>
            <button class="btn btn-light view-btn" id="listView" type="button" aria-label="List view" aria-pressed="false">☰ List</button>
        </div>
    </div>
    <details class="mb-3"><summary class="small">Filter by multiple labels</summary><div class="d-flex gap-2 align-items-start mt-2"><select id="filterLabels" class="form-select" multiple aria-label="Filter by labels"></select><button id="clearFilter" type="button" class="btn btn-light">Clear</button></div><small class="text-muted">Select one or more labels (Ctrl+click on desktop).</small></details>
    <div id="notesGrid" class="hung-grid"></div>
    <!-- Empty State -->
    <div class="empty-state" id="notesEmpty" hidden>

        <div class="empty-illustration">

            <div class="empty-paper">
                <span>✎</span>
                <div></div>
                <div></div>
                <div></div>
            </div>

        </div>

        <h3>No notes to display</h3>

        <p>
            No notes match this view.
        </p>

        <button
            class="btn btn-primary"
            type="button"
            data-new-note
        >
            + Create your first note
        </button>

    </div>

</div>

<dialog id="noteEditor" class="hung-dialog" aria-labelledby="editorHeading">
    <div class="modal-content">
        <div class="modal-header p-3"><h5 class="modal-title" id="editorHeading">Note</h5><button type="button" class="btn-close" id="closeEditor" aria-label="Close"></button></div>
        <div class="modal-body p-3">
            <label for="noteTitle" class="form-label">Note title</label><input class="form-control mb-3" id="noteTitle" maxlength="255" placeholder="Enter your note title…">
            <label for="noteContent" class="form-label">Content</label><textarea class="form-control" id="noteContent" rows="7" maxlength="1000000" placeholder="Write something…"></textarea>
            <div id="editorExtras" class="mt-3">
                <label for="noteTags" class="form-label">Labels</label><div id="noteTags" class="d-flex gap-2 flex-wrap mb-3"></div>
                <label for="noteFiles" class="form-label">Attach images</label><input type="file" id="noteFiles" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
                <div id="noteImages" class="hung-images mt-2"></div>
            </div>
            <section id="advancedControls" class="border rounded p-3 mt-3" hidden>
                <h6>Security and sharing</h6>
                <p class="small text-muted">Available online for the note owner.</p>
                <div id="advancedActions" class="d-flex flex-wrap gap-2"></div>
                <div id="shareRows" class="mt-2"></div>
            </section>
            <div id="editorStatus" role="status" aria-live="polite" class="small mt-3"></div>
        </div>
        <div class="modal-footer p-3"><button type="button" id="retrySave" class="btn btn-light" hidden>Retry sync</button><button type="button" id="doneEditor" class="btn btn-primary">Close</button></div>
    </div>
</dialog>
<dialog id="labelManager" class="hung-dialog" aria-labelledby="labelHeading">
    <div class="modal-content p-3"><div class="d-flex justify-content-between align-items-center"><h5 id="labelHeading">Manage labels</h5><button class="btn-close" id="closeLabels" aria-label="Close"></button></div>
        <form id="labelForm" class="d-flex gap-2 my-3"><input id="labelName" class="form-control" maxlength="100" required placeholder="New label name" aria-label="New label name"><button class="btn btn-primary">Add</button></form>
        <div id="labelRows"></div><div id="labelStatus" role="status" class="small mt-2"></div>
    </div>
</dialog>
@endsection
