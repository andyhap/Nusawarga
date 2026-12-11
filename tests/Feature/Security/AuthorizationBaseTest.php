<?php

use App\Domain\Akun\Actions\RevokeRole;
use App\Domain\Akun\Enums\Role;
use App\Domain\Shared\Authorization\Concerns\BelongsToHouseholdScope;
use App\Domain\Shared\Authorization\HouseholdOwned;
use App\Domain\Warga\Models\Household;
use App\Models\User;
use App\Policies\HouseholdOwnedPolicy;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Model dan Policy contoh untuk memverifikasi pola 404 lintas KK yang dipakai ulang semua modul.
 */
final class DummyHouseholdResource extends Model implements HouseholdOwned
{
    /** @use BelongsToHouseholdScope<self> */
    use BelongsToHouseholdScope;

    protected $table = 'test_household_resources';

    public $timestamps = false;

    protected $fillable = ['public_id', 'household_id', 'title'];
}

final class DummyHouseholdResourcePolicy extends HouseholdOwnedPolicy
{
    public function view(User $actor, DummyHouseholdResource $resource): Response
    {
        return $this->allowOwnOrNotFound(
            $actor,
            $resource,
            allowBypass: $actor->hasAnyRole([Role::Sekretaris, Role::Ketua]),
        );
    }

    public function update(User $actor, DummyHouseholdResource $resource): Response
    {
        return $this->allowOwnOnlyOrNotFound($actor, $resource);
    }
}

test('gate dasar menegakkan matriks peran untuk setiap peran tunggal', function (string $role) {
    $user = userWithRole($role);

    $expectedPengurus = in_array($role, ['sekretaris', 'bendahara', 'ketua'], true);
    $expectedKetua = $role === 'ketua';
    $expectedSekretaris = $role === 'sekretaris';
    $expectedBendahara = $role === 'bendahara';
    $expectedManageAccounts = in_array($role, ['sekretaris', 'ketua'], true);

    expect($user->isPengurus())->toBe($expectedPengurus)
        ->and(Gate::forUser($user)->allows('pengurus'))->toBe($expectedPengurus)
        ->and(Gate::forUser($user)->allows('ketua'))->toBe($expectedKetua)
        ->and(Gate::forUser($user)->allows('sekretaris'))->toBe($expectedSekretaris)
        ->and(Gate::forUser($user)->allows('bendahara'))->toBe($expectedBendahara)
        ->and(Gate::forUser($user)->allows('view-audit-logs'))->toBe($expectedKetua)
        ->and(Gate::forUser($user)->allows('view-dashboard'))->toBe($expectedKetua)
        ->and(Gate::forUser($user)->allows('approve-dues-rate'))->toBe($expectedKetua)
        ->and(Gate::forUser($user)->allows('approve-cash-report'))->toBe($expectedKetua)
        ->and(Gate::forUser($user)->allows('manage-accounts'))->toBe($expectedManageAccounts)
        ->and(Gate::forUser($user)->allows('manage-roles'))->toBe($expectedKetua);
})->with('roles.all');

test('akun multi-peran mendapatkan gabungan izin dari seluruh perannya', function () {
    $dual = userWithRoles([Role::Sekretaris, Role::Bendahara]);

    expect($dual->isPengurus())->toBeTrue()
        ->and($dual->hasRole(Role::Warga))->toBeTrue()
        ->and($dual->hasRole(Role::Sekretaris))->toBeTrue()
        ->and($dual->hasRole(Role::Bendahara))->toBeTrue()
        ->and($dual->hasRole(Role::Ketua))->toBeFalse()
        ->and(Gate::forUser($dual)->allows('sekretaris'))->toBeTrue()
        ->and(Gate::forUser($dual)->allows('bendahara'))->toBeTrue()
        ->and(Gate::forUser($dual)->allows('manage-accounts'))->toBeTrue()
        ->and(Gate::forUser($dual)->allows('ketua'))->toBeFalse()
        ->and(Gate::forUser($dual)->allows('view-audit-logs'))->toBeFalse();
});

