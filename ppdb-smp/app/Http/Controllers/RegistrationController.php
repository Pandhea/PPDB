<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOnlineRegistrationRequest;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\ConversionToken;
use App\Models\Registration;
use App\Models\SelectionPathway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class RegistrationController extends Controller
{
    private const ONLINE_DOCUMENTS = [
        'photo' => 'student_photo',
        'birth_certificate' => 'birth_certificate',
        'family_card' => 'family_card',
        'parent_id' => 'parent_id',
        'elementary_diploma' => 'elementary_diploma',
        'achievement_certificate' => 'achievement_certificate',
        'aid_card' => 'aid_card',
    ];

    public function create(): View|RedirectResponse
    {
        if (Registration::query()
            ->where('user_id', auth()->id())
            ->where('academic_year', now()->year)
            ->exists()) {
            return redirect()->route('registration.dashboard')
                ->with('status', 'Akun ini sudah mengirim pendaftaran untuk tahun berjalan.');
        }

        return view('registration.create', [
            'sections' => $this->formSections(),
            'pathways' => SelectionPathway::query()->where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeOnline(StoreOnlineRegistrationRequest $request): RedirectResponse
    {
        if (Registration::query()
            ->where('user_id', $request->user()->id)
            ->where('academic_year', now()->year)
            ->exists()) {
            return redirect()->route('registration.dashboard')
                ->with('status', 'Akun ini sudah mengirim pendaftaran untuk tahun berjalan.');
        }

        $data = $request->validated();
        $pathway = SelectionPathway::query()->where('active', true)->findOrFail($data['pathway_id']);
        $storedPaths = [];

        try {
            $registration = DB::transaction(function () use ($data, $pathway, $request, &$storedPaths): Registration {
                $registration = Registration::create([
                    'user_id' => $request->user()->id,
                    'academic_year' => (string) now()->year,
                    'pathway' => $pathway->name,
                    'selection_pathway_id' => $pathway->id,
                    'form_data' => $data['form_data'],
                    'status' => 'submitted',
                    'verification_status' => 'pending',
                    'selection_result' => 'pending',
                    'readmission_status' => 'not_started',
                ]);
                $registration->forceFill([
                    'registration_number' => sprintf('SMP-%d-%06d', now()->year, $registration->id),
                ])->save();

                $registration->student()->create([
                    'full_name' => $data['form_data']['full_name'],
                    'nik' => $data['form_data']['nik'],
                    'nisn' => $data['form_data']['nisn'],
                ]);

                $registration->studentParent()->create([
                    'mother_name' => $data['form_data']['mother_name'],
                    'mother_nik' => $data['form_data']['mother_nik'],
                    'mother_job' => $data['form_data']['mother_job'],
                    'mother_phone' => $data['form_data']['mother_phone'],
                    'father_name' => $data['form_data']['father_name'],
                    'father_nik' => $data['form_data']['father_nik'],
                    'father_job' => $data['form_data']['father_job'],
                    'father_phone' => $data['form_data']['father_phone'],
                ]);

                foreach (self::ONLINE_DOCUMENTS as $field => $type) {
                    $file = $request->file("documents.{$field}");
                    if ($file === null) {
                        continue;
                    }

                    $path = $file->store("registrations/{$registration->id}/documents", 'local');
                    if ($path === false) {
                        throw new RuntimeException("Unable to store registration document: {$type}");
                    }

                    $storedPaths[] = $path;
                    $registration->documents()->create([
                        'document_type' => $type,
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                        'verification_status' => 'pending',
                    ]);
                }

                return $registration;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);

            throw $exception;
        }

        Mail::raw(
            "Pendaftaran SPMB SMP berhasil dikirim.\nNomor peserta: {$registration->registration_number}\nPantau status melalui dashboard pendaftar.",
            fn ($message) => $message->to($request->user()->email)->subject('Pendaftaran SPMB SMP diterima'),
        );

        return redirect()->route('registration.dashboard')
            ->with('status', "Pendaftaran {$registration->registration_number} berhasil dikirim.");
    }

    public function dashboard(Request $request): View
    {
        $registration = Registration::query()
            ->where('user_id', $request->user()->id)
            ->with(['documents', 'payment', 'announcement'])
            ->latest()
            ->first();

        return view('registration.dashboard', compact('registration'));
    }

    public function submitPayment(Request $request): RedirectResponse
    {
        $registration = Registration::query()
            ->where('user_id', $request->user()->id)
            ->where('selection_result', 'accepted')
            ->latest()
            ->firstOrFail();
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $file = $request->file('proof');
        $newPath = $file->store("registrations/{$registration->id}/payments", 'local');
        if ($newPath === false) {
            throw new RuntimeException('Unable to store payment proof.');
        }
        $oldPath = $registration->payment?->proof_path;

        try {
            DB::transaction(function () use ($data, $newPath, $registration): void {
                $registration->payment()->updateOrCreate([], [
                    'amount' => $data['amount'],
                    'method' => 'manual_transfer',
                    'proof_path' => $newPath,
                    'status' => 'pending',
                    'verification_note' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                ]);
                $registration->update(['readmission_status' => 'awaiting_payment']);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($newPath);

            throw $exception;
        }

        if ($oldPath !== null) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('status', 'Bukti transfer berhasil dikirim dan menunggu validasi admin.');
    }

    public function receipt(Request $request): View
    {
        $registration = Registration::query()
            ->where('user_id', $request->user()->id)
            ->with('student')
            ->latest()
            ->firstOrFail();

        return view('registration.receipt', compact('registration'));
    }

    public function issueConversionToken(Request $request): RedirectResponse
    {
        $targetUrl = config('services.ppdb_sma_url');
        if (! is_string($targetUrl) || $targetUrl === '') {
            return back()->withErrors(['conversion' => 'Alamat aplikasi SMA belum dikonfigurasi.']);
        }

        $registration = Registration::query()
            ->where('user_id', $request->user()->id)
            ->where('verification_status', 'verified')
            ->with(['student', 'studentParent'])
            ->latest()
            ->first();

        if ($registration === null) {
            return back()->withErrors(['conversion' => 'Konversi hanya tersedia setelah data SMP terverifikasi.']);
        }

        $plainToken = Str::random(64);
        DB::transaction(function () use ($registration, $plainToken): void {
            ConversionToken::query()
                ->where('registration_id', $registration->id)
                ->whereNull('consumed_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            ConversionToken::create([
                'registration_id' => $registration->id,
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => now()->addHours(24),
            ]);
        });

        $url = rtrim($targetUrl, '/').'/konversi?token='.rawurlencode($plainToken);

        return back()->with('conversion_url', $url)
            ->with('status', 'Tautan konversi dibuat. Tautan berlaku 24 jam dan hanya bisa digunakan sekali.');
    }

    public function previewConversionToken(Request $request): JsonResponse
    {
        return $this->conversionTokenResponse($request, false);
    }

    public function redeemConversionToken(Request $request): JsonResponse
    {
        return $this->conversionTokenResponse($request, true);
    }

    private function conversionTokenResponse(Request $request, bool $consume): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'alpha_num', 'size:64'],
        ]);
        $tokenHash = hash('sha256', $data['token']);

        return DB::transaction(function () use ($tokenHash, $consume): JsonResponse {
            $conversionToken = ConversionToken::query()
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if ($conversionToken === null) {
                return response()->json(['message' => 'Tautan konversi tidak valid.'], 404);
            }
            if ($conversionToken->consumed_at !== null || $conversionToken->revoked_at !== null || $conversionToken->expires_at->isPast()) {
                return response()->json(['message' => 'Tautan konversi telah kedaluwarsa atau digunakan.'], 410);
            }

            $registration = $conversionToken->registration()
                ->with(['student', 'studentParent', 'user'])
                ->firstOrFail();
            if ($registration->verification_status !== 'verified') {
                return response()->json(['message' => 'Data SMP belum terverifikasi.'], 403);
            }

            if ($consume) {
                $conversionToken->update(['consumed_at' => now()]);
            }

            return response()->json([
                'data' => [
                    'source_registration_number' => $registration->registration_number,
                    'user_email' => $registration->user->email,
                    'user_phone' => $registration->user->phone,
                    'student' => [
                        'full_name' => $registration->student->full_name,
                        'nik' => $registration->student->nik,
                        'nisn' => $registration->student->nisn,
                    ],
                    'parents' => [
                        'mother_name' => $registration->studentParent?->mother_name,
                        'mother_nik' => $registration->studentParent?->mother_nik,
                        'mother_job' => $registration->studentParent?->mother_job,
                        'mother_phone' => $registration->studentParent?->mother_phone,
                        'father_name' => $registration->studentParent?->father_name,
                        'father_nik' => $registration->studentParent?->father_nik,
                        'father_job' => $registration->studentParent?->father_job,
                        'father_phone' => $registration->studentParent?->father_phone,
                    ],
                    'form_data' => $registration->form_data ?? [],
                ],
            ]);
        });
    }

    public function store(StoreRegistrationRequest $request): JsonResponse
    {
        $data = $request->validated();
        $storedPaths = [];
        $documents = [
            'doc_akta' => 'akta',
            'doc_kk' => 'kk',
            'doc_ijazah_skl' => 'ijazah_skl',
            'doc_rapor' => 'rapor',
        ];

        try {
            $registration = DB::transaction(function () use ($data, $request, $documents, &$storedPaths): Registration {
                $registration = Registration::create([
                    'user_id' => $request->user()->id,
                    'status' => 'pending',
                ]);

                $registration->student()->create([
                    'full_name' => $data['full_name'],
                    'nik' => $data['nik'],
                    'nisn' => $data['nisn'],
                ]);

                $registration->studentParent()->create([
                    'mother_name' => $data['mother_name'],
                    'mother_nik' => $data['mother_nik'],
                    'mother_job' => $data['mother_job'],
                    'mother_phone' => $data['mother_phone'],
                    'father_name' => $data['father_name'],
                    'father_nik' => $data['father_nik'],
                    'father_job' => $data['father_job'],
                    'father_phone' => $data['father_phone'],
                ]);

                foreach ($data['scores'] as $score) {
                    $registration->scores()->create($score);
                }

                foreach ($documents as $input => $type) {
                    $file = $request->file($input);
                    $path = $file->store("registrations/{$registration->id}/documents", 'local');

                    if ($path === false) {
                        throw new RuntimeException("Unable to store registration document: {$type}");
                    }

                    $storedPaths[] = $path;
                    $registration->documents()->create([
                        'document_type' => $type,
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }

                return $registration;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);

            throw $exception;
        }

        return response()->json([
            'message' => 'Registration submitted successfully.',
            'data' => [
                'registration_id' => $registration->id,
                'status' => $registration->status,
                'documents' => $registration->documents()
                    ->get(['document_type', 'file_path'])
                    ->map(fn ($document) => [
                        'type' => $document->document_type,
                        'file_path' => $document->file_path,
                    ]),
            ],
        ], 201);
    }

    private function formSections(): array
    {
        return [
            [
                'title' => 'Data calon peserta didik',
                'fields' => [
                    ['name' => 'full_name', 'label' => 'Nama lengkap sesuai akta', 'required' => true],
                    ['name' => 'gender', 'label' => 'Jenis kelamin', 'type' => 'select', 'options' => ['Laki-laki', 'Perempuan'], 'required' => true],
                    ['name' => 'nisn', 'label' => 'NISN (10 digit)', 'required' => true, 'inputmode' => 'numeric'],
                    ['name' => 'nik', 'label' => 'NIK calon peserta (16 digit)', 'required' => true, 'inputmode' => 'numeric'],
                    ['name' => 'family_card_number', 'label' => 'Nomor Kartu Keluarga (16 digit)', 'required' => true, 'inputmode' => 'numeric'],
                    ['name' => 'birth_place', 'label' => 'Tempat lahir', 'required' => true],
                    ['name' => 'birth_date', 'label' => 'Tanggal lahir', 'type' => 'date', 'required' => true],
                    ['name' => 'religion', 'label' => 'Agama', 'required' => true],
                    ['name' => 'birth_order', 'label' => 'Anak ke-', 'type' => 'number', 'required' => true],
                    ['name' => 'sibling_count', 'label' => 'Jumlah saudara kandung', 'type' => 'number', 'required' => true],
                    ['name' => 'height_cm', 'label' => 'Tinggi badan (cm)', 'type' => 'number'],
                    ['name' => 'weight_kg', 'label' => 'Berat badan (kg)', 'type' => 'number'],
                    ['name' => 'previous_school', 'label' => 'Sekolah asal', 'required' => true],
                    ['name' => 'previous_school_address', 'label' => 'Alamat sekolah asal'],
                ],
            ],
            [
                'title' => 'Alamat tempat tinggal',
                'fields' => [
                    ['name' => 'address', 'label' => 'Alamat lengkap', 'type' => 'textarea', 'required' => true],
                    ['name' => 'hamlet', 'label' => 'Dusun / lingkungan'],
                    ['name' => 'village', 'label' => 'Desa / kelurahan', 'required' => true],
                    ['name' => 'district', 'label' => 'Kecamatan', 'required' => true],
                    ['name' => 'regency', 'label' => 'Kabupaten / kota', 'required' => true],
                    ['name' => 'province', 'label' => 'Provinsi', 'required' => true],
                    ['name' => 'postal_code', 'label' => 'Kode pos', 'inputmode' => 'numeric'],
                ],
            ],
            [
                'title' => 'Data orang tua / wali',
                'fields' => [
                    ['name' => 'father_name', 'label' => 'Nama ayah', 'required' => true],
                    ['name' => 'father_nik', 'label' => 'NIK ayah (16 digit)', 'required' => true, 'inputmode' => 'numeric'],
                    ['name' => 'father_job', 'label' => 'Pekerjaan ayah', 'required' => true],
                    ['name' => 'father_education', 'label' => 'Pendidikan terakhir ayah'],
                    ['name' => 'father_phone', 'label' => 'Nomor telepon ayah', 'required' => true, 'type' => 'tel'],
                    ['name' => 'mother_name', 'label' => 'Nama ibu', 'required' => true],
                    ['name' => 'mother_nik', 'label' => 'NIK ibu (16 digit)', 'required' => true, 'inputmode' => 'numeric'],
                    ['name' => 'mother_job', 'label' => 'Pekerjaan ibu', 'required' => true],
                    ['name' => 'mother_education', 'label' => 'Pendidikan terakhir ibu'],
                    ['name' => 'mother_phone', 'label' => 'Nomor telepon ibu', 'required' => true, 'type' => 'tel'],
                    ['name' => 'guardian_name', 'label' => 'Nama wali (jika ada)'],
                    ['name' => 'guardian_phone', 'label' => 'Nomor telepon wali', 'type' => 'tel'],
                    ['name' => 'parent_email', 'label' => 'Email orang tua', 'type' => 'email'],
                    ['name' => 'monthly_income', 'label' => 'Kisaran penghasilan orang tua'],
                ],
            ],
            [
                'title' => 'Informasi tambahan',
                'fields' => [
                    ['name' => 'special_needs', 'label' => 'Memiliki kebutuhan khusus?', 'type' => 'select', 'options' => ['0' => 'Tidak', '1' => 'Ya'], 'required' => true],
                    ['name' => 'special_needs_detail', 'label' => 'Keterangan kebutuhan khusus'],
                    ['name' => 'medical_history', 'label' => 'Memiliki riwayat kesehatan penting?', 'type' => 'select', 'options' => ['0' => 'Tidak', '1' => 'Ya'], 'required' => true],
                    ['name' => 'medical_history_detail', 'label' => 'Keterangan riwayat kesehatan'],
                    ['name' => 'achievements', 'label' => 'Prestasi yang pernah diraih', 'type' => 'textarea'],
                    ['name' => 'information_source', 'label' => 'Mengetahui informasi sekolah dari'],
                    ['name' => 'uniform_size', 'label' => 'Ukuran seragam'],
                ],
            ],
        ];
    }
}
