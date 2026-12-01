<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<title>InternLink | Login</title>
<link rel="stylesheet" href="{{ asset('css/internlink.css') }}">
</head>
<body>

<header class="header">
  <div class="logo">InternLink</div>
</header>

<main style="max-width:420px;margin:60px auto;">
  <section class="card">
    <h1 style="margin-bottom:6px">Sign in</h1>
    <p class="muted" style="margin-bottom:20px">Use your InternLink account.</p>

    @if ($errors->any())
      <div class="notice" style="margin-bottom:16px">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="/login">
      @csrf
      <div class="field" style="margin-bottom:14px">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
      </div>
      <div class="field" style="margin-bottom:20px">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required>
      </div>
      <button class="btn btn-primary" type="submit" style="width:100%">Sign in</button>
    </form>
  </section>
</main>

</body>
</html>