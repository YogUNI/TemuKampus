<?php

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;

it('renders desktop sidebar toggle button and cobalt styling in superadmin panel', function () {
    $superadmin = User::factory()->superadmin()->create();

    $response = $this->actingAs($superadmin)->get('/admin');

    $response->assertOk()
        ->assertSee('toggleSidebar()', false)
        ->assertSee('bg-cobalt-600', false)
        ->assertSee("sidebarOpen ? 'w-[248px]' : 'w-0'", false);
});

it('renders desktop sidebar toggle button and cobalt styling in panitia panel', function () {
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
        ->assertSee("sidebarOpen ? 'w-[248px]' : 'w-0'", false);
});
