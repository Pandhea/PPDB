<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\SelectionPathway;
use App\Services\DraftSelectionRanking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SchoolAdminController extends Controller
{
    public function index(): View
    {
        $summary = [
            'total' => Registration::count(),
            'pending_documents' => Registration::where('verification_status', 'pending')->count(),
            'awaiting_results' => Registration::where('selection_result', 'pending')->count(),
            'awaiting_payments' => Payment::where('status', 'pending')->count(),
        ];
        $registrations = Registration::with(['student', 'documents', 'test', 'payment', 'user'])
            ->latest()
            ->paginate(20);
        $registrations->getCollection()->transform(function (Registration $registration): Registration {
            $phone = preg_replace('/\D+/', '', (string) $registration->user?->phone);
            if (str_starts_with($phone, '0')) {
                $phone = '62'.substr($phone, 1);
            }
            $registration->setAttribute(
                'whatsapp_url',
                $phone === '' ? null : 'https://wa.me/'.$phone.'?text='.urlencode('Informasi pendaftaran '.$registration->registration_number),
            );

            return $registration;
        });

        return view('admin.dashboard', compact('summary', 'registrations'));
    }

    public function pathways(): View
    {
        return view('admin.pathways', [
            'pathways' => SelectionPathway::query()->orderBy('name')->get(),
        ]);
    }

    public function storePathway(Request $request): RedirectResponse
    {
        $pathway = new SelectionPathway;
        $this->persistPathway($request, $pathway);

        return back()->with('status', 'Jalur pendaftaran berhasil dibuat.');
    }

    public function updatePathway(Request $request, SelectionPathway $pathway): RedirectResponse
    {
        $this->persistPathway($request, $pathway);

        return back()->with('status', 'Pengaturan jalur berhasil diperbarui.');
    }

    public function calculateRanking(SelectionPathway $pathway, DraftSelectionRanking $ranking): RedirectResponse
    {
        $count = $ranking->calculate($pathway);

        return back()->with('status', "Draft ranking diperbarui untuk {$count} peserta. Keputusan kelulusan tidak berubah.");
    }

    public function verifyDocument(Request $request, RegistrationDocument $document): RedirectResponse
    {
        $data = $request->validate([
            'verification_status' => ['required', 'in:verified,rejected'],
            'verification_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $document->update([
            ...$data,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        $registration = $document->registration;
        $documents = $registration->documents()->get(['document_type', 'verification_status']);
        $requiredTypes = $documents->contains('document_type', 'student_photo')
            ? ['student_photo', 'birth_certificate', 'family_card', 'parent_id', 'elementary_diploma']
            : ['akta', 'kk', 'ijazah_skl', 'rapor'];
        $hasRejectedDocument = $documents->contains('verification_status', 'rejected');
        $requiredDocumentsVerified = collect($requiredTypes)->every(
            fn (string $type): bool => $documents->contains(
                fn (RegistrationDocument $item): bool => $item->document_type === $type && $item->verification_status === 'verified',
            ),
        );
        $registration->update([
            'verification_status' => $hasRejectedDocument
                ? 'rejected'
                : ($requiredDocumentsVerified ? 'verified' : 'pending'),
        ]);
        Mail::raw(
            "Status dokumen pendaftaran {$registration->registration_number} diperbarui menjadi {$registration->verification_status}.",
            fn ($message) => $message->to($registration->user()->value('email'))->subject('Pembaruan verifikasi berkas SPMB'),
        );

        return back()->with('status', 'Status dokumen berhasil diperbarui.');
    }

    public function downloadDocument(RegistrationDocument $document)
    {
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function downloadPaymentProof(Payment $payment)
    {
        abort_unless($payment->proof_path !== null && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->download($payment->proof_path);
    }

    public function saveTestScore(Request $request, Registration $registration): RedirectResponse
    {
        $data = $request->validate([
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'report_card_average' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'test_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $score = $data['score'] ?? null;
        $reportCardAverage = $data['report_card_average'] ?? null;
        if ($score === null && $reportCardAverage === null) {
            return back()->withErrors(['score' => 'Masukkan nilai tes, rata-rata rapor, atau keduanya.']);
        }

        $registration->test()->updateOrCreate([], [
            'score' => $score,
            'test_at' => $data['test_at'] ?? null,
            'notes' => $data['notes'] ?? null,
            'entered_by' => $request->user()->id,
        ]);
        $registration->update([
            'test_score' => $score,
            'report_card_average' => $reportCardAverage,
        ]);

        return back()->with('status', 'Nilai tes berhasil disimpan.');
    }

    public function publishResult(Request $request, Registration $registration): RedirectResponse
    {
        if ($registration->verification_status !== 'verified') {
            return back()->withErrors(['result' => 'Verifikasi seluruh dokumen sebelum mengumumkan hasil.']);
        }

        $data = $request->validate([
            'result' => ['required', 'in:accepted,waitlisted,rejected'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $registration->announcement()->updateOrCreate([], [
            ...$data,
            'published_by' => $request->user()->id,
            'published_at' => now(),
        ]);
        $registration->update([
            'selection_result' => $data['result'],
            'announced_at' => now(),
            'status' => 'announced',
            'readmission_status' => $data['result'] === 'accepted' ? 'awaiting_payment' : 'not_started',
        ]);
        Mail::raw(
            "Hasil seleksi SPMB: {$data['result']}.\n".($data['message'] ?? ''),
            fn ($message) => $message->to($registration->user()->value('email'))->subject('Pengumuman hasil SPMB'),
        );

        return back()->with('status', 'Hasil seleksi diumumkan oleh admin sekolah.');
    }

    public function verifyPayment(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:verified,rejected'],
            'verification_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $payment->update([
            ...$data,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        $payment->registration()->update([
            'readmission_status' => $data['status'] === 'verified' ? 'complete' : 'awaiting_payment',
        ]);
        Mail::raw(
            "Status pembayaran daftar ulang {$payment->registration->registration_number} diperbarui menjadi {$payment->status}.",
            fn ($message) => $message->to($payment->registration->user()->value('email'))->subject('Pembaruan pembayaran SPMB'),
        );

        return back()->with('status', 'Verifikasi pembayaran berhasil disimpan.');
    }

    private function persistPathway(Request $request, SelectionPathway $pathway): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'alpha_dash', 'max:50', Rule::unique('selection_pathways', 'code')->ignore($pathway->id)],
            'quota' => ['nullable', 'integer', 'min:0'],
            'requires_test' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
            'rules_json' => ['nullable', 'json'],
        ]);

        $name = trim($data['name']);
        $rules = isset($data['rules_json']) && $data['rules_json'] !== ''
            ? json_decode($data['rules_json'], true, 512, JSON_THROW_ON_ERROR)
            : null;

        $pathway->fill([
            'name' => $name,
            'code' => $data['code'],
            'quota' => $data['quota'] ?? null,
            'requires_test' => $request->boolean('requires_test'),
            'active' => $request->boolean('active'),
            'rules' => $rules,
        ])->save();
    }
}
