<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\SelectionPathway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_applicant_cannot_open_school_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_school_admin_can_view_dashboard_and_activate_a_pathway(): void
    {
        $admin = User::factory()->create(['role' => 'school_admin']);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Kelola pendaftaran SMA');

        $this->post('/admin/jalur', [
            'name' => 'Jalur Contoh',
            'code' => 'contoh',
            'quota' => '20',
            'requires_test' => '1',
            'active' => '1',
            'rules_json' => '{"weights":{"test_score":100}}',
        ])->assertRedirect();

        $pathway = SelectionPathway::where('code', 'contoh')->firstOrFail();
        $this->assertTrue($pathway->active);
        $this->assertSame(20, $pathway->quota);
        $this->assertSame(['weights' => ['test_score' => 100]], $pathway->rules);
        $this->get('/pendaftaran')->assertOk()->assertSee('Jalur Contoh');
    }

    public function test_partial_document_review_does_not_mark_registration_verified(): void
    {
        $owner = User::factory()->create();
        $registration = Registration::create([
            'user_id' => $owner->id,
            'registration_number' => 'SMA-'.now()->year.'-000001',
            'academic_year' => (string) now()->year,
            'pathway' => 'Reguler',
            'form_data' => [],
            'status' => 'submitted',
            'verification_status' => 'pending',
        ]);
        $document = $registration->documents()->create([
            'document_type' => 'family_card',
            'file_path' => 'registration/family-card.pdf',
            'original_name' => 'family-card.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
            'verification_status' => 'pending',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'school_admin']))
            ->patch(route('admin.documents.verify', $document), ['verification_status' => 'verified'])
            ->assertRedirect();

        $this->assertSame('pending', $registration->fresh()->verification_status);
    }

    public function test_school_admin_can_record_report_average_without_test_score(): void
    {
        $registration = Registration::create([
            'user_id' => User::factory()->create()->id,
            'registration_number' => 'SMA-'.now()->year.'-000002',
            'academic_year' => (string) now()->year,
            'pathway' => 'Reguler',
            'form_data' => [],
            'status' => 'submitted',
            'verification_status' => 'verified',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'school_admin']))
            ->from('/admin')
            ->post(route('admin.scores.store', $registration), ['report_card_average' => 88.5])
            ->assertRedirect('/admin');

        $this->assertNull($registration->fresh()->test_score);
        $this->assertEquals(88.5, $registration->fresh()->report_card_average);
    }

    public function test_configured_ranking_is_draft_and_does_not_publish_results(): void
    {
        $pathway = SelectionPathway::create([
            'code' => 'regular',
            'name' => 'Reguler',
            'active' => true,
            'rules' => ['weights' => ['test_score' => 70, 'report_card_average' => 30]],
        ]);
        $first = $this->makeRegistration($pathway, 80, 90, 'first@example.test');
        $second = $this->makeRegistration($pathway, 90, 80, 'second@example.test');
        $unverified = $this->makeRegistration($pathway, 100, 100, 'unverified@example.test', 'pending');
        $admin = User::factory()->create(['role' => 'school_admin']);

        $this->actingAs($admin)
            ->from('/admin/jalur')
            ->post(route('admin.pathways.ranking', $pathway))
            ->assertRedirect('/admin/jalur')
            ->assertSessionHas('status');

        $this->assertEquals(87, $second->fresh()->final_score);
        $this->assertSame(1, $second->fresh()->rank);
        $this->assertEquals(83, $first->fresh()->final_score);
        $this->assertSame(2, $first->fresh()->rank);
        $this->assertSame('pending', $first->fresh()->selection_result);
        $this->assertNull($unverified->fresh()->rank);
    }

    private function makeRegistration(SelectionPathway $pathway, float $testScore, float $reportAverage, string $email, string $verificationStatus = 'verified'): Registration
    {
        $registration = Registration::create([
            'user_id' => User::factory()->create(['email' => $email])->id,
            'registration_number' => 'SMA-'.now()->year.'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
            'academic_year' => (string) now()->year,
            'pathway' => $pathway->name,
            'selection_pathway_id' => $pathway->id,
            'form_data' => ['full_name' => $email],
            'status' => 'submitted',
            'verification_status' => $verificationStatus,
            'selection_result' => 'pending',
            'test_score' => $testScore,
        ]);
        $registration->scores()->create(['semester' => 1, 'average_score' => $reportAverage]);

        return $registration;
    }
}
