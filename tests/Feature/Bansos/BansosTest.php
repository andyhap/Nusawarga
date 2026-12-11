<?php

use App\Domain\Bansos\Enums\BansosStatus;
use App\Domain\Bansos\Models\BansosCriterion;
use App\Domain\Bansos\Models\BansosProgram;
use App\Domain\Bansos\Models\HouseholdBansos;
use App\Domain\Bansos\Services\BansosReportPdfRenderer;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function createHouseholdWithHead(string $headName, string $address, string $kkNumber = '6408040101900001'): Household
{
    $household = Household::factory()->create([
        'kk_number' => $kkNumber,
        'address' => $address,
    ]);

    Resident::factory()->create([
        'household_id' => $household->id,
        'full_name' => $headName,
        'family_relationship' => FamilyRelationship::KepalaKeluarga,
    ]);

    return $household;
}

test('warga dan bendahara ditolak mengakses seluruh route bansos termasuk untuk KK sendiri', function (string $role) {
    $program = BansosProgram::query()->create([
        'name' => 'PKH 2026',
        'description' => 'Program Keluarga Harapan',
        'is_active' => true,
    ]);

    $ownHousehold = createHouseholdWithHead('Warga Sendiri', 'Jl. Kenanga No. 1', '6408040101901111');

    match ($role) {
        'warga' => asWarga(['household_id' => $ownHousehold->id]),
        'bendahara' => asBendahara(['household_id' => $ownHousehold->id]),
        default => throw new InvalidArgumentException("Unknown role: {$role}"),
    };

    $this->get(route('pengurus.bansos.programs.index'))->assertForbidden();
    $this->post(route('pengurus.bansos.programs.store'), [
        'name' => 'Program Baru',
    ])->assertForbidden();
    $this->put(route('pengurus.bansos.programs.update', $program), [
        'name' => 'PKH Ubah',
        'is_active' => true,
    ])->assertForbidden();
    $this->get(route('pengurus.bansos.programs.show', $program))->assertForbidden();
    $this->put(route('pengurus.bansos.households.upsert', $ownHousehold), [
        'program_public_id' => $program->public_id,
        'status' => BansosStatus::Diusulkan->value,
    ])->assertForbidden();
    $this->get(route('pengurus.bansos.report'))->assertForbidden();
})->with(['warga', 'bendahara']);

test('sekretaris dan ketua setara mengelola program bansos dan kriteria serta tercatat di audit log', function (string $role) {
    $actor = match ($role) {
        'sekretaris' => asSekretaris(),
        'ketua' => asKetua(),
        default => throw new InvalidArgumentException("Unknown role: {$role}"),
    };

    $this->post(route('pengurus.bansos.programs.store'), [
        'name' => 'BLT Dana RT 2026',
        'description' => 'Bantuan langsung tunai warga kurang mampu',
        'is_active' => true,
        'criteria' => [
            ['label' => 'Penghasilan di bawah UMR', 'sort_order' => 1],
            ['label' => 'Memiliki tanggungan lansia', 'sort_order' => 2],
        ],
    ])
        ->assertRedirect(route('pengurus.bansos.programs.index'))
        ->assertSessionHas('success');

    $program = BansosProgram::query()->where('name', 'BLT Dana RT 2026')->with('criteria')->first();
    expect($program)->not->toBeNull()
        ->and($program->criteria)->toHaveCount(2);

    // Nama duplikat ditolak
    $this->post(route('pengurus.bansos.programs.store'), [
        'name' => 'BLT Dana RT 2026',
    ])->assertSessionHasErrors('name');

    $firstCriterion = $program->criteria[0];
    $secondCriterion = $program->criteria[1];

    // Ubah program: ubah kriteria 1, hilangkan kriteria 2 (harus nonaktif, bukan hapus), tambah kriteria 3
    $this->put(route('pengurus.bansos.programs.update', $program), [
        'name' => 'BLT Dana RT 2026 Revisi',
        'description' => 'Deskripsi baru',
        'is_active' => true,
        'criteria' => [
            [
                'public_id' => $firstCriterion->public_id,
                'label' => 'Penghasilan di bawah UMR (revisi)',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'label' => 'Rumah belum permanen',
                'sort_order' => 2,
                'is_active' => true,
            ],
        ],
    ])->assertRedirect()
        ->assertSessionHas('success');

    $program->refresh();
    $secondCriterion->refresh();

    expect($program->name)->toBe('BLT Dana RT 2026 Revisi')
        ->and($secondCriterion->is_active)->toBeFalse()
        ->and($program->criteria()->count())->toBe(3)
        ->and($program->activeCriteria()->count())->toBe(2);

    expect(AuditLog::query()->where('action', 'bansos.program.created')->where('actor_user_id', $actor->id)->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'bansos.program.updated')->where('actor_user_id', $actor->id)->exists())->toBeTrue();
})->with(['sekretaris', 'ketua']);

