<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\SelectionPathway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConversionRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_smp_data_is_converted_after_name_and_account_email_match(): void
    {
        config(['services.ppdb_smp_api_url' => 'https://smp.example.test']);
        $pathway = SelectionPathway::create([
            'code' => 'smp_conversion',
            'name' => 'Konversi SMP',
            'active' => true,
        ]);
        $user = User::factory()->create([
            'email' => 'parent@example.test',
            'phone' => '081234567890',
        ]);
        $source = $this->sourcePayload();
        Http::fakeSequence()
            ->push(['data' => $source], 200)
            ->push(['data' => $source], 200);

        $response = $this->actingAs($user)->post('/konversi', [
            'token' => str_repeat('A', 64),
            'full_name' => 'Siswa Contoh',
        ]);

        $response->assertRedirect(route('registration.dashboard'));
        $registration = Registration::with(['student', 'studentParent'])->firstOrFail();
        $this->assertSame($pathway->id, $registration->selection_pathway_id);
        $this->assertSame('converted_pending_documents', $registration->status);
        $this->assertSame('Siswa Contoh', $registration->student->full_name);
        $this->assertSame('Jalan Contoh', $registration->form_data['address']);
        $this->assertSame('Ibu Contoh', $registration->studentParent->mother_name);
        $this->assertSame(hash('sha256', str_repeat('A', 64)), $registration->source_conversion_hash);
        $this->assertDatabaseCount('registration_documents', 0);

        Http::assertSentCount(2);
    }

    public function test_name_mismatch_does_not_consume_the_source_conversion_token(): void
    {
        config(['services.ppdb_smp_api_url' => 'https://smp.example.test']);
        SelectionPathway::create(['code' => 'smp_conversion', 'name' => 'Konversi SMP', 'active' => true]);
        $user = User::factory()->create(['email' => 'parent@example.test']);
        Http::fake(['smp.example.test/*' => Http::response(['data' => $this->sourcePayload()], 200)]);

        $this->actingAs($user)->from('/konversi?token='.str_repeat('A', 64))
            ->post('/konversi', [
                'token' => str_repeat('A', 64),
                'full_name' => 'Nama Tidak Cocok',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('full_name');

        Http::assertSentCount(1);
        $this->assertDatabaseCount('registrations', 0);
    }

    private function sourcePayload(): array
    {
        return [
            'source_registration_number' => 'SMP-2026-000001',
            'user_email' => 'parent@example.test',
            'user_phone' => '081234567890',
            'student' => [
                'full_name' => 'Siswa Contoh',
                'nik' => '1234567890123456',
                'nisn' => '0012345678',
            ],
            'parents' => [
                'mother_name' => 'Ibu Contoh',
                'mother_nik' => '1111111111111111',
                'mother_job' => 'Wiraswasta',
                'mother_phone' => '081234567891',
                'father_name' => 'Bapak Contoh',
                'father_nik' => '2222222222222222',
                'father_job' => 'Wiraswasta',
                'father_phone' => '081234567892',
            ],
            'form_data' => [
                'gender' => 'Laki-laki',
                'birth_place' => 'Bandung',
                'birth_date' => '2013-04-15',
                'religion' => 'Islam',
                'address' => 'Jalan Contoh',
                'village' => 'Desa Contoh',
                'district' => 'Kecamatan Contoh',
                'regency' => 'Kabupaten Contoh',
                'province' => 'Jawa Barat',
                'postal_code' => '40123',
            ],
        ];
    }
}
