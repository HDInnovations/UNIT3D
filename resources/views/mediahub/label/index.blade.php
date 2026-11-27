@extends('layout.default')

@section('title')
    <title>Labels - {{ config('other.title') }}</title>
@endsection

@section('meta')
    <meta name="description" content="Labels" />
@endsection

@section('breadcrumbs')
    <li class="breadcrumbV2">
        <a href="{{ route('mediahub.index') }}" class="breadcrumb__link">
            {{ __('mediahub.title') }}
        </a>
    </li>
    <li class="breadcrumb--active">Labels</li>
@endsection

@section('page', 'page__label--index')

@section('content')
    @livewire('discogs-label-search')
@endsection