test('halaman Pengurus/Bansos/Program dan Pengurus/Bansos/Kelayakan memenuhi kontrak Inertia', function () {
    $sekretaris = asSekretaris();

    $program = BansosProgram::query()->create([
        'name' => 'Beras Sejahtera',
        'description' => 'Bantuan pangan bulanan',
        'is_active' => true,
    ]);

    $c1 = BansosCriterion::query()->create([
        'program_id' => $program->id,
        'label' => 'Tidak memiliki penghasilan tetap',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $c2 = BansosCriterion::query()->create([
        'program_id' => $program->id,
        'label' => 'Tanggungan lebih dari 3 orang',
        'sort_order' => 2,
        'is_active' => true,
    ]);

    $hh1 = createHouseholdWithHead('Budi Santoso', 'Jl. Mawar No. 10', '6408040101902222');
    $hh2 = createHouseholdWithHead('Siti Aminah', 'Jl. Melati No. 20', '6408040101903333');

    // FR-BNS-05: Status ditetapkan manual, tidak bergantung jumlah kriteria terpenuhi.
    // Budi: 0/2 kriteria terpenuhi, tetap bisa ditetapkan 'penerima' secara manual.
    $this->put(route('pengurus.bansos.households.upsert', $hh1), [
        'program_public_id' => $program->public_id,
        'status' => BansosStatus::Penerima->value,
        'note' => 'Keputusan musyawarah RT',
        'criteria' => [
            ['criterion_public_id' => $c1->public_id, 'is_met' => false],
            ['criterion_public_id' => $c2->public_id, 'is_met' => false],
        ],
    ])->assertRedirect()->assertSessionHas('success');

    // Siti: 2/2 kriteria terpenuhi, tetap bisa ditetapkan 'tidak_layak' secara manual.
    $this->put(route('pengurus.bansos.households.upsert', $hh2), [
        'program_public_id' => $program->public_id,
        'status' => BansosStatus::TidakLayak->value,
        'note' => 'Sudah menerima bantuan program lain',
        'criteria' => [
            ['criterion_public_id' => $c1->public_id, 'is_met' => true],
            ['criterion_public_id' => $c2->public_id, 'is_met' => true],
        ],
    ])->assertRedirect()->assertSessionHas('success');

    // Kontrak Pengurus/Bansos/Program
    $this->get(route('pengurus.bansos.programs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Bansos/Program')
            ->where('can.create', true)
            ->where('can.download_report', true)
            ->where('report_url', '/pengurus/bansos/laporan')
            ->has('programs', 1)
            ->where('programs.0.public_id', $program->public_id)
            ->where('programs.0.active_criteria_count', 2)
            ->where('programs.0.status_counts.penerima', 1)
            ->where('programs.0.status_counts.tidak_layak', 1)
            ->where('programs.0.status_counts.total', 2)
            ->where('programs.0.can.update', true)
            ->where('programs.0.can.view_eligibility', true));

    // Kontrak Pengurus/Bansos/Kelayakan tanpa filter
    $this->get(route('pengurus.bansos.programs.show', $program))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Bansos/Kelayakan')
            ->where('program.public_id', $program->public_id)
            ->has('program.criteria', 2)
            ->where('filters.status', 'semua')
            ->where('filters.q', '')
            ->where('status_counts.penerima', 1)
            ->where('status_counts.tidak_layak', 1)
            ->where('status_counts.total', 2)
            ->where('can.manage_eligibility', true)
            ->where('can.download_report', true)
            ->has('entries.data', 2)
            ->has('entries.meta', fn (Assert $meta) => $meta
                ->where('current_page', 1)
                ->where('total', 2)
                ->etc())
            ->has('household_options', 2));

    // Filter status + pencarian q
    $this->get(route('pengurus.bansos.programs.show', [
        'bansosProgram' => $program,
        'status' => BansosStatus::Penerima->value,
        'q' => 'Budi',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Bansos/Kelayakan')
            ->where('filters.status', 'penerima')
            ->where('filters.q', 'Budi')
            ->has('entries.data', 1)
            ->where('entries.data.0.head_name', 'Budi Santoso')
            ->where('entries.data.0.kk_number_masked', '•••• •••• •••• 2222')
            ->where('entries.data.0.status', 'penerima')
            ->where('entries.data.0.met_criteria_count', 0)
            ->where('entries.data.0.total_active_criteria', 2)
            ->where('entries.data.0.note', 'Keputusan musyawarah RT')
            ->where('report_url', '/pengurus/bansos/laporan?program='.$program->public_id.'&status=penerima'));

    // Perbarui status KK yang sama harus memicu bansos.eligibility.updated tanpa duplikat baris
    $this->put(route('pengurus.bansos.households.upsert', $hh1), [
        'program_public_id' => $program->public_id,
        'status' => BansosStatus::Layak->value,
        'note' => 'Menunggu kuota tahap berikutnya',
        'criteria' => [
            ['criterion_public_id' => $c1->public_id, 'is_met' => true],
            ['criterion_public_id' => $c2->public_id, 'is_met' => false],
        ],
    ])->assertRedirect()->assertSessionHas('success');

    expect(HouseholdBansos::query()->where('household_id', $hh1->id)->where('program_id', $program->id)->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'bansos.eligibility.created')->where('actor_user_id', $sekretaris->id)->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'bansos.eligibility.updated')->where('actor_user_id', $sekretaris->id)->count())->toBe(1);
});

test('kriteria dari program lain ditolak saat pencatatan kelayakan KK', function () {
    asSekretaris();

    $programA = BansosProgram::query()->create(['name' => 'Program A', 'is_active' => true]);
    $programB = BansosProgram::query()->create(['name' => 'Program B', 'is_active' => true]);

    $foreignCriterion = BansosCriterion::query()->create([
        'program_id' => $programB->id,
        'label' => 'Kriteria Program B',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $household = createHouseholdWithHead('Andi Wijaya', 'Jl. Anggrek No. 5', '6408040101904444');

    $this->put(route('pengurus.bansos.households.upsert', $household), [
        'program_public_id' => $programA->public_id,
        'status' => BansosStatus::Diusulkan->value,
        'criteria' => [
            ['criterion_public_id' => $foreignCriterion->public_id, 'is_met' => true],
        ],
    ])->assertSessionHasErrors('criteria.0.criterion_public_id');
});

test('constraint database menolak duplikat (household_id, program_id) dan status tidak valid', function () {
    $actor = User::factory()->sekretaris()->create();
    $program = BansosProgram::query()->create(['name' => 'Program DB Check', 'is_active' => true]);
    $household = createHouseholdWithHead('Rina Kusuma', 'Jl. Dahlia No. 8', '6408040101905555');

    HouseholdBansos::query()->create([
        'household_id' => $household->id,
        'program_id' => $program->id,
        'status' => BansosStatus::Diusulkan,
        'decided_by' => $actor->id,
        'decided_at' => Date::now(),
    ]);

    // Duplikat (household_id, program_id)
    expect(fn () => DB::transaction(fn () => DB::table('household_bansos')->insert([
        'public_id' => (string) Str::ulid(),
        'household_id' => $household->id,
        'program_id' => $program->id,
        'status' => 'layak',
        'decided_by' => $actor->id,
        'decided_at' => Date::now(),
    ])))->toThrow(QueryException::class);

    // Status tidak valid melanggar CHECK constraint
    $household2 = createHouseholdWithHead('Tono Prasetyo', 'Jl. Dahlia No. 9', '6408040101906666');
    expect(fn () => DB::transaction(fn () => DB::table('household_bansos')->insert([
        'public_id' => (string) Str::ulid(),
        'household_id' => $household2->id,
        'program_id' => $program->id,
        'status' => 'otomatis_lolos',
        'decided_by' => $actor->id,
        'decided_at' => Date::now(),
    ])))->toThrow(QueryException::class);
});

test('laporan PDF bansos dapat difilter per program dan status serta tidak membocorkan No. KK mentah', function () {
    $ketua = asKetua();

    $program = BansosProgram::query()->create([
        'name' => 'Bansos Sembako 2026',
        'is_active' => true,
    ]);

    $criterion = BansosCriterion::query()->create([
        'program_id' => $program->id,
        'label' => 'Warga tetap RT 66',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $rawKk1 = '6408040101907777';
    $rawKk2 = '6408040101908888';
    $hh1 = createHouseholdWithHead('Hendra Gunawan', 'Jl. Flamboyan No. 3', $rawKk1);
    $hh2 = createHouseholdWithHead('Dewi Lestari', 'Jl. Flamboyan No. 4', $rawKk2);

    $this->put(route('pengurus.bansos.households.upsert', $hh1), [
        'program_public_id' => $program->public_id,
        'status' => BansosStatus::Penerima->value,
        'note' => 'Prioritas utama',
        'criteria' => [
            ['criterion_public_id' => $criterion->public_id, 'is_met' => true],
        ],
    ])->assertRedirect();

    $this->put(route('pengurus.bansos.households.upsert', $hh2), [
        'program_public_id' => $program->public_id,
        'status' => BansosStatus::Diusulkan->value,
        'criteria' => [
            ['criterion_public_id' => $criterion->public_id, 'is_met' => false],
        ],
    ])->assertRedirect();

    // Verifikasi HTML terfilter sebelum dirender dompdf
    $renderer = app(BansosReportPdfRenderer::class);
    $html = $renderer->renderHtml($program, BansosStatus::Penerima, $ketua);

    expect($html)
        ->toContain('Bansos Sembako 2026')
        ->toContain('Hendra Gunawan')
        ->toContain('•••• •••• •••• 7777')
        ->toContain('Prioritas utama')
        ->not->toContain('Dewi Lestari')
        ->not->toContain($rawKk1)
        ->not->toContain($rawKk2);

    // Endpoint PDF
    $response = $this->get(route('pengurus.bansos.report', [
        'program' => $program->public_id,
        'status' => BansosStatus::Penerima->value,
    ]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and(str_starts_with((string) $response->getContent(), '%PDF-'))->toBeTrue();

    // Status tidak valid ditolak 422
    $this->get(route('pengurus.bansos.report', [
        'status' => 'tidak_valid',
    ]))->assertUnprocessable();
});
