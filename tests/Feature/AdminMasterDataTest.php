<?php

use App\Models\Category;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\StudyProgram;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

it('denies guests, regular users, and panitia from accessing master data', function () {
    $routes = [
        '/admin/master/fakultas',
        '/admin/master/prodi',
        '/admin/master/kategori',
    ];

    foreach ($routes as $route) {
        $this->get($route)->assertRedirect('/login');
    }

    $user = User::factory()->umb()->create();
    foreach ($routes as $route) {
        $this->actingAs($user)->get($route)->assertForbidden();
    }

    $panitia = User::factory()->umb()->admin()->create();
    foreach ($routes as $route) {
        $this->actingAs($panitia)->get($route)->assertForbidden();
    }
});

it('renders faculty master data index with search', function () {
    $superadmin = User::factory()->superadmin()->create();

    $facultyFasilkom = Faculty::factory()->create([
        'code' => 'FASILKOM',
        'name' => 'Fakultas Ilmu Komputer',
    ]);
    $facultyTeknik = Faculty::factory()->create([
        'code' => 'FT',
        'name' => 'Fakultas Teknik',
    ]);

    $response = $this->actingAs($superadmin)->get('/admin/master/fakultas');

    $response->assertOk()
        ->assertSee('Master Data Fakultas')
        ->assertSee('Universitas Mercu Buana')
        ->assertSee('Fakultas Ilmu Komputer')
        ->assertSee('FASILKOM')
        ->assertSee('Fakultas Teknik')
        ->assertSee('FT');

    // Search filter
    $searchResponse = $this->actingAs($superadmin)->get('/admin/master/fakultas?q=FASILKOM');
    $searchResponse->assertOk()
        ->assertSee('Fakultas Ilmu Komputer')
        ->assertDontSee('Fakultas Teknik');
});

it('allows superadmin to create a faculty and records moderation log', function () {
    $superadmin = User::factory()->superadmin()->create();

    $response = $this->actingAs($superadmin)->post('/admin/master/fakultas', [
        'code' => 'feb',
        'name' => 'Fakultas Ekonomi dan Bisnis',
    ]);

    $response->assertRedirect('/admin/master/fakultas')
        ->assertSessionHas('status');

    $this->assertDatabaseHas('faculties', [
        'code' => 'FEB',
        'name' => 'Fakultas Ekonomi dan Bisnis',
    ]);

    $faculty = Faculty::where('code', 'FEB')->first();
    $this->assertNotNull($faculty);

    $this->assertDatabaseHas('moderation_logs', [
        'actor_id' => $superadmin->id,
        'action' => 'faculty.create',
        'target_type' => 'faculty',
        'target_id' => $faculty->id,
    ]);
});

it('validates faculty creation rules', function () {
    $superadmin = User::factory()->superadmin()->create();
    Faculty::factory()->create(['code' => 'FASILKOM', 'name' => 'Fakultas Ilmu Komputer']);

    $response = $this->actingAs($superadmin)->post('/admin/master/fakultas', [
        'code' => 'FASILKOM',
        'name' => '',
    ]);

    $response->assertSessionHasErrors(['code', 'name']);
});

it('allows superadmin to update a faculty and records moderation log', function () {
    $superadmin = User::factory()->superadmin()->create();
    $faculty = Faculty::factory()->create(['code' => 'FASILKOM', 'name' => 'Fakultas Ilmu Komputer']);

    $response = $this->actingAs($superadmin)->put("/admin/master/fakultas/{$faculty->id}", [
        'code' => 'fasilkom-baru',
        'name' => 'Fakultas Ilmu Komputer UMB',
    ]);

    $response->assertRedirect('/admin/master/fakultas')
        ->assertSessionHas('status');

    $this->assertDatabaseHas('faculties', [
        'id' => $faculty->id,
        'code' => 'FASILKOM-BARU',
        'name' => 'Fakultas Ilmu Komputer UMB',
    ]);

    $this->assertDatabaseHas('moderation_logs', [
        'actor_id' => $superadmin->id,
        'action' => 'faculty.update',
        'target_type' => 'faculty',
        'target_id' => $faculty->id,
    ]);
});

