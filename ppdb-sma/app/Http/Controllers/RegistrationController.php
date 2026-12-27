<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOnlineRegistrationRequest;
use App\Models\Registration;
use App\Models\SelectionPathway;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class RegistrationController extends Controller
{
    private const ONLINE_DOCUMENTS = [
        'family_card' => 'family_card',
        'school_certificate' => 'school_certificate',
        'kip' => 'kip_card',
        'sktm' => 'sktm',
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

    public function conversionForm(Request $request): View|RedirectResponse
    {
        $token = $request->query('token');
        if (! is_string($token) || ! preg_match('/^[A-Za-z0-9]{64}$/', $token)) {
            return redirect()->route('registration.dashboard')
                ->withErrors(['conversion' => 'Tautan konversi tidak valid.']);
        }

        return view('registration.convert', compact('token'));
    }

    public function convertFromSmp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'alpha_num', 'size:64'],
            'full_name' => ['required', 'string', 'max:150'],
        ]);
        $tokenHash = hash('sha256', $data['token']);
        $existing = Registration::query()->where('source_conversion_hash', $tokenHash)->first();
        if ($existing !== null) {
            abort_unless($existing->user_id === $request->user()->id, 403);

            return redirect()->route('registration.dashboard')
                ->with('status', 'Data siswa dari SMP sudah dikonversi sebelumnya.');
        }
        if (Registration::query()
            ->where('user_id', $request->user()->id)
            ->where('academic_year', now()->year)
            ->exists()) {
            return back()->withErrors(['conversion' => 'Akun ini sudah memiliki pendaftaran SMA untuk tahun berjalan.'])
                ->withInput();
        }

        $pathway = SelectionPathway::query()
            ->where('code', 'smp_conversion')
            ->where('active', true)
            ->first();
        if ($pathway === null) {
            return back()->withErrors(['conversion' => 'Jalur khusus konversi SMP belum dibuka oleh admin SMA.'])
                ->withInput();
        }

        $apiUrl = config('services.ppdb_smp_api_url');
        if (! is_string($apiUrl) || $apiUrl === '') {
            return back()->withErrors(['conversion' => 'Alamat API SMP belum dikonfigurasi.'])->withInput();
        }

        try {
            $preview = Http::acceptJson()
                ->timeout(10)
                ->post(rtrim($apiUrl, '/').'/api/konversi/preview', ['token' => $data['token']]);
        } catch (ConnectionException $exception) {
            report($exception);

            return back()->withErrors(['conversion' => 'Aplikasi SMP tidak dapat dijangkau. Coba lagi nanti.'])
                ->withInput();
        }

        if (! $preview->successful()) {
            return back()->withErrors(['conversion' => 'Tautan konversi tidak valid, kedaluwarsa, atau sudah digunakan.'])
                ->withInput();
        }

        $source = $preview->json('data');
        if (! is_array($source)
            || ! is_array($source['student'] ?? null)
            || ! is_array($source['form_data'] ?? null)
            || ! isset($source['student']['full_name'], $source['student']['nik'], $source['student']['nisn'], $source['user_email'])) {
            throw new \UnexpectedValueException('The SMP conversion API returned an invalid response.');
        }

        $normalize = static fn (string $value): string => mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $value)));
        if ($normalize((string) $source['student']['full_name']) !== $normalize($data['full_name'])) {
            return back()->withErrors(['full_name' => 'Nama tidak cocok dengan data terverifikasi di SMP.'])
                ->withInput();
        }
        if ($normalize((string) $source['user_email']) !== $normalize($request->user()->email)) {
            return back()->withErrors(['conversion' => 'Masuk menggunakan email akun SMP yang sama untuk melanjutkan.'])
                ->withInput();
        }

        $profile = $source['form_data'];
        $student = $source['student'];
        $parents = $source['parents'] ?? [];
        try {
            $registration = DB::transaction(function () use ($data, $apiUrl, $pathway, $request, $source, $profile, $student, $parents, $tokenHash): Registration {
                $registration = Registration::create([
                    'user_id' => $request->user()->id,
                    'registration_number' => null,
                    'academic_year' => (string) now()->year,
                    'pathway' => $pathway->name,
                    'selection_pathway_id' => $pathway->id,
                    'source_conversion_hash' => $tokenHash,
                    'form_data' => [
                        'full_name' => $student['full_name'],
                        'gender' => $profile['gender'] ?? '',
                        'nisn' => $student['nisn'],
                        'nik' => $student['nik'],
                        'birth_place' => $profile['birth_place'] ?? '',
                        'birth_date' => $profile['birth_date'] ?? '',
                        'religion' => $profile['religion'] ?? '',
                        'email' => $request->user()->email,
                        'phone' => $request->user()->phone ?? $source['user_phone'] ?? '',
                        'address' => $profile['address'] ?? '',
                        'village' => $profile['village'] ?? '',
                        'district' => $profile['district'] ?? '',
                        'regency' => $profile['regency'] ?? '',
                        'province' => $profile['province'] ?? '',
                        'postal_code' => $profile['postal_code'] ?? '',
                        'previous_school' => 'SMP Alfa Ali-Masykur',
                        'previous_school_address' => $profile['previous_school_address'] ?? '',
                        'mother_name' => $parents['mother_name'] ?? '',
                        'mother_nik' => $parents['mother_nik'] ?? '',
                        'mother_job' => $parents['mother_job'] ?? '',
                        'mother_phone' => $parents['mother_phone'] ?? '',
                        'father_name' => $parents['father_name'] ?? '',
                        'father_nik' => $parents['father_nik'] ?? '',
                        'father_job' => $parents['father_job'] ?? '',
                        'father_phone' => $parents['father_phone'] ?? '',
                        'using_kip' => '0',
                        'special_needs' => (string) ($profile['special_needs'] ?? '0'),
                        'special_needs_detail' => $profile['special_needs_detail'] ?? '',
                        'source_registration_number' => $source['source_registration_number'] ?? '',
                    ],
                    'status' => 'converted_pending_documents',
                    'verification_status' => 'pending',
                    'selection_result' => 'pending',
                    'readmission_status' => 'not_started',
                ]);
                $registration->forceFill([
                    'registration_number' => sprintf('SMA-%d-%06d', now()->year, $registration->id),
                ])->save();
                $registration->student()->create([
                    'full_name' => $student['full_name'],
                    'nik' => $student['nik'],
                    'nisn' => $student['nisn'],
                ]);
                $registration->studentParent()->create([
                    'mother_name' => $parents['mother_name'] ?? null,
                    'mother_nik' => $parents['mother_nik'] ?? null,
                    'mother_job' => $parents['mother_job'] ?? null,
                    'mother_phone' => $parents['mother_phone'] ?? null,
                    'father_name' => $parents['father_name'] ?? null,
                    'father_nik' => $parents['father_nik'] ?? null,
                    'father_job' => $parents['father_job'] ?? null,
                    'father_phone' => $parents['father_phone'] ?? null,
                ]);

                $redeemed = Http::acceptJson()
                    ->timeout(10)
                    ->post(rtrim($apiUrl, '/').'/api/konversi/redeem', ['token' => $data['token']]);
                if (! $redeemed->successful()) {
                    throw ValidationException::withMessages([
                        'conversion' => 'Tautan konversi sudah digunakan atau tidak lagi berlaku.',
                    ]);
                }

                $redeemedSource = $redeemed->json('data');
                if (! is_array($redeemedSource)
                    || ! is_array($redeemedSource['student'] ?? null)
                    || ! is_array($redeemedSource['form_data'] ?? null)
                    || ($redeemedSource['source_registration_number'] ?? null) !== ($source['source_registration_number'] ?? null)
                    || ($redeemedSource['student']['full_name'] ?? null) !== ($student['full_name'] ?? null)
                    || ($redeemedSource['user_email'] ?? null) !== ($source['user_email'] ?? null)) {
                    throw new \UnexpectedValueException('The SMP conversion API returned an inconsistent response.');
                }

                return $registration;
            });
        } catch (ConnectionException $exception) {
            report($exception);

            return back()->withErrors(['conversion' => 'Aplikasi SMP tidak dapat dijangkau. Tautan belum dapat diproses.'])
                ->withInput();
        }

        Mail::raw(
            "Data pendaftaran dari SMP berhasil dikonversi ke SMA.\nNomor peserta: {$registration->registration_number}\nLengkapi dokumen yang masih kurang melalui dashboard.",
            fn ($message) => $message->to($request->user()->email)->subject('Konversi pendaftaran SPMB SMA'),
        );

        return redirect()->route('registration.dashboard')
            ->with('status', "Data berhasil dikonversi. Nomor peserta SMA: {$registration->registration_number}");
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
                    'registration_number' => sprintf('SMA-%d-%06d', now()->year, $registration->id),
                ])->save();

                $registration->student()->create([
                    'full_name' => $data['form_data']['full_name'],
                    'nik' => $data['form_data']['nik'],
                    'nisn' => $data['form_data']['nisn'],
                ]);

                $registration->studentParent()->create([
                    'mother_name' => $data['form_data']['mother_name'],
                    'mother_nik' => $data['form_data']['mother_nik'] ?? null,
                    'mother_job' => $data['form_data']['mother_job'] ?? null,
                    'mother_phone' => $data['form_data']['mother_phone'],
                    'father_name' => $data['form_data']['father_name'],
                    'father_nik' => $data['form_data']['father_nik'] ?? null,
                    'father_job' => $data['form_data']['father_job'] ?? null,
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
            "Pendaftaran SPMB SMA berhasil dikirim.\nNomor peserta: {$registration->registration_number}\nPantau status melalui dashboard pendaftar.",
            fn ($message) => $message->to($request->user()->email)->subject('Pendaftaran SPMB SMA diterima'),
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

    public function submitMissingDocuments(Request $request): RedirectResponse
    {
        $registration = Registration::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->firstOrFail();
        $documentTypes = [
            'family_card' => 'family_card',
            'school_certificate' => 'school_certificate',
            'kip' => 'kip_card',
            'sktm' => 'sktm',
        ];
        $rules = ['documents' => ['nullable', 'array']];
        foreach ($documentTypes as $field => $type) {
            $alreadyUploaded = $registration->documents()->where('document_type', $type)->exists();
            $rules["documents.{$field}"] = [
                $alreadyUploaded || in_array($field, ['kip', 'sktm'], true) ? 'nullable' : 'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ];
        }
        $request->validate($rules);
        $storedPaths = [];
        $oldPaths = [];

        try {
            DB::transaction(function () use ($documentTypes, $registration, $request, &$storedPaths, &$oldPaths): void {
                foreach ($documentTypes as $field => $type) {
                    $file = $request->file("documents.{$field}");
                    if ($file === null) {
                        continue;
                    }

                    $existing = $registration->documents()->where('document_type', $type)->first();
                    if ($existing?->file_path !== null) {
                        $oldPaths[] = $existing->file_path;
                    }
                    $path = $file->store("registrations/{$registration->id}/documents", 'local');
                    if ($path === false) {
                        throw new RuntimeException("Unable to store registration document: {$type}");
                    }
                    $storedPaths[] = $path;

                    $registration->documents()->updateOrCreate(
                        ['document_type' => $type],
                        [
                            'file_path' => $path,
                            'original_name' => $file->getClientOriginalName(),
                            'mime_type' => $file->getMimeType(),
                            'file_size' => $file->getSize(),
                            'verification_status' => 'pending',
                            'verification_note' => null,
                            'verified_by' => null,
                            'verified_at' => null,
                        ],
                    );
                }

                $registration->update(['verification_status' => 'pending']);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);

            throw $exception;
        }

        Storage::disk('local')->delete($oldPaths);

        return back()->with('status', 'Dokumen tambahan berhasil dikirim dan menunggu verifikasi.');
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

    private function formSections(): array
    {
        return [
            [
                'title' => 'Data calon peserta didik',
                'fields' => [
                    ['name' => 'full_name', 'label' => 'Nama lengkap sesuai dokumen', 'required' => true],
                    ['name' => 'gender', 'label' => 'Jenis kelamin', 'type' => 'select', 'options' => ['Laki-laki', 'Perempuan'], 'required' => true],
                    ['name' => 'nisn', 'label' => 'NISN (10 digit)', 'required' => true, 'inputmode' => 'numeric'],
                    ['name' => 'nik', 'label' => 'NIK calon peserta (16 digit)', 'required' => true, 'inputmode' => 'numeric'],
                    ['name' => 'birth_place', 'label' => 'Tempat lahir', 'required' => true],
                    ['name' => 'birth_date', 'label' => 'Tanggal lahir', 'type' => 'date', 'required' => true],
                    ['name' => 'religion', 'label' => 'Agama', 'required' => true],
                    ['name' => 'email', 'label' => 'Email calon peserta', 'type' => 'email', 'required' => true],
                    ['name' => 'phone', 'label' => 'Nomor WhatsApp peserta', 'type' => 'tel', 'required' => true],
                    ['name' => 'previous_school', 'label' => 'Sekolah asal', 'required' => true],
                    ['name' => 'previous_school_address', 'label' => 'Alamat sekolah asal'],
                    ['name' => 'height_cm', 'label' => 'Tinggi badan (cm)', 'type' => 'number'],
                    ['name' => 'weight_kg', 'label' => 'Berat badan (kg)', 'type' => 'number'],
                    ['name' => 'distance_to_school_km', 'label' => 'Jarak ke sekolah (km)', 'type' => 'number'],
                    ['name' => 'transportation', 'label' => 'Transportasi ke sekolah'],
                    ['name' => 'special_needs', 'label' => 'Memiliki kebutuhan khusus?', 'type' => 'select', 'options' => ['0' => 'Tidak', '1' => 'Ya'], 'required' => true],
                    ['name' => 'special_needs_detail', 'label' => 'Keterangan kebutuhan khusus'],
                    ['name' => 'using_kip', 'label' => 'Memiliki KIP?', 'type' => 'select', 'options' => ['0' => 'Tidak', '1' => 'Ya'], 'required' => true],
                    ['name' => 'kip_number', 'label' => 'Nomor KIP'],
                ],
            ],
            [
                'title' => 'Alamat tempat tinggal',
                'fields' => [
                    ['name' => 'address', 'label' => 'Alamat lengkap', 'type' => 'textarea', 'required' => true],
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
                    ['name' => 'father_nik', 'label' => 'NIK ayah (jika diminta)', 'inputmode' => 'numeric'],
                    ['name' => 'father_job', 'label' => 'Pekerjaan ayah'],
                    ['name' => 'father_phone', 'label' => 'Nomor telepon ayah', 'type' => 'tel', 'required' => true],
                    ['name' => 'mother_name', 'label' => 'Nama ibu', 'required' => true],
                    ['name' => 'mother_nik', 'label' => 'NIK ibu (jika diminta)', 'inputmode' => 'numeric'],
                    ['name' => 'mother_job', 'label' => 'Pekerjaan ibu'],
                    ['name' => 'mother_phone', 'label' => 'Nomor telepon ibu', 'type' => 'tel', 'required' => true],
                    ['name' => 'monthly_income', 'label' => 'Kisaran penghasilan orang tua'],
                ],
            ],
        ];
    }
}
