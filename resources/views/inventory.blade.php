@extends('layouts.app')

@section('title', 'Inventario | GreenCycle')

@section('content')

<section data-page="inventory">

    <h1>Mi inventario</h1>

    <p>Utilizá tus artículos para mejorar tus árboles.</p>

    <label for="tree-select">Seleccioná un árbol:</label>

    <select id="tree-select">
        <option value="">Seleccionar árbol</option>
    </select>

    <p id="feedback" role="status" aria-live="polite"></p>

    <ul id="inventory" class="grid">
        <li>Cargando inventario...</li>
    </ul>

    <a href="{{ route('shop') }}">Ir a la tienda</a>

</section>

@endsection