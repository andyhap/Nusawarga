<?php

use App\Domain\Dokumen\Actions\CreateDocumentType;
use App\Domain\Dokumen\Enums\AttachmentPolicy;
use App\Domain\Dokumen\Models\DocumentTemplate;
use App\Domain\Dokumen\Models\DocumentType;
use App\Domain\Dokumen\Services\LetterNumberFormatter;
use App\Domain\Dokumen\Services\TemplateRenderer;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Shared\Html\HtmlSanitizer;
use App\Domain\Shared\Models\AppSetting;
use App\Domain\Shared\Settings\AppSettings;
use App\Models\User;
use Database\Seeders\DocumentTypeSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function createSampleDocumentType(?User $actor = null, string $code = 'DOM', string $name = 'Surat Keterangan Domisili'): DocumentType
{
    $owner = $actor ?? User::factory()->sekretaris()->create();

    return app(CreateDocumentType::class)->execute([
        'code' => $code,
        'name' => $name,
        'description' => 'Keterangan domisili warga RT 66.',
        'attachment_policy' => AttachmentPolicy::Optional,
        'is_active' => true,
    ], $owner);
}

test('warga dan bendahara ditolak (403) pada semua endpoint jenis surat dan pengaturan', function (string $role) {
    $type = createSampleDocumentType();

    match ($role) {
        'warga' => asWarga(),
        'bendahara' => asBendahara(),
        default => throw new InvalidArgumentException("Unknown role: {$role}"),
    };

    $this->get(route('pengurus.jenis-surat.index'))->assertForbidden();
    $this->post(route('pengurus.jenis-surat.store'), [
        'code' => 'TEST',
        'name' => 'Surat Uji',
        'attachment_policy' => 'none',
    ])->assertForbidden();
    $this->get(route('pengurus.jenis-surat.edit', $type))->assertForbidden();
    $this->put(route('pengurus.jenis-surat.update', $type), [
        'code' => 'DOM',
        'name' => 'Ubah',
        'attachment_policy' => 'none',
        'is_active' => true,
    ])->assertForbidden();
    $this->patch(route('pengurus.jenis-surat.status', $type), [
        'is_active' => false,
    ])->assertForbidden();
    $this->put(route('pengurus.jenis-surat.fields.sync', $type), [
        'fields' => [],
    ])->assertForbidden();
    $this->post(route('pengurus.jenis-surat.templates.store', $type), [
        'body_html' => '<p>Halo {{nama}}</p>',
    ])->assertForbidden();
    $this->put(route('pengurus.jenis-surat.settings.update'), AppSettings::DOCUMENT_DEFAULTS)
        ->assertForbidden();
})->with(['warga', 'bendahara']);

test('sekretaris dan ketua dapat mengakses halaman Pengurus/JenisSurat/Index sesuai kontrak Inertia', function (string $role) {
    $type = createSampleDocumentType();

    match ($role) {
        'sekretaris' => asSekretaris(),
        'ketua' => asKetua(),
        default => throw new InvalidArgumentException("Unknown role: {$role}"),
    };

    $this->get(route('pengurus.jenis-surat.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/JenisSurat/Index')
            ->where('can.create', true)
            ->where('can.update_settings', true)
            ->where('filters.q', '')
            ->where('filters.status', 'semua')
            ->where('settings.letter_number_format', AppSettings::DOCUMENT_DEFAULTS[AppSettings::KEY_LETTER_NUMBER_FORMAT])
            ->where('settings.pickup_instructions', AppSettings::DOCUMENT_DEFAULTS[AppSettings::KEY_PICKUP_INSTRUCTIONS])
            ->has('letter_number_preview')
            ->has('letter_number_tokens', 5)
            ->where('attachment_policies', ['none', 'optional', 'required'])
            ->has('document_types.data', 1)
            ->where('document_types.data.0.public_id', $type->public_id)
            ->where('document_types.data.0.code', 'DOM')
            ->where('document_types.data.0.current_template_version', 1)
            ->where('document_types.data.0.can.update', true)
            ->where('document_types.data.0.can.toggle_status', true)
            ->has('document_types.meta', fn (Assert $meta) => $meta
                ->where('current_page', 1)
                ->where('total', 1)
                ->etc())
            ->has('document_types.links', fn (Assert $links) => $links
                ->hasAll(['prev', 'next'])));
})->with(['sekretaris', 'ketua']);

