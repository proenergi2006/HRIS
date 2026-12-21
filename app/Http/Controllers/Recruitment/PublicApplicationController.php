<?php

namespace App\Http\Controllers\Recruitment;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\JobRequisition;
use App\Models\Master\BloodType;
use App\Models\Master\EducationLevel;
use App\Models\Master\MaritalStatus;
use App\Models\Master\Religion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Formulir Lamaran Kerja ProEnergi — publik (tanpa login), tahap awal rekrutmen.
 * Hanya Page 1 (data diri) + Page 2 (keluarga, pendidikan, pengalaman, kontak darurat).
 * Tidak ada upload dokumen & rekening/BPJS — itu diminta lewat "form lanjutan" setelah
 * kandidat diterima dan dikonversi jadi karyawan.
 */
class PublicApplicationController extends Controller
{
    public const SOURCE = 'Formulir Lamaran Online';

    /**
     * Baris Latar Belakang Keluarga persis format HR: kode => [relation, sequence, label].
     * "Anak Ke-N" pertama = saudara kandung termasuk pelamar; blok kedua = anak pelamar sendiri.
     */
    public static function familyRows(): array
    {
        $rows = [
            'father' => ['father', 1, 'Ayah'],
            'mother' => ['mother', 1, 'Ibu'],
        ];
        foreach (range(1, 5) as $i) {
            $rows["sibling_$i"] = ['sibling', $i, "Anak Ke-$i"];
        }
        $rows['spouse'] = ['spouse', 1, 'Pasangan'];
        foreach (range(1, 3) as $i) {
            $rows["child_$i"] = ['child', $i, "Anak Ke-$i"];
        }

        return $rows;
    }

    public function show()
    {
        return view('recruitment.public.apply', [
            'requisitions'    => JobRequisition::where('status', 'approved')->with('company')->orderBy('title')->get(),
            'maritalStatuses' => MaritalStatus::where('is_active', true)->orderBy('sort_order')->get(),
            'religions'       => Religion::where('is_active', true)->orderBy('sort_order')->get(),
            'bloodTypes'      => BloodType::where('is_active', true)->orderBy('sort_order')->get(),
            'eduLevels'       => EducationLevel::where('is_active', true)->orderBy('sort_order')->get(),
            'familyRows'      => self::familyRows(),
        ]);
    }

