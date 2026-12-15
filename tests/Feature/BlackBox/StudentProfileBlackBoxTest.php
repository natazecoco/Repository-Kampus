<?php

namespace Tests\Feature\BlackBox;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentProfileBlackBoxTest extends TestCase
{
    use RefreshDatabase;

    /** TC-10.02: Data profil yang tidak valid ditolak dan data lama tidak berubah. */
    public function test_tc_10_02_invalid_profile_update_is_rejected_without_changing_saved_data(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'name' => 'Nama Sebelum Pengujian',
            'email' => 'sebelum@example.com',
        ]);

        $this->actingAs($student)
            ->from(route('student.dashboard'))
            ->post(route('student.profile.update'), [
                'name' => '',
                'email' => 'alamat-email-tidak-valid',
                'password' => 'short',
                'password_confirmation' => 'tidak-sama',
            ])
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'name' => 'Nama Sebelum Pengujian',
            'email' => 'sebelum@example.com',
        ]);
    }
}