test('pola HouseholdOwnedPolicy dan BelongsToHouseholdScope mengembalikan 404 untuk data KK lain', function () {
    Schema::create('test_household_resources', function (Blueprint $table): void {
        $table->id();
        $table->string('public_id', 26)->unique();
        $table->unsignedBigInteger('household_id');
        $table->string('title');
    });

    Gate::policy(DummyHouseholdResource::class, DummyHouseholdResourcePolicy::class);

    Route::middleware('auth')->group(function (): void {
        Route::get('/_test/kk-policy/{publicId}', function (string $publicId) {
            $resource = DummyHouseholdResource::query()->where('public_id', $publicId)->firstOrFail();
            Gate::authorize('view', $resource);

            return response()->json(['title' => $resource->title]);
        });

        Route::get('/_test/kk-scope/{publicId}', function (string $publicId) {
            /** @var User $actor */
            $actor = auth()->user();
            $resource = DummyHouseholdResource::query()
                ->ownedBy($actor)
                ->where('public_id', $publicId)
                ->firstOrFail();

            return response()->json(['title' => $resource->title]);
        });
    });

    $household1 = Household::factory()->create();
    $household2 = Household::factory()->create();
    $household3 = Household::factory()->create();
    $household4 = Household::factory()->create();

    $resourceKk1 = DummyHouseholdResource::query()->create([
        'public_id' => '01TESTKK000000000000000001',
        'household_id' => $household1->id,
        'title' => 'Pengajuan KK 1',
    ]);
    $resourceKk2 = DummyHouseholdResource::query()->create([
        'public_id' => '01TESTKK000000000000000002',
        'household_id' => $household2->id,
        'title' => 'Pengajuan KK 2',
    ]);

    $wargaKk1 = User::factory()->warga()->create(['household_id' => $household1->id]);
    $wargaTanpaKk = User::factory()->warga()->create(['household_id' => null]);
    $sekretaris = User::factory()->sekretaris()->create(['household_id' => $household3->id]);
    $bendahara = User::factory()->bendahara()->create(['household_id' => $household4->id]);

    // Warga KK 1 boleh akses miliknya, tetapi menerima 404 (bukan 403) untuk KK 2
    $this->actingAs($wargaKk1);
    $this->get('/_test/kk-policy/'.$resourceKk1->public_id)->assertOk();
    $this->get('/_test/kk-policy/'.$resourceKk2->public_id)->assertNotFound();
    $this->get('/_test/kk-scope/'.$resourceKk1->public_id)->assertOk();
    $this->get('/_test/kk-scope/'.$resourceKk2->public_id)->assertNotFound();

    expect($wargaKk1->can('view', $resourceKk1))->toBeTrue()
        ->and($wargaKk1->can('view', $resourceKk2))->toBeFalse()
        ->and($wargaKk1->can('update', $resourceKk1))->toBeTrue()
        ->and($wargaKk1->can('update', $resourceKk2))->toBeFalse();

    // Warga tanpa household_id harus fail-closed (404)
    $this->actingAs($wargaTanpaKk);
    $this->get('/_test/kk-policy/'.$resourceKk1->public_id)->assertNotFound();
    $this->get('/_test/kk-scope/'.$resourceKk1->public_id)->assertNotFound();

    // Bendahara (tanpa bypass) menerima 404 untuk KK lain
    $this->actingAs($bendahara);
    $this->get('/_test/kk-policy/'.$resourceKk2->public_id)->assertNotFound();

    // Sekretaris (dengan bypass pada policy view) boleh melihat KK 2, tetapi tidak bisa update via allowOwnOnlyOrNotFound
    $this->actingAs($sekretaris);
    $this->get('/_test/kk-policy/'.$resourceKk2->public_id)->assertOk();
    expect($sekretaris->can('view', $resourceKk2))->toBeTrue()
        ->and($sekretaris->can('update', $resourceKk2))->toBeFalse();

    // Scope visibleTo menghormati flag canViewAll
    expect(DummyHouseholdResource::query()->visibleTo($wargaKk1, false)->count())->toBe(1)
        ->and(DummyHouseholdResource::query()->visibleTo($sekretaris, true)->count())->toBe(2);
});

test('pencabutan peran langsung berlaku pada request berikutnya karena sesi akun dihapus', function () {
    $ketua = User::factory()->ketua()->create();
    $sekretaris = User::factory()->sekretaris()->create([
        'username' => 'sekretaris.lama',
        'must_change_password' => false,
    ]);

    // Simulasikan sesi aktif milik sekretaris di tabel sessions
    DB::table('sessions')->insert([
        'id' => 'active-sekretaris-session',
        'user_id' => $sekretaris->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'PestBrowser',
        'payload' => base64_encode('a:0:{}'),
        'last_activity' => Date::now()->getTimestamp(),
    ]);

    // Sebelum dicabut, sekretaris bisa membuka halaman kelola akun
    $this->actingAs($sekretaris)
        ->get(route('pengurus.akun.index'))
        ->assertOk();

    // Ketua mencabut peran Sekretaris
    app(RevokeRole::class)->handle($sekretaris, Role::Sekretaris, $ketua);

    // Semua sesi akun terkait sudah dihapus dari tabel sessions
    expect(DB::table('sessions')->where('user_id', $sekretaris->id)->exists())->toBeFalse();

    // Pada request berikutnya, peran sudah hilang dan akses pengurus langsung ditolak (403)
    $sekretaris->refresh()->load('userRoles');
    expect($sekretaris->isSekretaris())->toBeFalse()
        ->and($sekretaris->isPengurus())->toBeFalse();

    $this->actingAs($sekretaris)
        ->get(route('pengurus.akun.index'))
        ->assertForbidden();
});
