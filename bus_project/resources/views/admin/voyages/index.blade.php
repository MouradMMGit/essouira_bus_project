@extends('layouts.admin')

@section('title', 'Liste des voyages | EssaouiraBus')

@section('content')
<section class="bus-page">
    <div class="bus-heading">
        <h1>Liste des voyages</h1>
        <div class="bus-actions">
            <a class="auth-link" href="{{ route('admin.buses.index') }}">Gestion des bus</a>
            <a class="register-btn" href="{{ route('voyages.create') }}">Ajouter un voyage</a>
        </div>
    </div>

    <div class="bus-panel">
        <table class="bus-table" aria-label="Liste des voyages">
            <thead>
                <tr>
                    <th scope="col">Trajet</th>
                    <th scope="col">Départ</th>
                    <th scope="col">Bus</th>
                    <th scope="col">Prix</th>
                    <th scope="col">Statut</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($voyages as $voyage)
                    <tr>
                        <th scope="row">{{ $voyage->trajet->ville_depart }} → {{ $voyage->trajet->destination }}</th>
                        <td>{{ $voyage->date_depart->timezone('Africa/Casablanca')->format('d/m/Y H:i') }}</td>
                        <td>{{ $voyage->bus->immatriculation }}</td>
                        <td>{{ number_format($voyage->prix, 2, ',', ' ') }} DH</td>
                        <td>{{ $voyage::STATUTS[$voyage->statut] ?? $voyage->statut }}</td>
                        <td>
                            <div class="bus-actions">
                                <a class="auth-link" href="{{ route('voyages.show', $voyage) }}">Détails</a>
                                <a class="auth-link" href="{{ route('voyages.edit', $voyage) }}">Modifier</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="bus-empty" colspan="6">Aucun voyage enregistré pour le moment.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
