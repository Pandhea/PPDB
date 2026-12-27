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
            'gender' => 'Laki-laki',
            'nisn' => '0012345678',
            'nik' => '1234567890123456',
            'family_card_number' => '6543210987654321',
            'birth_place' => 'Bandung',
            'birth_date' => '2013-04-15',
            'religion' => 'Islam',
            'address' => 'Jalan Contoh 1',
            'hamlet' => 'Dusun Contoh',
            'village' => 'Desa Contoh',
            'district' => 'Kecamatan Contoh',
            'regency' => 'Kabupaten Contoh',
            'province' => 'Jawa Barat',
            'postal_code' => '40123',
            'birth_order' => '1',
            'sibling_count' => '1',
            'height_cm' => '145',
            'weight_kg' => '40',
            'previous_school' => 'SD Contoh',
            'previous_school_address' => 'Jalan Sekolah',
            'mother_name' => 'Ibu Contoh',
            'mother_nik' => '1111111111111111',
            'mother_job' => 'Wiraswasta',
            'mother_education' => 'SMA',
            'mother_phone' => '081234567890',
            'father_name' => 'Bapak Contoh',
            'father_nik' => '2222222222222222',
            'father_job' => 'Wiraswasta',
            'father_education' => 'SMA',
            'father_phone' => '081234567891',
            'special_needs' => '0',
            'medical_history' => '0',
            'achievements' => '',
            'information_source' => 'Sekolah',
            'uniform_size' => 'M',
            'monthly_income' => '3-5 juta',
            'parent_email' => 'orangtua@example.test',
        ];

        $response = $this->actingAs(User::factory()->create())
            ->post('/pendaftaran', [
                'pathway_id' => $pathway->id,
                'form_data' => $formData,
                'declaration' => '1',
                'documents' => [
                    'photo' => UploadedFile::fake()->create('photo.jpg', 10, 'image/jpeg'),
                    'birth_certificate' => UploadedFile::fake()->create('birth.pdf', 10, 'application/pdf'),
                    'family_card' => UploadedFile::fake()->create('family-card.pdf', 10, 'application/pdf'),
                    'parent_id' => UploadedFile::fake()->create('parent-id.pdf', 10, 'application/pdf'),
                    'elementary_diploma' => UploadedFile::fake()->create('diploma.pdf', 10, 'application/pdf'),
                ],
            ]);

        $response->assertRedirect(route('registration.dashboard'));
        $registration = Registration::with('student')->firstOrFail();
        $this->assertSame('SMP-'.now()->year.'-'.str_pad((string) $registration->id, 6, '0', STR_PAD_LEFT), $registration->registration_number);
        $this->assertSame($formData['nik'], $registration->student->nik);
        $this->assertSame($formData['nisn'], $registration->student->nisn);
        $this->assertNotSame($formData['nik'], DB::table('students')->value('nik'));
        $this->assertSame('Siswa Contoh', $registration->form_data['full_name']);
        $this->assertDatabaseCount('registration_documents', 5);

        foreach ($registration->documents as $document) {
            Storage::disk('local')->assertExists($document->file_path);
        }
    }
}
