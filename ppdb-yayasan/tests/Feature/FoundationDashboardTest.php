<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FoundationDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_school_applicants_cannot_open_foundation_dashboard(): void
    {
        $this->get('/')->assertRedirect(route('account.login'));

        $this->actingAs(User::factory()->create(['role' => 'applicant']))
            ->get('/')
            ->assertForbidden();
    }

    public function test_foundation_admin_can_view_aggregated_school_counts(): void
    {
        foreach (['smp', 'sma'] as $connection) {
            config(["database.connections.{$connection}" => config('database.connections.sqlite')]);
            DB::purge($connection);

            Schema::connection($connection)->create('registrations', function (Blueprint $table): void {
                $table->id();
                $table->string('registration_number')->nullable();
                $table->string('academic_year')->nullable();
                $table->string('pathway')->nullable();
                $table->string('status')->default('submitted');
                $table->string('verification_status')->default('pending');
                $table->string('selection_result')->default('pending');
                $table->timestamps();
            });
            Schema::connection($connection)->create('students', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('registration_id');
                $table->string('full_name');
                $table->timestamps();
            });
            $registrationId = DB::connection($connection)->table('registrations')->insertGetId([
                'registration_number' => strtoupper($connection).'-TEST-1',
                'academic_year' => (string) now()->year,
                'pathway' => 'Reguler',
                'status' => 'submitted',
                'verification_status' => 'pending',
                'selection_result' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::connection($connection)->table('students')->insert([
                'registration_id' => $registrationId,
                'full_name' => 'Siswa '.$connection,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs(User::factory()->create(['role' => 'foundation_admin']))
            ->get('/')
            ->assertOk()
            ->assertSee('Dashboard yayasan')
            ->assertSee('Siswa smp')
            ->assertSee('Siswa sma')
            ->assertSee('SMP Alfa Ali-Masykur')
            ->assertSee('SMA Alfa Ali-Masykur');
    }
}
