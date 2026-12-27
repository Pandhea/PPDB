<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversionTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_student_can_issue_and_redeem_a_single_use_conversion_token(): void
    {
        config(['services.ppdb_sma_url' => 'https://sma.example.test']);
        $user = User::factory()->create([
            'email' => 'parent@example.test',
            'phone' => '081234567890',
        ]);
        $registration = Registration::create([
            'user_id' => $user->id,
            'registration_number' => 'SMP-'.now()->year.'-000001',
            'academic_year' => (string) now()->year,
            'pathway' => 'Reguler',
            'form_data' => [
                'gender' => 'Laki-laki',
                'birth_place' => 'Bandung',
                'birth_date' => '2013-04-15',
                'religion' => 'Islam',
                'address' => 'Jalan Contoh',
                'village' => 'Desa Contoh',
            ],
            'status' => 'submitted',
            'verification_status' => 'verified',
        ]);
        $registration->student()->create([
            'full_name' => 'Siswa Contoh',
            'nik' => '1234567890123456',
            'nisn' => '0012345678',
        ]);
        $registration->studentParent()->create([
            'mother_name' => 'Ibu Contoh',
            'mother_nik' => '1111111111111111',
            'mother_job' => 'Wiraswasta',
            'mother_phone' => '081234567891',
            'father_name' => 'Bapak Contoh',
            'father_nik' => '2222222222222222',
            'father_job' => 'Wiraswasta',
            'father_phone' => '081234567892',
        ]);

        $response = $this->actingAs($user)->post('/konversi-sma/token');
        $response->assertRedirect()->assertSessionHas('conversion_url');
        $url = session('conversion_url');
        $this->assertIsString($url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $token = $query['token'];

        $preview = $this->postJson('/api/konversi/preview', ['token' => $token]);
        $preview->assertOk()
            ->assertJsonPath('data.student.full_name', 'Siswa Contoh')
            ->assertJsonPath('data.user_email', 'parent@example.test');
        $this->postJson('/api/konversi/redeem', ['token' => $token])->assertOk();
        $this->postJson('/api/konversi/preview', ['token' => $token])->assertStatus(410);
    }

    public function test_unverified_registration_cannot_issue_conversion_link(): void
    {
        $user = User::factory()->create();
        Registration::create([
            'user_id' => $user->id,
            'registration_number' => 'SMP-'.now()->year.'-000001',
            'academic_year' => (string) now()->year,
            'pathway' => 'Reguler',
            'form_data' => [],
            'status' => 'submitted',
            'verification_status' => 'pending',
        ]);

        $this->actingAs($user)
            ->post('/konversi-sma/token')
            ->assertSessionHasErrors('conversion');
    }
}