it('rejects faculty deletion if study programs or organizations exist', function () {
    $superadmin = User::factory()->superadmin()->create();
    $facultyWithProdi = Faculty::factory()->create(['code' => 'FT', 'name' => 'Fakultas Teknik']);
    StudyProgram::factory()->create(['faculty_id' => $facultyWithProdi->id]);

    $response = $this->actingAs($superadmin)->delete("/admin/master/fakultas/{$facultyWithProdi->id}");

    $response->assertSessionHasErrors(['faculty']);
    $this->assertDatabaseHas('faculties', ['id' => $facultyWithProdi->id]);

    $facultyWithOrg = Faculty::factory()->create(['code' => 'FDSK', 'name' => 'Fakultas Desain']);
    Organization::factory()->create(['faculty_id' => $facultyWithOrg->id]);

    $response2 = $this->actingAs($superadmin)->delete("/admin/master/fakultas/{$facultyWithOrg->id}");

    $response2->assertSessionHasErrors(['faculty']);
    $this->assertDatabaseHas('faculties', ['id' => $facultyWithOrg->id]);
});

it('allows faculty deletion when no relations exist', function () {
    $superadmin = User::factory()->superadmin()->create();
    $faculty = Faculty::factory()->create(['code' => 'EMPTY', 'name' => 'Fakultas Kosong']);

    $response = $this->actingAs($superadmin)->delete("/admin/master/fakultas/{$faculty->id}");

    $response->assertRedirect('/admin/master/fakultas')
        ->assertSessionHas('status');

    $this->assertDatabaseMissing('faculties', ['id' => $faculty->id]);

    $this->assertDatabaseHas('moderation_logs', [
        'actor_id' => $superadmin->id,
        'action' => 'faculty.delete',
        'target_type' => 'faculty',
        'target_id' => $faculty->id,
    ]);
});

it('renders study program master data index with faculty filter and search', function () {
    $superadmin = User::factory()->superadmin()->create();

    $facultyFasilkom = Faculty::factory()->create(['name' => 'Fakultas Ilmu Komputer', 'code' => 'FASILKOM']);
    $facultyTeknik = Faculty::factory()->create(['name' => 'Fakultas Teknik', 'code' => 'FT']);

    $prodiTI = StudyProgram::factory()->create([
        'faculty_id' => $facultyFasilkom->id,
        'code' => '415',
        'name' => 'Teknik Informatika',
    ]);
    $prodiTE = StudyProgram::factory()->create([
        'faculty_id' => $facultyTeknik->id,
        'code' => '411',
        'name' => 'Teknik Elektro',
    ]);

    $response = $this->actingAs($superadmin)->get('/admin/master/prodi');

    $response->assertOk()
        ->assertSee('Program Studi')
        ->assertSee('Teknik Informatika')
        ->assertSee('415')
        ->assertSee('Teknik Elektro')
        ->assertSee('411');

    // Faculty filter
    $filteredResponse = $this->actingAs($superadmin)->get("/admin/master/prodi?faculty_id={$facultyFasilkom->id}");
    $filteredResponse->assertOk()
        ->assertSee('Teknik Informatika')
        ->assertDontSee('Teknik Elektro');
});

it('allows superadmin to create a study program and records moderation log', function () {
    $superadmin = User::factory()->superadmin()->create();
    $faculty = Faculty::factory()->create(['code' => 'FASILKOM', 'name' => 'Fakultas Ilmu Komputer']);

    $response = $this->actingAs($superadmin)->post('/admin/master/prodi', [
        'faculty_id' => $faculty->id,
        'code' => '418',
        'name' => 'Sistem Informasi',
        'degree_level' => 'S1',
        'is_active' => '1',
    ]);

    $response->assertRedirect('/admin/master/prodi')
        ->assertSessionHas('status');

    $this->assertDatabaseHas('study_programs', [
        'faculty_id' => $faculty->id,
        'code' => '418',
        'name' => 'Sistem Informasi',
        'is_active' => true,
    ]);

    $prodi = StudyProgram::where('code', '418')->first();
    $this->assertNotNull($prodi);

    $this->assertDatabaseHas('moderation_logs', [
        'actor_id' => $superadmin->id,
        'action' => 'study_program.create',
        'target_type' => 'study_program',
        'target_id' => $prodi->id,
    ]);
});

