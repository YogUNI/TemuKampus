@php
    $userOrgs = $user ? $user->organizations()->where('organizations.status', \App\Enums\OrganizationStatus::Active)->orderBy('organizations.name')->get() : collect();
    $activeOrg = $user?->activeOrganization();
    $idPrefix = $idPrefix ?? 'desktop';
@endphp

@if ($userOrgs->count() > 1)
    <div class="mt-3 px-2">
        <form method="post" action="{{ route('organizer.switch') }}">
            @csrf
            <label for="org-switcher-{{ $idPrefix }}" class="block mb-1 text-[11px] font-semibold uppercase tracking-wider text-ink-500">
                Organisasi Aktif
            </label>
            <div class="relative">
                <select
                    id="org-switcher-{{ $idPrefix }}"
                    name="organization_id"
                    onchange="this.form.submit()"
                    class="block w-full min-h-11 appearance-none rounded-control border-[1.5px] border-ink-200 bg-surface py-2 pl-3 pr-8 text-xs font-semibold text-ink-900 shadow-xs transition-colors hover:border-cobalt-500 focus:border-cobalt-500 focus:outline-none focus:ring-2 focus:ring-cobalt-500/20"
                >
                    @foreach ($userOrgs as $org)
                        @php
                            $roleLabel = ($org->pivot->role === 'owner' || $org->pivot->role === \App\Enums\OrganizationRole::Owner) ? 'Owner' : 'Staff';
                        @endphp
                        <option value="{{ $org->id }}" @selected($activeOrg && $activeOrg->id === $org->id)>
                            {{ $org->name }} ({{ $roleLabel }})
                        </option>
                    @endforeach
                </select>
                <span class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-ink-400">
                    <x-icon name="chevron-down" :size="14" />
                </span>
            </div>
        </form>
    </div>
@elseif ($activeOrg)
    <div class="mt-3 px-2">
        <p class="mb-1 text-[11px] font-semibold uppercase tracking-wider text-ink-500">
            Organisasi
        </p>
        <div class="flex items-center gap-2 rounded-control border border-ink-200 bg-surface px-3 py-2 text-xs">
            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-chip bg-cobalt-100 font-display text-[10px] font-bold text-cobalt-700">
                {{ $activeOrg->initials() }}
            </span>
            <span class="truncate font-semibold text-ink-900" title="{{ $activeOrg->name }}">{{ $activeOrg->name }}</span>
        </div>
    </div>
@endif

