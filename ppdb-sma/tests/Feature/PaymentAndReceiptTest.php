<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentAndReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_accepted_applicant_can_submit_manual_payment_and_print_receipt(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $registration = Registration::create([
            'user_id' => $user->id,
            'registration_number' => 'SMA-'.now()->year.'-000001',
            'academic_year' => (string) now()->year,
            'pathway' => 'Reguler',
            'form_data' => ['full_name' => 'Siswa Contoh'],
            'status' => 'announced',
            'selection_result' => 'accepted',
            'readmission_status' => 'awaiting_payment',
        ]);
        $registration->student()->create([
            'full_name' => 'Siswa Contoh',
            'nik' => '1234567890123456',
            'nisn' => '0012345678',
        ]);

        $this->actingAs($user)
            ->from('/dashboard-pendaftar')
            ->post('/pembayaran', [
                'amount' => 250000,
                'proof' => UploadedFile::fake()->create('transfer.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect('/dashboard-pendaftar')
            ->assertSessionHas('status');

        $payment = Payment::firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame(250000, $payment->amount);
        Storage::disk('local')->assertExists($payment->proof_path);
        $this->get('/bukti-pendaftaran')->assertOk()->assertSee($registration->registration_number);

        $this->actingAs(User::factory()->create(['role' => 'school_admin']))
            ->patch(route('admin.payments.verify', $payment), ['status' => 'verified'])
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertSame('complete', $registration->fresh()->readmission_status);
    }

    public function test_applicant_cannot_submit_payment_for_another_account(): void
    {
        $owner = User::factory()->create();
        Registration::create([
            'user_id' => $owner->id,
            'registration_number' => 'SMA-'.now()->year.'-000001',
            'academic_year' => (string) now()->year,
            'pathway' => 'Reguler',
            'form_data' => [],
            'status' => 'announced',
            'selection_result' => 'accepted',
        ]);

        $this->actingAs(User::factory()->create())
            ->post('/pembayaran', [
                'amount' => 250000,
                'proof' => UploadedFile::fake()->create('transfer.pdf', 100, 'application/pdf'),
            ])
            ->assertNotFound();
    }
}
