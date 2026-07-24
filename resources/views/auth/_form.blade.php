@php
    /** @var string $title */
    /** @var string $action */
    /** @var string|null $subtitle */
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
</head>
<body>
    <main>
        <h1>{{ $title }}</h1>
        @isset($subtitle)
            <p>{{ $subtitle }}</p>
        @endisset

        @if ($errors->any())
            <ul role="alert">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ $action }}">
            @csrf
            <label>
                Email
                <input type="email" name="email" value="{{ old('email') }}" required>
            </label>
            <label>
                Kata Sandi
                <input type="password" name="password" required>
            </label>
            <button type="submit">Masuk</button>
        </form>
    </main>
</body>
</html>
