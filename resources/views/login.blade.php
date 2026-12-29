@extends('layout')
@section('content')
<section class="panel login-panel"><span class="eyelabel">Tugrill</span><h1>Acceso al panel</h1><form method="POST" action="/login">@csrf
<label>Correo<input type="email" name="email" required autocomplete="username" value="{{ old('email') }}"></label>
<label>Contraseña<input type="password" name="password" required autocomplete="current-password"></label>
<button>Entrar</button></form></section>
@endsection
