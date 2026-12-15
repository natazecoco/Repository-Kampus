<?php

namespace Tests\Feature\BlackBox;

use App\Filament\Resources\Containers\Pages\CreateContainer;
use App\Filament\Resources\Containers\Pages\EditContainer;
use App\Filament\Resources\Containers\Pages\ListContainers;
use Filament\Actions\DeleteAction;
use App\Filament\Resources\Topics\Pages\CreateTopic;
use App\Filament\Resources\Topics\Pages\EditTopic;
use App\Filament\Resources\Topics\Pages\ListTopics;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Container;
use App\Models\Topic;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelBlackBoxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /** TC-15.01 dan TC-15.02: Panel admin hanya dapat dibuka oleh administrator. */
    public function test_tc_15_01_and_tc_15_02_admin_panel_access_is_role_restricted(): void
    {
        $this->get('/admin')->assertOk();

        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->get('/admin')
            ->assertForbidden();
    }

    /** TC-18.01 sampai TC-18.03: Daftar, tambah, ubah, dan hapus container. */
    public function test_tc_18_01_to_tc_18_03_admin_can_manage_containers(): void
    {
        Livewire::test(ListContainers::class)->assertOk();

        Livewire::test(CreateContainer::class)
            ->fillForm([
                'name' => 'Sumber Black Box',
                'type' => 'university',
                'identifier' => 'BB-001',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $container = Container::where('name', 'Sumber Black Box')->firstOrFail();

        Livewire::test(EditContainer::class, ['record' => $container->getRouteKey()])
            ->fillForm(['name' => 'Sumber Black Box Diperbarui'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('containers', [
            'id' => $container->id,
            'name' => 'Sumber Black Box Diperbarui',
        ]);

        Livewire::test(EditContainer::class, ['record' => $container->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertDatabaseMissing('containers', ['id' => $container->id]);
    }

    /** TC-19.01 sampai TC-19.03: Daftar, tambah, ubah, dan hapus topik. */
    public function test_tc_19_01_to_tc_19_03_admin_can_manage_topics(): void
    {
        Livewire::test(ListTopics::class)->assertOk();

        Livewire::test(CreateTopic::class)
            ->fillForm([
                'name' => 'Topik Black Box',
                'slug' => 'topik-black-box',
                'sort_order' => 1,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $topic = Topic::where('slug', 'topik-black-box')->firstOrFail();

        Livewire::test(EditTopic::class, ['record' => $topic->getRouteKey()])
            ->fillForm([
                'name' => 'Topik Black Box Revisi',
                'slug' => 'topik-black-box-revisi',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('topics', [
            'id' => $topic->id,
            'name' => 'Topik Black Box Revisi',
        ]);

        Livewire::test(EditTopic::class, ['record' => $topic->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertDatabaseMissing('topics', ['id' => $topic->id]);
    }

    /** TC-20.01 sampai TC-20.03: Daftar, tambah, ubah, dan hapus pengguna. */
    public function test_tc_20_01_to_tc_20_03_admin_can_manage_users(): void
    {
        Livewire::test(ListUsers::class)->assertOk();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Pengguna Black Box',
                'email' => 'blackbox-user@example.com',
                'npm' => '87654321',
                'role' => 'student',
                'password' => 'password123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'blackbox-user@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('password123', $user->password));

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['name' => 'Pengguna Black Box Diperbarui'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Pengguna Black Box Diperbarui',
        ]);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}
