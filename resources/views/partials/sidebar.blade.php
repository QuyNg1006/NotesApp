
<div class="sidebar-inner">

    <!-- Brand -->
    <a href="{{ route('dashboard') }}" class="sidebar-brand">
        <div class="brand-icon">N</div>
        <span>Notes<span class="brand-highlight">App</span></span>
    </a>

    <div class="sidebar-section">
        <div class="sidebar-heading">WORKSPACE</div>
        <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') && request('view') !== 'shared' ? 'active' : '' }}" data-note-filter="all"><span class="sidebar-link-icon">▤</span>All Notes</a>
        <a href="{{ route('dashboard', ['view'=>'shared']) }}" class="sidebar-link" data-note-filter="shared"><span class="sidebar-link-icon">♧</span>Shared with me</a>
        <a href="{{ route('advanced-notes.workspace') }}" class="sidebar-link {{ request()->routeIs('advanced-notes.workspace') ? 'active' : '' }}"><span class="sidebar-link-icon">♧</span>Advanced &amp; shared notes</a>
    </div>
    <div class="sidebar-section">
        <div class="sidebar-heading d-flex justify-content-between align-items-center"><span>MY LABELS</span><button class="tag-add-btn" type="button" data-manage-labels aria-label="Manage labels">+</button></div>
        <div data-label-list></div>
    </div>
    <div class="sidebar-bottom"><a href="{{ route('profile.edit') }}" class="sidebar-link"><span class="sidebar-link-icon">⚙</span>Settings</a></div>
</div>
