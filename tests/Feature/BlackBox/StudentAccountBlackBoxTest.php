<?php

namespace Tests\Feature\BlackBox;

use App\Models\Bookmark;
use App\Models\Container;
use App\Models\Publication;
use App\Models\Topic;
use App\Models\User;
use App\Models\UserTopicPreference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentAccountBlackBoxTest extends TestCase
{
    use RefreshDatabase;

    /** TC-07.02: Registrasi ditolak ketika data wajib tidak valid. */
    public function test_tc_07_02_registration_rejects_invalid_input(): void
    {
        $response = $this->from(route('student.register'))->post(route('student.register.submit'), [
            'name' => '',
            'email' => 'bukan-email',
            'npm' => '123',
            'password' => '123',
            'password_confirmation' => 'tidak-sama',
        ]);

        $response->assertRedirect(route('student.register'))
            ->assertSessionHasErrors(['name', 'email', 'npm', 'password']);

        $this->assertDatabaseCount('users', 0);
    }

    /** TC-07.03: Registrasi ditolak ketika email atau NPM sudah digunakan. */
    public function test_tc_07_03_registration_rejects_duplicate_email_and_npm(): void
    {
        User::factory()->create([
            'email' => 'terdaftar@example.com',
            'npm' => '12345678',
            'role' => 'student',
        ]);

        $response = $this->from(route('student.register'))->post(route('student.register.submit'), [
            'name' => 'Mahasiswa Duplikat',
            'email' => 'terdaftar@example.com',
            'npm' => '12345678',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('student.register'))
            ->assertSessionHasErrors(['email', 'npm']);

        $this->assertDatabaseCount('users', 1);
    }

    /** TC-08.02: Login ditolak ketika kredensial tidak sesuai. */
    public function test_tc_08_02_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'npm' => '12345678',
            'password' => Hash::make('password-benar'),
            'role' => 'student',
        ]);

        $this->from(route('student.login'))
            ->post(route('student.login.submit'), [
                'npm' => '12345678',
                'password' => 'password-salah',
            ])
            ->assertRedirect(route('student.login'))
            ->assertSessionHasErrors('npm');
    }

    /** TC-11.01 dan TC-11.02: Mahasiswa menambah lalu menghapus bookmark. */
    public function test_tc_11_01_and_tc_11_02_student_can_add_and_remove_bookmark(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $container = Container::create(['name' => 'Sumber Bookmark', 'type' => 'university']);
        $publication = Publication::create([
            'container_id' => $container->id,
            'type' => 'thesis',
            'title' => 'Publikasi Bookmark',
            'author' => 'Penulis Bookmark',
            'year' => 2025,
            'abstract' => 'Abstrak bookmark.',
            'keywords' => 'bookmark',
        ]);

        $this->actingAs($student)->post(route('bookmarks.toggle'), [
            'publication_id' => $publication->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('bookmarks', [
            'user_id' => $student->id,
            'publication_id' => $publication->id,
        ]);

        $this->actingAs($student)->post(route('bookmarks.toggle'), [
            'publication_id' => $publication->id,
        ])->assertRedirect();

        $this->assertDatabaseMissing('bookmarks', [
            'user_id' => $student->id,
            'publication_id' => $publication->id,
        ]);
    }

    /** TC-12.01 dan TC-12.02: Mahasiswa menyimpan lalu menghapus preferensi topik. */
    public function test_tc_12_01_and_tc_12_02_student_can_toggle_topic_preference(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $topic = Topic::create(['name' => 'Topik Preferensi', 'slug' => 'topik-preferensi']);

        $this->actingAs($student)->post(route('topics.preference', $topic))->assertRedirect();

        $this->assertDatabaseHas('user_topic_preferences', [
            'user_id' => $student->id,
            'topic_id' => $topic->id,
        ]);

        $this->actingAs($student)->post(route('topics.preference', $topic))->assertRedirect();

        $this->assertDatabaseMissing('user_topic_preferences', [
            'user_id' => $student->id,
            'topic_id' => $topic->id,
        ]);
    }

    /** TC-14.01: Mahasiswa dapat keluar dan sesi autentikasi berakhir. */
    public function test_tc_14_01_student_can_logout(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->post(route('student.logout'))
            ->assertRedirect('/');

        $this->assertGuest();
    }
}
