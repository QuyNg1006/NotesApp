
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - NotesApp</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">
<script>
    try {
        const old = sessionStorage.getItem('notes-user');
        if (old) {
            sessionStorage.removeItem('notes-user');
            localStorage.setItem('notes-logout', old + ':' + Date.now());
            const request = indexedDB.open('notesapp-hung', 1);
            request.onupgradeneeded = () => request.result.createObjectStore('workspaces');
            request.onsuccess = () => { const db = request.result; const tx = db.transaction('workspaces', 'readwrite'); tx.objectStore('workspaces').delete(old); tx.oncomplete = () => db.close(); };
        }
    } catch (_) {}
</script>
<div class="container py-5">
    <div class="card shadow-sm border-0 mx-auto" style="max-width: 450px">
        <div class="card-body p-4">
            <h2 class="text-center mb-2">Welcome Back</h2>
            <p class="text-center text-muted mb-4">Sign in to NotesApp</p>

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

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input class="form-control" type="email" name="email"
                        value="{{ old('email') }}" required autofocus>
                </div>

                <div class="mb-3">
    <label class="form-label">Password</label>

    <input class="form-control" type="password"
        name="password" required>

    <div class="text-end mt-2">
        <a href="{{ route('password.request') }}"
           class="text-decoration-none small">
            Forgot Password?
        </a>
    </div>
</div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox"
                        name="remember" value="1" id="remember">
                    <label class="form-check-label" for="remember">
                        Remember me
                    </label>
                </div>

                <button class="btn btn-primary w-100">
                    Sign In
                </button>
            </form>

            <p class="text-center mt-4 mb-0">
                Don't have an account?
                <a href="{{ route('register') }}">Register</a>
            </p>
        </div>
    </div>
</div>
</body>
</html>
