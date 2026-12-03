
<div class="sidebar-inner">

    <!-- Brand -->
    <a href="{{ route('dashboard') }}" class="sidebar-brand">
        <div class="brand-icon">N</div>
        <span>Notes<span class="brand-highlight">App</span></span>
    </a>

    <!-- Workspace -->
    <div class="sidebar-section">

        <div class="sidebar-heading">WORKSPACE</div>

        <a href="{{ route('dashboard') }}" class="sidebar-link active">
            <span class="sidebar-link-icon">▤</span>
            <span>All Notes</span>
            <span class="sidebar-count">0</span>
        </a>

        <a href="#" class="sidebar-link">
            <span class="sidebar-link-icon">☆</span>
            <span>Favorites</span>
        </a>

        <a href="{{ route('advanced.workspace') }}" class="sidebar-link">
            <span class="sidebar-link-icon">♧</span>
            <span>Advanced & shared notes</span>
        </a>

        <a href="#" class="sidebar-link">
            <span class="sidebar-link-icon">▣</span>
            <span>Archived</span>
        </a>

        <a href="#" class="sidebar-link">
            <span class="sidebar-link-icon">⌫</span>
            <span>Trash</span>
        </a>

    </div>

    <!-- Tags -->
    <div class="sidebar-section">

        <div class="sidebar-heading d-flex justify-content-between align-items-center">
            <span>MY TAGS</span>
            <button class="tag-add-btn" type="button" title="Add tag">+</button>
        </div>

        <a href="#" class="sidebar-link">
            <span class="tag-dot tag-blue"></span>
            <span>Personal</span>
        </a>

        <a href="#" class="sidebar-link">
            <span class="tag-dot tag-green"></span>
            <span>Work</span>
        </a>

        <a href="#" class="sidebar-link">
            <span class="tag-dot tag-orange"></span>
            <span>Ideas</span>
        </a>

    </div>

    <!-- Bottom -->
    <div class="sidebar-bottom">

        <a href="#" class="sidebar-link">
            <span class="sidebar-link-icon">⚙</span>
            <span>Settings</span>
        </a>

        <div class="sidebar-storage">

            <div class="storage-label">
                <span>Storage</span>
                <span>0%</span>
            </div>

            <div
                class="progress"
                role="progressbar"
                aria-label="Storage usage"
                aria-valuenow="0"
                aria-valuemin="0"
                aria-valuemax="100"
            >
                <div class="progress-bar" style="width: 0%"></div>
            </div>

            <small>0 MB of 100 MB used</small>

        </div>

    </div>

</div>
