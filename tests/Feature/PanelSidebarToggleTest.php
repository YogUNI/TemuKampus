<?php

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;

it('renders desktop sidebar toggle button, sticky non-scrolling layout, and cobalt styling in superadmin panel', function () {
    $superadmin = User::factory()->superadmin()->create();

    $response = $this->actingAs($superadmin)->get('/admin');

    $response->assertOk()
        ->assertSee('toggleSidebar()', false)
        ->assertSee('bg-cobalt-600', false)
        ->assertSee('sticky top-0 h-dvh', false)
        ->assertSee("sidebarOpen ? 'w-[248px]' : 'w-0'", false)
        ->assertSee("sidebarOpen ? 'bg-ink-900 hover:bg-black' : 'bg-cobalt-500 hover:bg-cobalt-600'", false)
        ->assertSee('x-show="!sidebarOpen"', false);
});

it('renders desktop sidebar toggle button, white profile card, and sticky layout in panitia panel', function () {
    $user = User::factory()->umb()->admin()->create();
    $org = Organization::factory()->create();
    OrganizationMember::create([
        'organization_id' => $org->id,
        'user_id' => $user->id,
        'role' => OrganizationRole::Owner,
    ]);

    $response = $this->actingAs($user)->get('/panitia');

    $response->assertOk()
        ->assertSee('toggleSidebar()', false)
        ->assertSee('bg-cobalt-600', false)
        ->assertSee('sticky top-0 h-dvh', false)
        ->assertSee("sidebarOpen ? 'w-[248px]' : 'w-0'", false)
        ->assertSee("sidebarOpen ? 'bg-ink-900 hover:bg-black' : 'bg-cobalt-500 hover:bg-cobalt-600'", false)
        ->assertSee('rounded-[12px] bg-white', false)
        ->assertSee('text-cobalt-600', false)
        ->assertSee('x-show="!sidebarOpen"', false);
});
