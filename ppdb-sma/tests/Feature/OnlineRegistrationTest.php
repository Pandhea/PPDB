<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\SelectionPathway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OnlineRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_the_account_login_page(): void
    {
        $this->get('/pendaftaran')->assertRedirect(route('account.login'));
    }

    public function test_authenticated_applicant_can_submit_a_private_registration(): void
    {
        Storage::fake('local');
        $pathway = SelectionPathway::create(['code' => 'regular', 'name' => 'Reguler', 'active' => true]);
        $formData = [
            'full_name' => 'Siswa Contoh',
            'gender' => 'Perempuan',
            'nisn' => '0098765432',
            'nik' => '1234567890123456',
            'birth_place' => 'Bandung',
            'birth_date' => '2010-03-20',
            'religion' => 'Islam',
            'email' => 'siswa@example.test',
            'phone' => '081234567890',
            'address' => 'Jalan Contoh 2',
            'village' => 'Desa Contoh',
            'district' => 'Kecamatan Contoh',
            'regency' => 'Kabupaten Contoh',
            'province' => 'Jawa Barat',
            'postal_code' => '40123',
            'previous_school' => 'SMP Contoh',
            'previous_school_address' => 'Jalan Sekolah',
            'mother_name' => 'Ibu Contoh',
            'mother_job' => 'Wiraswasta',
            'mother_phone' => '081234567891',
            'father_name' => 'Bapak Contoh',
            'father_job' => 'Wiraswasta',
            'father_phone' => '081234567892',
            'using_kip' => '0',
            'special_needs' => '0',
            'height_cm' => '160',
            'weight_kg' => '50',
            'distance_to_school_km' => '4',
            'transportation' => 'Sepeda motor',
            'monthly_income' => '3-5 juta',
        ];

        $response = $this->actingAs(User::factory()->create())
            ->post('/pendaftaran', [
                'pathway_id' => $pathway->id,
                'form_data' => $formData,
                'declaration' => '1',
                'documents' => [
                    'family_card' => UploadedFile::fake()->create('family-card.pdf', 10, 'application/pdf'),
                    'school_certificate' => UploadedFile::fake()->create('skl.pdf', 10, 'application/pdf'),
                ],
            ]);

        $response->assertRedirect(route('registration.dashboard'));
        $registration = Registration::with('student')->firstOrFail();
        $this->assertSame('SMA-'.now()->year.'-'.str_pad((string) $registration->id, 6, '0', STR_PAD_LEFT), $registration->registration_number);
        $this->assertSame($formData['nik'], $registration->student->nik);
        $this->assertSame($formData['nisn'], $registration->student->nisn);
        $this->assertNotSame($formData['nik'], DB::table('students')->value('nik'));
        $this->assertSame('Siswa Contoh', $registration->form_data['full_name']);
        $this->assertDatabaseCount('registration_documents', 2);

        foreach ($registration->documents as $document) {
            Storage::disk('local')->assertExists($document->file_path);
        }
    }
}
