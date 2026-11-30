@extends('layouts.app')

@section('title', 'Iniciar sesión | GreenCycle')

@section('content')

<section>
    <h1>Iniciar sesión</h1>

    <form id="login-form">

        <label for="email">Correo electrónico</label>
        <input type="email" id="email" required>

        <label for="password">Contraseña</label>
        <input type="password" id="password" required>

        <button type="submit" id="login-button">
            Iniciar sesión
        </button>

        <p id="login-message" role="status"></p>

    </form>
</section>

@endsection