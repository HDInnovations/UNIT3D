@extends('layout.with-main')

@section('title')
    <title>{{ $user->username }} {{ __('user.active') }} - {{ config('other.title') }}</title>
@endsection

@section('breadcrumbs')
    <li class="breadcrumbV2">
        <a href="{{ route('users.show', ['user' => $user]) }}" class="breadcrumb__link">
            {{ $user->username }}
        </a>
    </li>
    <li class="breadcrumb--active">
        {{ __('user.active-torrents') }}
    </li>
@endsection

@section('page', 'page__user-peers--index')

@section('nav-tabs')
    @include('user.buttons.user')
@endsection

@section('page', 'page__user-peer--index')

@section('main')
    @livewire('user-active', ['userId' => $user->id])
    <x-user.transfer-statistics :title="__('user.statistics')" :stats="$history" />
@endsection
