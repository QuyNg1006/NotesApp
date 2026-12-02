
@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
<div class="container-fluid py-4">

    <div class="mb-4">
        <h2 class="fw-bold">My Profile</h2>
        <p class="text-muted">Manage your personal information and account details.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4" style="max-width: 750px;">
        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">Profile Picture</h5>

            <div class="d-flex align-items-center gap-3 mb-4">

                <div
                    class="rounded-circle overflow-hidden bg-primary text-white
                    d-flex align-items-center justify-content-center fw-bold"
                    style="width: 90px; height: 90px; min-width: 90px;
                    font-size: 32px;"
                >
                    @if ($user->avatar_path)
                        <img
                            id="avatarPreview"
                            src="{{ asset('storage/' . $user->avatar_path) }}"
                            alt="Profile Picture"
                            style="width: 100%; height: 100%; object-fit: cover;"
                        >
                    @else
                        <img
                            id="avatarPreview"
                            src=""
                            alt="Profile Picture Preview"
                            style="width: 100%; height: 100%;
                            object-fit: cover; display: none;"
                        >

                        <span id="avatarInitial">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </span>
                    @endif
                </div>

                <div>
                    <h5 class="mb-1">{{ $user->name }}</h5>
                    <p class="text-muted mb-2">{{ $user->email }}</p>

                    <small class="text-muted">
                        JPG, JPEG, PNG or WEBP. Maximum 2 MB.
                    </small>
                </div>

            </div>

            <!-- Upload Avatar -->
            <form
                method="POST"
                action="{{ route('profile.avatar.update') }}"
                enctype="multipart/form-data"
                class="mb-3"
            >
                @csrf

                <div class="mb-3">
                    <label for="avatar" class="form-label fw-semibold">
                        Choose Profile Picture
                    </label>

                    <input
                        type="file"
                        id="avatar"
                        name="avatar"
                        class="form-control"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    Upload / Change Avatar
                </button>
            </form>

            <!-- Remove Avatar -->
            @if ($user->avatar_path)
                <form
                    method="POST"
                    action="{{ route('profile.avatar.delete') }}"
                    onsubmit="return confirm('Are you sure you want to remove your profile picture?');"
                >
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn btn-outline-danger">
                        Remove Avatar
                    </button>
                </form>
            @endif

        </div>
    </div>

    <!-- Personal Information -->
    <div class="card border-0 shadow-sm" style="max-width: 750px;">
        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">Personal Information</h5>

            <hr>

            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PATCH')

                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold">
                        Full Name
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control"
                        value="{{ old('name', $user->name) }}"
                        maxlength="255"
                        required
                    >
                </div>

                <div class="mb-4">
                    <label for="email" class="form-label fw-semibold">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        value="{{ old('email', $user->email) }}"
                        maxlength="255"
                        required
                    >

                    <small class="text-muted">
                        Changing your email address requires email verification again.
                    </small>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a
                        href="{{ route('dashboard') }}"
                        class="btn btn-light"
                    >
                        Cancel
                    </a>

                    <button type="submit" class="btn btn-primary">
                        Save Changes
                    </button>
                </div>

            </form>

        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const avatarInput = document.getElementById('avatar');
    const avatarPreview = document.getElementById('avatarPreview');
    const avatarInitial = document.getElementById('avatarInitial');

    if (!avatarInput || !avatarPreview) {
        return;
    }

    avatarInput.addEventListener('change', function () {
        const file = this.files[0];

        if (!file) {
            return;
        }

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!allowedTypes.includes(file.type)) {
            alert('Please select a JPG, PNG or WEBP image.');
            this.value = '';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            alert('Image size must not exceed 2 MB.');
            this.value = '';
            return;
        }

        const reader = new FileReader();

        reader.onload = function (event) {
            avatarPreview.src = event.target.result;
            avatarPreview.style.display = 'block';

            if (avatarInitial) {
                avatarInitial.style.display = 'none';
            }
        };

        reader.readAsDataURL(file);
    });
});
</script>
@endpush
