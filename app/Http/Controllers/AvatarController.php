<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Support\Facades\Storage;

/** Foto profil untuk avatar (dashboard, header, pencarian). Nama + foto memang terlihat antar-rekan kerja. */
class AvatarController extends Controller
{
    public function show(Employee $employee)
    {
        abort_unless($employee->photo && Storage::disk('local')->exists($employee->photo), 404);

        return Storage::disk('local')->response($employee->photo, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