it('validates study program creation rules including 3-digit regex', function () {
    $superadmin = User::factory()->superadmin()->create();

    // Invalid code regex (must be 3 digits)
    $response = $this->actingAs($superadmin)->post('/admin/master/prodi', [
        'faculty_id' => 99999,
        'code' => 'ABCD',
        'name' => '',
    ]);

    $response->assertSessionHasErrors(['faculty_id', 'code', 'name']);
});

it('rejects changing study program code if used in registered student NIM', function () {
    $superadmin = User::factory()->superadmin()->create();
    $faculty = Faculty::factory()->create(['code' => 'FASILKOM']);
    $prodi = StudyProgram::factory()->create([
        'faculty_id' => $faculty->id,
        'code' => '415',
        'name' => 'Teknik Informatika',
    ]);

    // Create user with NIM starting with 415
    User::factory()->umb()->create([
        'nim' => '41522010001',
        'study_program_id' => $prodi->id,
    ]);

    $response = $this->actingAs($superadmin)->put("/admin/master/prodi/{$prodi->id}", [
        'faculty_id' => $faculty->id,
        'code' => '499', // Try to change code
        'name' => 'Teknik Informatika Baru',
        'degree_level' => 'S1',
        'is_active' => '1',
    ]);

    $response->assertSessionHasErrors(['code']);
    $this->assertDatabaseHas('study_programs', [
        'id' => $prodi->id,
        'code' => '415',
    ]);
});

it('allows changing study program code if not used in student NIM', function () {
    $superadmin = User::factory()->superadmin()->create();
    $faculty = Faculty::factory()->create(['code' => 'FASILKOM']);
    $prodi = StudyProgram::factory()->create([
        'faculty_id' => $faculty->id,
        'code' => '415',
        'name' => 'Teknik Informatika',
    ]);

    $response = $this->actingAs($superadmin)->put("/admin/master/prodi/{$prodi->id}", [
        'faculty_id' => $faculty->id,
        'code' => '499',
        'name' => 'Teknik Informatika Baru',
        'degree_level' => 'S1',
        'is_active' => '1',
    ]);

    $response->assertRedirect('/admin/master/prodi')
        ->assertSessionHas('status');

    $this->assertDatabaseHas('study_programs', [
        'id' => $prodi->id,
        'code' => '499',
        'name' => 'Teknik Informatika Baru',
    ]);
});

it('rejects study program deletion if users, organizations, or events exist', function () {
    $superadmin = User::factory()->superadmin()->create();
    $faculty = Faculty::factory()->create();

    // 1. Has users
    $prodiUser = StudyProgram::factory()->create(['faculty_id' => $faculty->id]);
    User::factory()->umb()->create(['study_program_id' => $prodiUser->id]);
    $this->actingAs($superadmin)->delete("/admin/master/prodi/{$prodiUser->id}")
        ->assertSessionHasErrors(['study_program']);

    // 2. Has organizations
    $prodiOrg = StudyProgram::factory()->create(['faculty_id' => $faculty->id]);
    Organization::factory()->create(['study_program_id' => $prodiOrg->id]);
    $this->actingAs($superadmin)->delete("/admin/master/prodi/{$prodiOrg->id}")
        ->assertSessionHasErrors(['study_program']);

    // 3. Has events (via event_study_programs pivot)
    $prodiEvent = StudyProgram::factory()->create(['faculty_id' => $faculty->id]);
    $event = Event::factory()->create();
    $prodiEvent->events()->attach($event->id);
    $this->actingAs($superadmin)->delete("/admin/master/prodi/{$prodiEvent->id}")
        ->assertSessionHasErrors(['study_program']);
});

it('allows study program deletion when no relations exist', function () {
    $superadmin = User::factory()->superadmin()->create();
    $faculty = Faculty::factory()->create();
    $prodi = StudyProgram::factory()->create(['faculty_id' => $faculty->id]);

    $response = $this->actingAs($superadmin)->delete("/admin/master/prodi/{$prodi->id}");

    $response->assertRedirect('/admin/master/prodi')
        ->assertSessionHas('status');

    $this->assertDatabaseMissing('study_programs', ['id' => $prodi->id]);

    $this->assertDatabaseHas('moderation_logs', [
        'actor_id' => $superadmin->id,
        'action' => 'study_program.delete',
        'target_type' => 'study_program',
        'target_id' => $prodi->id,
    ]);
});