test('halaman Pengurus/JenisSurat/Edit memenuhi kontrak Inertia termasuk katalog placeholder dan pratinjau', function () {
    $sekretaris = asSekretaris();
    $type = createSampleDocumentType($sekretaris, 'SKU', 'Surat Keterangan Usaha');

    $this->put(route('pengurus.jenis-surat.fields.sync', $type), [
        'fields' => [
            [
                'key' => 'nama_usaha',
                'label' => 'Nama Usaha',
                'input_type' => 'text',
                'is_required' => true,
                'max_length' => 150,
            ],
        ],
    ])->assertRedirect(route('pengurus.jenis-surat.edit', $type));

    $this->get(route('pengurus.jenis-surat.edit', $type))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/JenisSurat/Edit')
            ->where('document_type.public_id', $type->public_id)
            ->where('document_type.code', 'SKU')
            ->where('document_type.current_template_version', 1)
            ->has('fields', 1)
            ->where('fields.0.key', 'nama_usaha')
            ->where('current_template.version', 1)
            ->has('template_versions', 1)
            ->where('template_versions.0.is_current', true)
            ->has('preview_html')
            ->has('preview_letter_number')
            ->has('letterhead.rt_name')
            ->where('input_types', ['text', 'textarea', 'date', 'number', 'select'])
            ->where('attachment_policies', ['none', 'optional', 'required'])
            ->where('upload_rules.max_files', 3)
            ->where('upload_rules.max_kb', 2048)
            ->where('can.update', true)
            ->where('can.manage_fields', true)
            ->where('can.save_template', true)
            ->has('placeholders', 15));
});

test('sekretaris dan ketua dapat menambah, mengubah, dan menonaktifkan jenis surat dengan audit log', function () {
    asKetua();

    $response = $this->post(route('pengurus.jenis-surat.store'), [
        'code' => 'sku_baru',
        'name' => 'Surat Keterangan Usaha Baru',
        'description' => 'Untuk UMKM RT 66',
        'attachment_policy' => 'required',
    ]);

    $created = DocumentType::query()->where('code', 'SKU_BARU')->firstOrFail();
    $response->assertRedirect(route('pengurus.jenis-surat.edit', $created));

    expect($created->current_template_id)->not->toBeNull();
    expect($created->currentTemplate?->version)->toBe(1);

    $this->put(route('pengurus.jenis-surat.update', $created), [
        'code' => 'SKU_BARU',
        'name' => 'Surat Keterangan Usaha Mikro',
        'description' => 'Deskripsi baru',
        'attachment_policy' => 'optional',
        'is_active' => true,
    ])->assertRedirect(route('pengurus.jenis-surat.edit', $created));

    $this->patch(route('pengurus.jenis-surat.status', $created), [
        'is_active' => false,
    ])->assertRedirect();

    $created->refresh();
    expect($created->name)->toBe('Surat Keterangan Usaha Mikro');
    expect($created->attachment_policy)->toBe(AttachmentPolicy::Optional);
    expect($created->is_active)->toBeFalse();

    expect(AuditLog::query()->where('action', 'document_type.created')->exists())->toBeTrue();
    expect(AuditLog::query()->where('action', 'document_type.updated')->exists())->toBeTrue();
    expect(AuditLog::query()->where('action', 'document_type.status_updated')->exists())->toBeTrue();
});

test('sanitasi templat membuang script, iframe, img eksternal, style bebas, dan atribut event on*', function () {
    $sekretaris = asSekretaris();
    $type = createSampleDocumentType($sekretaris);

    $dirtyHtml = '<h3 style="text-align:center;" onclick="alert(1)">Judul</h3>'
        .'<script>alert("xss")</script>'
        .'<iframe src="https://evil.example"></iframe>'
        .'<img src="https://evil.example/tracker.png" onerror="alert(2)">'
        .'<style>body { display: none; }</style>'
        .'<p style="color:red; text-align:right;" onmouseover="evil()">Halo <strong>{{nama}}</strong> '
        .'<span style="text-align:center; background:url(javascript:alert(3))">RT 66</span></p>'
        .'<table><tr><th>Kolom</th></tr><tr><td>{{alamat}}</td></tr></table>';

    $this->post(route('pengurus.jenis-surat.templates.store', $type), [
        'body_html' => $dirtyHtml,
    ])->assertRedirect(route('pengurus.jenis-surat.edit', $type));

    $type->refresh()->load('currentTemplate');
    $clean = $type->currentTemplate?->body_html ?? '';

    expect($clean)->not->toContain('<script');
    expect($clean)->not->toContain('alert(');
    expect($clean)->not->toContain('<iframe');
    expect($clean)->not->toContain('<img');
    expect($clean)->not->toContain('<style');
    expect($clean)->not->toContain('onclick');
    expect($clean)->not->toContain('onerror');
    expect($clean)->not->toContain('onmouseover');
    expect($clean)->not->toContain('color:red');
    expect($clean)->not->toContain('javascript:');

    expect($clean)->toContain('<h3>Judul</h3>');
    expect($clean)->toContain('<strong>{{nama}}</strong>');
    expect($clean)->toContain('text-align:right');
    expect($clean)->toContain('text-align:center');
    expect($clean)->toContain('<table>');
    expect($clean)->toContain('<td>{{alamat}}</td>');
});

