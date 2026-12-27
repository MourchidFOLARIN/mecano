@extends('layouts.app')

@section('content')
    <h1>{{ $companyName ?: 'Plateforme de vente de véhicules' }}</h1>
    <p>Le catalogue et les fiches véhicules seront publiés dans les prochaines phases.</p>
@endsection
