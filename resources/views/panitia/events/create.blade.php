@extends('layouts.panel')

@section('title', __('event.wizard.title'))
@section('context', __('event.wizard.context'))

@section('content')
    @include('panitia.events.partials.wizard-form', [
        'mode' => 'create',
        'event' => null,
    ])
@endsection