it('renders category master data index with search', function () {
    $superadmin = User::factory()->superadmin()->create();

    Category::factory()->create(['name' => 'Seminar Teknologi', 'slug' => 'seminar-teknologi']);
    Category::factory()->create(['name' => 'Workshop Musik', 'slug' => 'workshop-musik']);

    $response = $this->actingAs($superadmin)->get('/admin/master/kategori');

    $response->assertOk()
        ->assertSee('Kategori Acara')
        ->assertSee('Seminar Teknologi')
        ->assertSee('seminar-teknologi')
        ->assertSee('Workshop Musik')
        ->assertSee('workshop-musik');

    // Search
    $searchResponse = $this->actingAs($superadmin)->get('/admin/master/kategori?q=Seminar');
    $searchResponse->assertOk()
        ->assertSee('Seminar Teknologi')
        ->assertDontSee('Workshop Musik');
});

it('allows superadmin to create category with auto-generated unique slug and moderation log', function () {
    $superadmin = User::factory()->superadmin()->create();
    Category::factory()->create(['name' => 'Lomba Desain', 'slug' => 'lomba-desain']);

    // Creating another category with same name generates slug suffix
    $response = $this->actingAs($superadmin)->post('/admin/master/kategori', [
        'name' => 'Lomba Desain',
        'sort_order' => 5,
    ]);

    $response->assertRedirect('/admin/master/kategori')
        ->assertSessionHas('status');

    $this->assertDatabaseHas('categories', [
        'name' => 'Lomba Desain',
        'slug' => 'lomba-desain-2',
        'sort_order' => 5,
    ]);

    $category = Category::where('slug', 'lomba-desain-2')->first();
    $this->assertNotNull($category);

    $this->assertDatabaseHas('moderation_logs', [
        'actor_id' => $superadmin->id,
        'action' => 'category.create',
        'target_type' => 'category',
        'target_id' => $category->id,
    ]);
});

it('allows superadmin to update category and regenerates slug on name change', function () {
    $superadmin = User::factory()->superadmin()->create();
    $category = Category::factory()->create(['name' => 'Webinar', 'slug' => 'webinar', 'sort_order' => 1]);

    $response = $this->actingAs($superadmin)->put("/admin/master/kategori/{$category->id}", [
        'name' => 'Webinar Nasional',
        'sort_order' => 10,
    ]);

    $response->assertRedirect('/admin/master/kategori')
        ->assertSessionHas('status');

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => 'Webinar Nasional',
        'slug' => 'webinar-nasional',
        'sort_order' => 10,
    ]);

    $this->assertDatabaseHas('moderation_logs', [
        'actor_id' => $superadmin->id,
        'action' => 'category.update',
        'target_type' => 'category',
        'target_id' => $category->id,
    ]);
});

it('rejects category deletion if events exist', function () {
    $superadmin = User::factory()->superadmin()->create();
    $category = Category::factory()->create(['name' => 'Kategori Populer']);
    Event::factory()->create(['category_id' => $category->id]);

    $response = $this->actingAs($superadmin)->delete("/admin/master/kategori/{$category->id}");

    $response->assertSessionHasErrors(['category']);
    $this->assertDatabaseHas('categories', ['id' => $category->id]);
});

it('allows category deletion when no events exist', function () {
    $superadmin = User::factory()->superadmin()->create();
    $category = Category::factory()->create(['name' => 'Kategori Sepi']);

    $response = $this->actingAs($superadmin)->delete("/admin/master/kategori/{$category->id}");

    $response->assertRedirect('/admin/master/kategori')
        ->assertSessionHas('status');

    $this->assertDatabaseMissing('categories', ['id' => $category->id]);

    $this->assertDatabaseHas('moderation_logs', [
        'actor_id' => $superadmin->id,
        'action' => 'category.delete',
        'target_type' => 'category',
        'target_id' => $category->id,
    ]);
});
