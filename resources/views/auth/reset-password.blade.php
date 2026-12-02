
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password - NotesApp</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="card shadow-sm border-0 mx-auto" style="max-width: 450px">
        <div class="card-body p-4">

            <h2 class="text-center mb-2">Reset Password</h2>

            <p class="text-center text-muted mb-4">
                Enter your new password below.
            </p>

            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.store') }}">
                @csrf

                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <div class="mb-3">
                    <label class="form-label">Email Address</label>

                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        value="{{ old('email', $request->email) }}"
                        required
                        autofocus
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">New Password</label>

                    <input
                        type="password"
                        name="password"
                        class="form-control"
                        required
                        autocomplete="new-password"
                    >
                </div>

                <div class="mb-4">
                    <label class="form-label">Confirm New Password</label>

                    <input
                        type="password"
                        name="password_confirmation"
                        class="form-control"
                        required
                        autocomplete="new-password"
                    >
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    Reset Password
                </button>
            </form>

            <p class="text-center mt-4 mb-0">
                <a href="{{ route('login') }}">Back to Login</a>
            </p>

        </div>
    </div>
</div>

</body>
</html>
