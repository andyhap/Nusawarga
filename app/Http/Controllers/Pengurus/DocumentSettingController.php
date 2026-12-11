<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Dokumen\Actions\UpdateDocumentSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\UpdateDocumentSettingsRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class DocumentSettingController extends Controller
{
    public function update(
        UpdateDocumentSettingsRequest $request,
        UpdateDocumentSettings $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{
         *   letter_number_format: string,
         *   rt_name: string,
         *   rw_name: string,
         *   kelurahan_name: string,
         *   kecamatan_name: string,
         *   kabupaten_name: string,
         *   letterhead_address: string,
         *   pickup_instructions: string
         * } $validated */
        $validated = $request->validated();

        $action->execute($validated, $actor);

        return to_route('pengurus.jenis-surat.index')
            ->with('success', 'Pengaturan surat dan kop RT berhasil disimpan.');
    }
}
