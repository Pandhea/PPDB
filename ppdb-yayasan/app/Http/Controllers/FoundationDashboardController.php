<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FoundationDashboardController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'foundation_admin', 403);

        $schools = [
            'smp' => ['name' => 'SMP Alfa Ali-Masykur', 'connection' => 'smp'],
            'sma' => ['name' => 'SMA Alfa Ali-Masykur', 'connection' => 'sma'],
        ];
        $summary = [];
        $registrations = collect();

        foreach ($schools as $code => $school) {
            $connection = DB::connection($school['connection']);
            $summary[$code] = [
                'name' => $school['name'],
                'total' => $connection->table('registrations')->where('academic_year', now()->year)->count(),
                'awaiting_verification' => $connection->table('registrations')
                    ->where('academic_year', now()->year)
                    ->where('verification_status', 'pending')
                    ->count(),
                'announced' => $connection->table('registrations')
                    ->where('academic_year', now()->year)
                    ->where('selection_result', '!=', 'pending')
                    ->count(),
            ];
            $rows = $connection->table('registrations as r')
                ->leftJoin('students as s', 's.registration_id', '=', 'r.id')
                ->where('r.academic_year', now()->year)
                ->select([
                    'r.registration_number',
                    'r.academic_year',
                    'r.pathway',
                    'r.status',
                    'r.verification_status',
                    'r.selection_result',
                    'r.created_at',
                    's.full_name',
                ])
                ->latest('r.created_at')
                ->limit(10)
                ->get()
                ->map(function (object $row) use ($school, $code): object {
                    $row->school_name = $school['name'];
                    $row->school_code = $code;

                    return $row;
                });

            $registrations = $registrations->concat($rows);
        }

        $registrations = $registrations->sortByDesc('created_at')->take(20)->values();

        return view('dashboard', compact('summary', 'registrations'));
    }
}
