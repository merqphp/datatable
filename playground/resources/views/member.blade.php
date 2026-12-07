<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $user->name }}</title></head>
<body><main>
    <h1>{{ $user->name }}</h1>
    <p>{{ $user->email }}</p><p>{{ $user->team }}</p>
    <a href="{{ route('users.index', compact('frontend', 'source')) }}">Users</a>
</main></body></html>