test('menyimpan templat membuat versi baru dan versi lama tetap tidak berubah serta immutable di DB', function () {
    $sekretaris = asSekretaris();
    $type = createSampleDocumentType($sekretaris);

    $v1 = $type->currentTemplate;
    expect($v1)->not->toBeNull();
    $v1Html = $v1->body_html;

    $this->post(route('pengurus.jenis-surat.templates.store', $type), [
        'body_html' => '<p>Versi kedua untuk {{nama}} ({{keperluan}}).</p>',
    ])->assertRedirect(route('pengurus.jenis-surat.edit', $type));

    $type->refresh()->load('currentTemplate');
    $v2 = $type->currentTemplate;

    expect($v2?->version)->toBe(2);
    expect($v2?->id)->not->toBe($v1->id);
    expect(DocumentTemplate::query()->find($v1->id)?->body_html)->toBe($v1Html);
    expect(DocumentTemplate::query()->where('document_type_id', $type->id)->count())->toBe(2);

    // Eloquent hook menolak update/delete.
    expect(fn () => $v1->update(['body_html' => '<p>Diubah</p>']))
        ->toThrow(LogicException::class);
    expect(fn () => $v1->delete())
        ->toThrow(LogicException::class);

    // Trigger PostgreSQL menolak UPDATE/DELETE langsung di level DB.
    expect(fn () => DB::table('document_templates')->where('id', $v1->id)->update(['body_html' => '<p>Bypass</p>']))
        ->toThrow(QueryException::class);
    expect(fn () => DB::table('document_templates')->where('id', $v1->id)->delete())
        ->toThrow(QueryException::class);
});

test('templat menolak placeholder yang tidak dikenal dan menerima placeholder field dinamis yang terdaftar', function () {
    $sekretaris = asSekretaris();
    $type = createSampleDocumentType($sekretaris, 'SKU', 'Surat Keterangan Usaha');

    // Tolak placeholder tak dikenal.
    $this->post(route('pengurus.jenis-surat.templates.store', $type), [
        'body_html' => '<p>Nama: {{nama}}, rahasia: {{user.password}}, field: {{field.tidak_ada}}</p>',
    ])->assertSessionHasErrors('body_html');

    expect(DocumentTemplate::query()->where('document_type_id', $type->id)->count())->toBe(1);

    // Daftarkan field dinamis nama_usaha dan kategori_usaha (select).
    $this->put(route('pengurus.jenis-surat.fields.sync', $type), [
        'fields' => [
            [
                'key' => 'nama_usaha',
                'label' => 'Nama Usaha',
                'input_type' => 'text',
                'is_required' => true,
                'max_length' => 120,
            ],
            [
                'key' => 'kategori_usaha',
                'label' => 'Kategori Usaha',
                'input_type' => 'select',
                'options' => ['Kuliner', 'Jasa', 'Perdagangan'],
                'is_required' => true,
            ],
        ],
    ])->assertRedirect(route('pengurus.jenis-surat.edit', $type));

    // Sekarang {{field.nama_usaha}} dan {{field.kategori_usaha}} diterima.
    $this->post(route('pengurus.jenis-surat.templates.store', $type), [
        'body_html' => '<p>Pemohon {{nama}} memiliki usaha {{field.nama_usaha}} ({{field.kategori_usaha}}).</p>',
    ])->assertRedirect(route('pengurus.jenis-surat.edit', $type));

    $type->refresh()->load('currentTemplate');
    expect($type->currentTemplate?->version)->toBe(2);
    expect($type->currentTemplate?->field_snapshot)->toHaveCount(2);

    // Field yang masih dipakai di templat aktif tidak bisa dihapus sebelum templat diubah.
    $this->put(route('pengurus.jenis-surat.fields.sync', $type), [
        'fields' => [],
    ])->assertSessionHasErrors('fields');
});

