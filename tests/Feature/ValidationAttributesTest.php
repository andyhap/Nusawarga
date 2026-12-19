<?php

use App\Domain\Bansos\Models\BansosProgram;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Keuangan\Models\DuesType;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;

test('semua atribut FormRequest memiliki label bahasa Indonesia di berkas validasi', function (): void {
    /** @var array<string, mixed> $validation */
    $validation = require lang_path('id/validation.php');

    /** @var array<string, string> $globalAttributes */
    $globalAttributes = is_array($validation['attributes'] ?? null) ? $validation['attributes'] : [];

    $dummyUser = new User;
    $dummyRoute = new class extends Route
    {
        public function __construct()
        {
            parent::__construct('POST', '/test', []);
        }

        public function parameter($name, $default = null): mixed
        {
            return match ($name) {
                'user' => new User,
                'bansosProgram' => new BansosProgram,
                'documentType' => new DocumentType,
                'duesType' => new DuesType,
                'resident' => new Resident,
                default => $default,
            };
        }
    };
    $missing = [];

    foreach (File::allFiles(app_path('Http/Requests')) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $relative = str_replace(
            [app_path('Http/Requests').DIRECTORY_SEPARATOR, '.php', DIRECTORY_SEPARATOR],
            ['', '', '\\'],
            $file->getPathname(),
        );

        $class = 'App\\Http\\Requests\\'.$relative;

        if (! is_subclass_of($class, FormRequest::class)) {
            continue;
        }

        /** @var FormRequest $request */
        $request = new $class;
        $request->setUserResolver(static fn (): User => $dummyUser);
        $request->setRouteResolver(static fn (): Route => $dummyRoute);

        /** @var array<string, mixed> $rules */
        $rules = method_exists($request, 'rules') ? $request->rules() : [];
        $localAttributes = $request->attributes();

        foreach (array_keys($rules) as $attribute) {
            if (! array_key_exists($attribute, $globalAttributes) && ! array_key_exists($attribute, $localAttributes)) {
                $missing[] = "{$relative}: {$attribute}";
            }
        }
    }

    expect($missing)->toBe([]);
});

test('pesan validasi bawaan bahasa Indonesia memakai label atribut bukan nama kolom mentah', function (): void {
    $validator = Validator::make(
        [
            'applicant_resident_public_id' => 'pendek',
            'is_pinned' => 'bukan-boolean',
        ],
        [
            'applicant_resident_public_id' => ['required', 'string', 'size:26'],
            'is_pinned' => ['boolean'],
        ],
    );

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->first('applicant_resident_public_id'))
        ->toBe('Pemohon harus terdiri dari 26 karakter.')
        ->not->toContain('applicant resident public id');
    expect($validator->errors()->first('is_pinned'))
        ->toBe('Status semat harus bernilai benar atau salah.')
        ->not->toContain('is pinned');
});
