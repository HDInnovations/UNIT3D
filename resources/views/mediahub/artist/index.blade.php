@extends('layout.default')

@section('title')
    <title>Artists - {{ config('other.title') }}</title>
@endsection

@section('meta')
    <meta name="description" content="Artists" />
@endsection

@section('breadcrumbs')
    <li class="breadcrumbV2">
        <a href="{{ route('mediahub.index') }}" class="breadcrumb__link">
            {{ __('mediahub.title') }}
        </a>
    </li>
    <li class="breadcrumb--active">Artists</li>
@endsection

@section('page', 'page__artist--index')

@section('content')
    @livewire('discogs-artist-search')
@endsection
