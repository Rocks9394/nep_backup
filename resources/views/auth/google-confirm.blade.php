<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Confirm Registration - GoForFit</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container min-vh-100 d-flex align-items-center justify-content-center">

    <div class="card shadow-sm border-0 p-4"
         style="max-width: 450px; width: 100%;">

        <div class="text-center mb-4">

            <h3>Welcome to GoForFit!</h3>

            <p class="text-muted">
                Your Google account is not registered with us.
            </p>

        </div>

        <div class="text-center mb-4">

            <h5>{{ $googleUser['name'] }}</h5>

            <p class="text-muted mb-0">
                {{ $googleUser['email'] }}
            </p>

        </div>

        @if(session('status') === 'error')
            <div class="alert alert-danger">
                {{ session('msg') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('google.register') }}" method="POST">

            @csrf

            <div class="mb-4">

                <label for="role_id" class="form-label fw-semibold">
                    Select Account Type
                </label>

                <select name="role_id"
                        id="role_id"
                        class="form-select"
                        required>

                    <option value="">Choose Account Type</option>

                    <option value="3" {{ old('role_id') == 3 ? 'selected' : '' }}>
                        Trainer
                    </option>

                    <option value="10" {{ old('role_id') == 10 ? 'selected' : '' }}>
                        Parent / Guest
                    </option>

                </select>

            </div>

            <button type="submit" class="btn btn-primary w-100 mb-2">
                Create My Account
            </button>

        </form>

        <a href="{{ route('login') }}"
           class="btn btn-outline-secondary w-100">
            Cancel
        </a>

    </div>

</div>

</body>
</html>