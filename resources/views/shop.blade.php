@extends('layouts.app')

@section('title', 'Tienda | GreenCycle')

@section('content')

<section data-page="shop">

    <h1>Tienda GreenCycle</h1>

    <a href="{{ route('inventory') }}">Ver mi inventario</a>

    <p>Comprá artículos para mejorar tus árboles.</p>

    <p>Monedas disponibles:
        <strong id="coin-balance">—</strong>
    </p>

    <p id="feedback" role="status" aria-live="polite"></p>

    <ul id="items" class="grid">
        <li>Cargando productos...</li>
    </ul>

</section>

@endsection