    public function store(Request $request)
    {
        // Honeypot sederhana — bot biasanya mengisi semua field.
        if ($request->filled('website')) {
            return redirect()->route('lamaran.success');
        }

        foreach (['expected_salary', 'ktp_number', 'npwp_number'] as $f) {
            if ($request->filled($f)) {
                $request->merge([$f => preg_replace('/\D/', '', (string) $request->input($f))]);
            }
        }

        $familyKeys = array_keys(self::familyRows());

        $rules = [
            'job_requisition_id'         => 'nullable|exists:job_requisitions,id',
            'applied_position'           => 'required_without:job_requisition_id|nullable|string|max:150',
            'name'                       => 'required|string|max:150',
            'email'                      => 'required|email|max:150',
            'phone'                      => 'required|string|max:30',
            'expected_salary'            => 'nullable|integer|min:0',

            'gender'                     => 'required|in:L,P',
            'birth_place'                => 'required|string|max:100',
            'birth_date'                 => 'required|date|before:today',
            'marital_status_id'          => 'nullable|exists:marital_statuses,id',
            'religion_id'                => 'nullable|exists:religions,id',
            'blood_type_id'              => 'nullable|exists:blood_types,id',
            'ktp_number'                 => 'required|digits:16',
            'npwp_number'                => 'nullable|string|max:30',
            'ktp_address'                => 'required|string|max:255',
            'ktp_city'                   => 'required|string|max:100',
            'domicile_address'           => 'nullable|string|max:255',
            'domicile_city'              => 'nullable|string|max:100',

            // 2 kontak darurat wajib sejak tahap awal (interview), bukan setelah diterima.
            'emergency_contact_name'      => 'required|string|max:120',
            'emergency_contact_relation'  => 'required|string|max:60',
            'emergency_contact_phone'     => 'required|string|max:30',
            'emergency_contact2_name'     => 'required|string|max:120',
            'emergency_contact2_relation' => 'required|string|max:60',
            'emergency_contact2_phone'    => 'required|string|max:30',

            // Penjamin (opsional — ubah ke required bila HR mewajibkan).
            'guarantor_name'     => 'nullable|string|max:120',
            'guarantor_relation' => 'nullable|string|max:60',
            'guarantor_phone'    => 'nullable|string|max:30',
            'guarantor_address'  => 'nullable|string|max:255',

            'family'                     => 'nullable|array',

            'educations'                    => 'nullable|array|max:10',
            'educations.*.education_level'   => 'nullable|string|max:50',
            'educations.*.major'             => 'nullable|string|max:150',
            'educations.*.institution'       => 'nullable|string|max:200',
            'educations.*.graduation_year'   => 'nullable|integer|min:1960|max:' . (date('Y') + 6),
            'educations.*.gpa'               => 'nullable|numeric|min:0|max:100',

            'experiences'                    => 'nullable|array|max:10',
            'experiences.*.company_name'     => 'nullable|string|max:200',
            'experiences.*.job_title'        => 'nullable|string|max:150',
            'experiences.*.start_date'       => 'nullable|date',
            'experiences.*.end_date'         => 'nullable|date',
            'experiences.*.last_salary'      => 'nullable|string|max:20',
            'experiences.*.job_description'  => 'nullable|string|max:2000',
            'experiences.*.reason_for_leaving' => 'nullable|string|max:255',
            'experiences.*.reference_name'   => 'nullable|string|max:120',
            'experiences.*.reference_phone'  => 'nullable|string|max:30',

            'skills'                         => 'nullable|string|max:1000',
            'declaration'                    => 'accepted',
        ];

        foreach ($familyKeys as $k) {
            $rules["family.$k.name"]        = 'nullable|string|max:150';
            $rules["family.$k.birth_place"] = 'nullable|string|max:100';
            $rules["family.$k.birth_date"]  = 'nullable|date';
            $rules["family.$k.gender"]      = 'nullable|in:L,P';
            $rules["family.$k.education"]   = 'nullable|string|max:50';
            $rules["family.$k.occupation"]  = 'nullable|string|max:100';
        }

        $data = $request->validate($rules, [
            'declaration.accepted'              => 'Anda harus menyatakan bahwa data yang diisi benar.',
            'applied_position.required_without' => 'Pilih lowongan atau isi posisi yang dilamar.',
            'ktp_number.digits'                 => 'No. KTP harus 16 digit.',
            'emergency_contact_name.required'      => 'Kontak darurat 1 wajib diisi.',
            'emergency_contact_relation.required'  => 'Hubungan kontak darurat 1 wajib diisi.',
            'emergency_contact_phone.required'     => 'No. HP kontak darurat 1 wajib diisi.',
            'emergency_contact2_name.required'     => 'Kontak darurat 2 wajib diisi.',
            'emergency_contact2_relation.required' => 'Hubungan kontak darurat 2 wajib diisi.',
            'emergency_contact2_phone.required'    => 'No. HP kontak darurat 2 wajib diisi.',
        ]);

        $candidate = DB::transaction(function () use ($data) {
            $candidate = Candidate::create([
                'job_requisition_id' => $data['job_requisition_id'] ?? null,
                'applied_position'   => $data['applied_position'] ?? null,
                'name'               => $data['name'],
                'email'              => $data['email'],
                'phone'              => $data['phone'],
                'expected_salary'    => $data['expected_salary'] ?? null,
                'source'             => self::SOURCE,
                'status'             => 'applied',
            ]);

            $candidate->preEmployment()->create(collect($data)->only([
                'gender', 'birth_place', 'birth_date', 'marital_status_id', 'religion_id', 'blood_type_id',
                'ktp_number', 'npwp_number', 'ktp_address', 'ktp_city', 'domicile_address', 'domicile_city',
                'emergency_contact_name', 'emergency_contact_relation', 'emergency_contact_phone',
                'emergency_contact2_name', 'emergency_contact2_relation', 'emergency_contact2_phone',
                'guarantor_name', 'guarantor_relation', 'guarantor_phone', 'guarantor_address',
            ])->all());

            // Data keluarga — baris tanpa nama dilewati.
            foreach (self::familyRows() as $code => [$relation, $seq]) {
                $row = $data['family'][$code] ?? [];
                if (trim((string) ($row['name'] ?? '')) === '') {
                    continue;
                }
                $candidate->familyMembers()->create([
                    'relation'    => $relation,
                    'sequence'    => $seq,
                    'name'        => trim($row['name']),
                    'birth_place' => $row['birth_place'] ?? null,
                    'birth_date'  => $row['birth_date'] ?? null,
                    'gender'      => $row['gender'] ?? null,
                    'education'   => $row['education'] ?? null,
                    'occupation'  => $row['occupation'] ?? null,
                ]);
            }

            foreach ($data['educations'] ?? [] as $e) {
                if (! empty($e['institution']) || ! empty($e['education_level'])) {
                    $candidate->educations()->create($e);
                }
            }

            foreach ($data['experiences'] ?? [] as $x) {
                if (empty($x['company_name'])) {
                    continue;
                }
                $x['last_salary'] = isset($x['last_salary']) && $x['last_salary'] !== ''
                    ? (int) preg_replace('/\D/', '', $x['last_salary']) : null;
                $candidate->experiences()->create($x);
            }

            foreach (preg_split('/[,\n]+/', (string) ($data['skills'] ?? '')) as $name) {
                $name = trim($name);
                if ($name !== '') {
                    $candidate->skills()->create(['name' => mb_substr($name, 0, 150)]);
                }
            }

            return $candidate;
        });

        // Checklist pre-employment disiapkan supaya HR bisa langsung memprosesnya.
        CandidatePreEmploymentController::materialize($candidate->fresh());

        return redirect()->route('lamaran.success');
    }

    public function success()
    {
        return view('recruitment.public.success');
    }
}
