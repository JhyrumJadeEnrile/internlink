<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'InternLink')</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    body {
        font-family: "Montserrat", sans-serif;
        min-height: 100vh;
        margin: 0;
        color: #fff;
        background: linear-gradient(160deg, #0b2a4a 0%, #1e4f7a 100%);
    }
    .auth-card {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 24px;
        backdrop-filter: blur(12px);
        color: #fff;
    }
    .btn-round { border-radius: 999px; }
    .text-white { color: #fff !important; }
    .text-white-50 { color: rgba(255, 255, 255, 0.6) !important; }
    .text-white-70 { color: rgba(255, 255, 255, 0.7) !important; }
    .text-white-75 { color: rgba(255, 255, 255, 0.75) !important; }
    .text-muted { color: rgba(255, 255, 255, 0.6) !important; }
    .auth-brand { letter-spacing: 0.5px; }
    .program-options { display: grid; gap: 8px; max-height: 300px; overflow-y: auto; padding: 12px; border: 1px solid rgba(255,255,255,.25); border-radius: 12px; }
    .program-option { display: flex; align-items: flex-start; gap: 10px; padding: 8px; border-radius: 8px; }
    .program-option:hover { background: rgba(255,255,255,.08); }
    .program-option input { margin-top: 4px; flex: 0 0 auto; }
</style>
</head>
<body>
<div class="container py-4">
    @yield('content')
</div>
</body>
</html>