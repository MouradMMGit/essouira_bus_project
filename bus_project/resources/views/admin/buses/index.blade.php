@extends('layouts.admin')

@section('title', 'Gestion des bus | EssaouiraBus')

@section('content')
<section class="bus-page">
    <div class="bus-heading">
        <h1>Gestion des bus</h1>
        <a class="register-btn" href="{{ route('admin.buses.create') }}">Ajouter un bus</a>
    </div>

    @if (session('success'))
        <p class="auth-notice" role="status">{{ session('success') }}</p>
    @endif

    <div class="bus-panel">
        <table class="bus-table" aria-label="Liste des bus">
            <thead>
                <tr>
                    <th scope="col">Immatriculation</th>
                    <th scope="col">Catégorie</th>
                    <th scope="col">Capacité</th>
                    <th scope="col">Voyages programmés</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($buses as $bus)
                    <tr>
                        <th scope="row">{{ $bus->immatriculation }}</th>
                        <td>{{ $bus->categorie }}</td>
                        <td>{{ $bus->capacite }}</td>
                        <td>{{ $bus->voyages_count }}</td>
                        <td>
                            <a class="auth-link" href="{{ route('admin.buses.edit', $bus) }}">Modifier</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="bus-empty" colspan="5">Aucun bus enregistré pour le moment.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
