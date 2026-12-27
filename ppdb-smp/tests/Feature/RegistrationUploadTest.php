<?php

namespace Tests\Feature;

use App\Models\RegistrationDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_csrf_token_endpoint_returns_the_current_session_token(): void
    {
        $response = $this->getJson('/csrf-token');

        $response->assertOk()
            ->assertJsonStructure(['token']);
        $this->assertSame(csrf_token(), $response->json('token'));
    }

    public function test_registration_stores_required_documents_on_the_private_disk(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());

        $response = $this->post('/ppdb/registrations', $this->registrationData(), [
            'Accept' => 'application/json',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonCount(4, 'data.documents');

        foreach (['akta', 'kk', 'ijazah_skl', 'rapor'] as $type) {
            $document = RegistrationDocument::query()
                ->where('document_type', $type)
                ->firstOrFail();

            Storage::disk('local')->assertExists($document->file_path);
            $this->assertStringStartsWith('registrations/1/documents/', $document->file_path);
        }

        $this->assertDatabaseCount('registrations', 1);
        $this->assertDatabaseCount('report_card_scores', 5);
    }

    public function test_non_pdf_upload_is_rejected_without_creating_a_registration(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $data = $this->registrationData();
        $data['doc_akta'] = UploadedFile::fake()->create('akta.txt', 10, 'text/plain');

        $response = $this->post('/ppdb/registrations', $data, [
            'Accept' => 'application/json',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('doc_akta');
        $this->assertDatabaseCount('registrations', 0);
        Storage::disk('local')->assertDirectoryEmpty('registrations');
    }

    /**
     * @return array<string, mixed>
     */
    private function registrationData(): array
    {
        $data = [
            'full_name' => 'Test Student',
            'nik' => '3307011205140001',
            'nisn' => '0145678901',
            'mother_name' => 'Test Mother',
            'mother_nik' => '3307015503880001',
            'mother_job' => 'Self employed',
            'mother_phone' => '081234567890',
            'father_name' => 'Test Father',
            'father_nik' => '3307011002850001',
            'father_job' => 'Employee',
            'father_phone' => '081234567891',
            'scores' => [
                ['semester' => 1, 'average_score' => 85.50],
                ['semester' => 2, 'average_score' => 86.00],
                ['semester' => 3, 'average_score' => 87.25],
                ['semester' => 4, 'average_score' => 88.00],
                ['semester' => 5, 'average_score' => 89.50],
            ],
        ];

        foreach (['doc_akta', 'doc_kk', 'doc_ijazah_skl', 'doc_rapor'] as $key) {
            $data[$key] = UploadedFile::fake()->createWithContent(
                "{$key}.pdf",
                "%PDF-1.4\nDummy test document\n",
            );
        }

        return $data;
    }
}
