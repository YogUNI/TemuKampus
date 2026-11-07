@extends('layouts.panel')

@section('title', __('organization.members.heading'))

@section('content')
    <div class="mx-auto w-full max-w-[980px]">

        {{-- Header Halaman --}}
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-ink-600">
                    <a href="{{ route('organizer.organization.edit', $organization) }}" class="font-semibold text-cobalt-600 hover:text-cobalt-700">
                        {{ $organization->name }}
                    </a>
                </p>
                <h1 class="mt-0.5 font-display text-3xl font-extrabold tracking-tight text-ink-900">
                    {{ __('organization.members.heading') }}
                </h1>
                <p class="mt-1 max-w-[52ch] text-sm leading-relaxed text-ink-600">
                    {{ __('organization.members.subtitle') }}
                </p>
            </div>
        </div>

        {{-- Flash Messages --}}
        @if (session('status') || session('success'))
            <div role="status" class="mb-6 flex items-start gap-3 rounded-control border-[1.5px] border-mint-500 bg-mint-50 p-4 text-sm text-mint-900 shadow-sticker">
                <x-icon name="check" :size="18" class="mt-0.5 shrink-0 text-mint-700" />
                <p class="font-medium">{{ session('status') ?? session('success') }}</p>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="mb-6 flex items-start gap-3 rounded-control border-[1.5px] border-danger-500 bg-danger-50 p-4 text-sm text-danger-900 shadow-sticker">
                <x-icon name="circle-x" :size="18" class="mt-0.5 shrink-0 text-danger-700" />
                <p class="font-medium">{{ session('error') }}</p>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-start">

            {{-- Daftar anggota --}}
            <section class="rounded-[20px] border-[1.5px] border-ink-200 bg-surface p-5 sm:p-6" aria-labelledby="judul-anggota">
                <h2 id="judul-anggota" class="sr-only">{{ __('organization.members.heading') }}</h2>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[480px] text-left">
                        <thead>
                            <tr class="border-b-[1.5px] border-ink-200 text-xs font-bold uppercase tracking-wide text-ink-400">
                                <th class="pb-2.5 pr-4">{{ __('organization.members.table_head_member') }}</th>
                                <th class="pb-2.5 pr-4">{{ __('organization.members.table_head_role') }}</th>
                                <th class="pb-2.5 pr-4">{{ __('organization.members.table_head_since') }}</th>
                                <th class="pb-2.5 text-right"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-100">
                            @forelse ($members as $member)
                                <tr>
                                    <td class="py-3 pr-4">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-ink-900 font-display text-xs font-bold text-white">
                                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($member->user->name, 0, 1)) }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-bold text-ink-900">{{ $member->user->name }}</p>
                                                <p class="truncate text-xs text-ink-500">{{ $member->user->email }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <span class="inline-flex items-center gap-1.5 rounded-chip border-[1.5px] px-2.5 py-1 text-xs font-bold {{ $member->role === \App\Enums\OrganizationRole::Owner ? 'border-ink-900 bg-ink-900 text-white' : 'border-cobalt-500 bg-cobalt-50 text-cobalt-700' }}">
                                            @if ($member->role === \App\Enums\OrganizationRole::Owner)
                                                <x-icon name="shield-check" :size="12" />
                                                {{ __('organization.members.owner_label') }}
                                            @else
                                                <x-icon name="user" :size="12" />
                                                {{ __('organization.members.staff_label') }}
                                            @endif
                                        </span>
                                    </td>
                                    <td class="py-3 pr-4 text-xs text-ink-500">
                                        {{ $member->created_at->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="py-3 text-right">
                                        @if ($member->role !== \App\Enums\OrganizationRole::Owner)
                                            <form
                                                method="POST"
                                                action="{{ route('organizer.organization.members.destroy', [$organization, $member->user]) }}"
                                                onsubmit="return confirm('{{ __('organization.members.remove_confirm') }}');"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-9 items-center gap-1 rounded-[9px] border-[1.5px] border-danger-300 bg-danger-50 px-2.5 text-xs font-semibold text-danger-700 transition hover:border-danger-500 hover:bg-danger-100"
                                                >
                                                    <x-icon name="trash" :size="13" />
                                                    {{ __('organization.members.remove') }}
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-10 text-center text-sm text-ink-500">
                                        {{ __('organization.members.empty') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Undang staf --}}
            <aside class="rounded-[20px] border-[1.5px] border-ink-200 bg-surface p-5 sm:p-6" aria-labelledby="judul-undang">
                <h2 id="judul-undang" class="font-display text-lg font-extrabold tracking-tight text-ink-900">
                    {{ __('organization.members.add_title') }}
                </h2>
                <p class="mt-1 text-[13px] leading-relaxed text-ink-500">
                    {{ __('organization.members.add_hint') }}
                </p>

                <form
                    method="POST"
                    action="{{ route('organizer.organization.members.store', $organization) }}"
                    class="mt-4 space-y-3"
                >
                    @csrf

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-semibold text-ink-900">
                            {{ __('organization.members.email_label') }}
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            required
                            maxlength="255"
                            placeholder="{{ __('organization.members.email_placeholder') }}"
                            class="block h-[46px] w-full rounded-[12px] border-[1.5px] border-ink-900 bg-surface px-4 text-sm text-ink-900 placeholder:text-ink-400 transition hover:border-ink-500 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500 {{ $errors->first('email') ? 'border-danger-500' : '' }}"
                        >
                        @error('email')
                            <p class="mt-1.5 text-xs text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="inline-flex h-[46px] w-full items-center justify-center gap-1.5 rounded-[12px] bg-cobalt-500 px-4 text-sm font-bold text-white transition hover:bg-cobalt-600"
                    >
                        <x-icon name="user-plus" :size="16" />
                        {{ __('organization.members.add_button') }}
                    </button>
                </form>

                @error('member')
                    <p class="mt-3 rounded-[10px] border-[1.5px] border-danger-300 bg-danger-50 p-2.5 text-xs text-danger-700">{{ $message }}</p>
                @enderror
            </aside>
        </div>
    </div>
@endsection