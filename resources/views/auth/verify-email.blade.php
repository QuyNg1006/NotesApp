
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify Email - NotesApp</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="card shadow-sm border-0 mx-auto" style="max-width: 500px">
        <div class="card-body p-4 text-center">

            <h2 class="mb-3">Verify Your Email</h2>

            <p class="text-muted">
                Before continuing, please verify your email address.
                We have sent a verification link to:
            </p>

            <strong>{{ auth()->user()->email }}</strong>

            @if (session('status'))
                <div class="alert alert-success mt-3">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger mt-3">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST"
                  action="{{ route('verification.send') }}"
                  class="mt-4">
                @csrf

                <button class="btn btn-primary w-100">
                    Resend Verification Email
                </button>
            </form>

            <form method="POST"
                  action="{{ route('logout') }}"
                  class="mt-3">
                @csrf

                <button class="btn btn-outline-secondary w-100">
                    Sign Out
                </button>
            </form>

        </div>
    </div>
</div>
</body>
</html>