test('TemplateRenderer melakukan escape nilai placeholder saat render', function () {
    $renderer = app(TemplateRenderer::class);
    $sanitizer = app(HtmlSanitizer::class);

    $html = $sanitizer->sanitize('<p>Nama: <strong>{{nama}}</strong>, Keperluan: {{keperluan}}</p>');
    $rendered = $renderer->render($html, [
        'nama' => '<script>alert("xss")</script>',
        'keperluan' => 'Usaha "Maju" & Jaya',
    ]);

    expect($rendered)->not->toContain('<script>');
    expect($rendered)->toContain('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;');
    expect($rendered)->toContain('Usaha &quot;Maju&quot; &amp; Jaya');
});

test('pengaturan format nomor surat, kop RT, dan pickup_instructions tervalidasi dan tersimpan ke app_settings', function () {
    asSekretaris();

    // Tolak format tanpa {seq} atau dengan token tak dikenal.
    $this->put(route('pengurus.jenis-surat.settings.update'), [
        ...AppSettings::DOCUMENT_DEFAULTS,
        'letter_number_format' => '{kode}/{tahun}',
    ])->assertSessionHasErrors('letter_number_format');

    $this->put(route('pengurus.jenis-surat.settings.update'), [
        ...AppSettings::DOCUMENT_DEFAULTS,
        'letter_number_format' => '{seq:3}/{tidak_dikenal}/{tahun}',
    ])->assertSessionHasErrors('letter_number_format');

    // Simpan pengaturan valid.
    $this->put(route('pengurus.jenis-surat.settings.update'), [
        'letter_number_format' => '{seq:4}/{kode}/RT66/{bulan_romawi}/{tahun}',
        'rt_name' => 'RT 66',
        'rw_name' => 'RW 01',
        'kelurahan_name' => 'Desa Sangatta Utara',
        'kecamatan_name' => 'Kecamatan Sangatta Utara',
        'kabupaten_name' => 'Kabupaten Kutai Timur',
        'letterhead_address' => 'Jl. Yos Sudarso IV RT 66 Sangatta Utara',
        'pickup_instructions' => 'Ambil di rumah Ketua RT 66 setiap Senin–Jumat pukul 19.00–21.00 WITA.',
    ])->assertRedirect(route('pengurus.jenis-surat.index'));

    $settings = app(AppSettings::class)->documentSettings();
    expect($settings[AppSettings::KEY_LETTER_NUMBER_FORMAT])->toBe('{seq:4}/{kode}/RT66/{bulan_romawi}/{tahun}');
    expect($settings[AppSettings::KEY_PICKUP_INSTRUCTIONS])->toContain('Senin–Jumat');
    expect(AuditLog::query()->where('action', 'settings.document_updated')->exists())->toBeTrue();

    $formatter = app(LetterNumberFormatter::class);
    expect($formatter->format(
        $settings[AppSettings::KEY_LETTER_NUMBER_FORMAT],
        7,
        'DOM',
        Date::create(2026, 12, 12),
    ))->toBe('0007/DOM/RT66/XII/2026');
});

test('DocumentTypeSeeder mengisi 5 jenis surat awal dan app_settings secara idempoten', function () {
    $this->seed(DocumentTypeSeeder::class);
    $this->seed(DocumentTypeSeeder::class);

    $codes = DocumentType::query()->orderBy('code')->pluck('code')->all();
    expect($codes)->toBe(['DOM', 'KEMATIAN', 'NIKAH', 'PENGANTAR', 'SKU']);

    foreach (DocumentType::query()->with('currentTemplate')->get() as $type) {
        expect($type->currentTemplate)->not->toBeNull();
        expect($type->currentTemplate?->version)->toBe(1);
    }

    foreach (array_keys(AppSettings::DOCUMENT_DEFAULTS) as $key) {
        expect(AppSetting::query()->find($key))->not->toBeNull();
    }
});

test('templat awal jenis surat baru memakai label RT dari konfigurasi', function () {
    config()->set('nusawarga.rt_label', 'RT 05 Contoh <Dummy>');

    $type = createSampleDocumentType(code: 'UJI', name: 'Surat Uji Label');

    expect($type->fresh()->currentTemplate?->body_html)
        ->toContain('Ketua RT 05 Contoh &lt;Dummy&gt;, menerangkan')
        ->not->toContain('RT 66');
});
