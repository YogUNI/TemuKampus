@extends('layouts.panel')

@section('title', __('event.wizard.title'))
@section('context', __('event.wizard.context'))

@section('content')
    <div class="mx-auto w-full max-w-[720px]">
        <x-empty-state
            :title="__('event.no_organization.title')"
            :body="__('event.no_organization.body')"
        >
            <x-slot:action>
                <x-button href="{{ url('/ajukan-penyelenggara') }}" size="sm">
                    {{ __('event.no_organization.action') }}
                </x-button>
            </x-slot:action>
        </x-empty-state>
    </div>
@endsection
