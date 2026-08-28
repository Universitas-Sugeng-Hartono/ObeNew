<!DOCTYPE html>
<html>

<head>
    <title>Login ke SIAKAD</title>
</head>

<body>
    <h2>Login ke SIAKAD</h2>

    @if(session('success'))
    <p style="color: green;">{{ session('success') }}</p>
    @endif

    @if(session('error'))
    <p style="color: red;">{{ session('error') }}</p>
    @endif

    <form method="POST" action="{{ route('siakad.login') }}">
        @csrf
        <div>
            <label>Email:</label>
            <input type="email" name="email" value="{{ old('email', 'akademik@sugenghartono.ac.id') }}" required>
        </div>
        <div>
            <label>Password:</label>
            <input type="password" name="password" value="321" required>
        </div>
        <button type="submit">Login</button>
    </form>
</body>

</html>