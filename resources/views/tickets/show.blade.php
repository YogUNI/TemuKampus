@extends('layouts.app')

@section('title', $registration->event->title)

@section('content')
    <div class="mx-auto w-full max-w-[720px] px-4 py-8 sm:px-6 lg:px-8">
        <h1 class="sr-only">{{ __('ticket.detail_heading', ['title' => $registration->event->title]) }}</h1>

        <a href="{{ url('/tiket') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-cobalt-600 hover:text-cobalt-700">
            <x-icon name="arrow-left" :size="16" /> {{ __('ticket.placeholder.back') }}
        </a>

        <div class="mt-4">
            <x-ticket :registration="$registration" />
        </div>

        <div class="mt-4 rounded-card border-[1.5px] border-ink-200 bg-surface p-5">
            <h2 class="font-display text-lg font-semibold text-ink-900">{{ __('ticket.placeholder.title') }}</h2>
            <p class="mt-1.5 text-sm leading-relaxed text-ink-600">{{ __('ticket.placeholder.body') }}</p>
        </div>
    </div>
@endsection
