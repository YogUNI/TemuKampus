@extends('layouts.panel')

@section('title', __('event.wizard.edit_title', ['title' => $event->title]))
@section('context', __('event.wizard.context'))

@section('content')
    @include('panitia.events.partials.wizard-form', [
        'mode' => 'edit',
        'event' => $event,
    ])
@endsection

