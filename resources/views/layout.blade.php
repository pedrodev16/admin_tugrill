<!doctype html>
<html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tugrill · Administración</title>
<link rel="stylesheet" href="{{ asset('admin.css') }}">
<script defer src="{{ asset('admin.js') }}"></script>
</head><body>
<header class="admin-header"><a class="admin-brand" href="/admin"><span class="brand-mark">T</span><span><strong>tugrill</strong><small>Administración</small></span></a>
@auth<form method="POST" action="/logout">@csrf<button class="header-action">Cerrar sesión</button></form>@endauth</header>
<main class="admin-main">
@if(session('saved'))<p class="notice" role="status">{{ session('saved') }}</p>@endif
@if($errors->any())<div class="errors" role="alert"><strong>Revisa los datos</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
</main></body></html>
