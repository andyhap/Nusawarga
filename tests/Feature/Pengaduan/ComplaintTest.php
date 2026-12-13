<?php

use App\Domain\Notifikasi\Models\WhatsAppMessage;
use App\Domain\Notifikasi\Notifications\ComplaintUpdated;
use App\Domain\Pengaduan\Enums\ComplaintCategory;
use App\Domain\Pengaduan\Enums\ComplaintPhotoKind;
use App\Domain\Pengaduan\Enums\ComplaintStatus;
use App\Domain\Pengaduan\Models\Complaint;
use App\Domain\Shared\Audit\AuditLog;
use App\Domain\Warga\Enums\FamilyRelationship;
use App\Domain\Warga\Models\Household;
use App\Domain\Warga\Models\Resident;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{household: Household, resident: Resident, user: User}
 */
function createComplaintResident(string $name, string $address, string $kkSuffix, string $nikSuffix): array
{
    $household = Household::query()->create([
        'kk_number' => '640804010101'.$kkSuffix,
        'address' => $address,
        'rt' => '066',
        'rw' => '001',
        'village' => 'Sangatta Utara',
        'district' => 'Sangatta Utara',
        'regency' => 'Kutai Timur',
        'province' => 'Kalimantan Timur',
        'postal_code' => '75611',
        'residency_status' => 'tetap',
        'registered_on' => '2026-01-01',
        'billing_start_month' => '2026-01-01',
        'status' => 'aktif',
    ]);

    $resident = Resident::query()->create([
        'household_id' => $household->id,
        'nik' => '640804010190'.$nikSuffix,
        'full_name' => $name,
        'birth_place' => 'Sangatta',
        'birth_date' => '1990-01-01',
        'gender' => 'L',
        'religion' => 'islam',
        'marital_status' => 'kawin',
        'education' => 'S1',
        'occupation' => 'Karyawan',
        'citizenship' => 'WNI',
        'blood_type' => 'O',
        'family_relationship' => FamilyRelationship::KepalaKeluarga->value,
        'father_name' => 'Ayah Contoh',
        'mother_name' => 'Ibu Contoh',
        'status' => 'aktif',
    ]);

    $user = User::factory()->warga()->create([
        'household_id' => $household->id,
    ]);

    return compact('household', 'resident', 'user');
}

test('warga dapat mengirim pengaduan dengan maks 3 foto dan selalu tercatat pelapornya (FR-ADU-01)', function () {
    Storage::fake('local');

    $pelapor = createComplaintResident('Budi Pelapor', 'Jl. Mawar No. 11', '0101', '0101');
    $this->actingAs($pelapor['user']);

    // Tidak ada pengaduan anonim: akun tanpa KK ditolak 403
    $noHouseholdKetua = asKetua(['household_id' => null]);
    $this->post(route('pengaduan.store'), [
        'category' => ComplaintCategory::Kebersihan->value,
        'title' => 'Sampah menumpuk di pojok gang',
        'description' => 'Sampah sudah tiga hari tidak diangkut sehingga menimbulkan bau.',
        'location' => 'Gang Mawar ujung',
    ])->assertForbidden();

    // Warga dengan KK mengirim pengaduan + 2 foto (salah satunya > 1600 px agar di-resize)
    $this->actingAs($pelapor['user']);

    $response = $this->post(route('pengaduan.store'), [
        'category' => ComplaintCategory::Infrastruktur->value,
        'title' => 'Lampu jalan padam di depan pos',
        'description' => 'Lampu penerangan jalan mati total sejak dua malam terakhir.',
        'location' => 'Jl. Mawar dekat Pos Kamling',
        'photos' => [
            UploadedFile::fake()->image('lampu1.jpg', 2000, 1000),
            UploadedFile::fake()->image('lampu2.png', 800, 600),
        ],
    ]);

    /** @var Complaint $complaint */
    $complaint = Complaint::query()->with('reportPhotos')->firstOrFail();

    $response->assertRedirect(route('pengaduan.show', ['complaint' => $complaint->public_id]));
    $response->assertSessionHas('success');

    expect($complaint->household_id)->toBe($pelapor['household']->id);
    expect($complaint->reporter_user_id)->toBe($pelapor['user']->id);
    expect($complaint->status)->toBe(ComplaintStatus::Diterima);
    expect($complaint->is_public)->toBeFalse();
    expect($complaint->reportPhotos)->toHaveCount(2);

    $firstPhoto = $complaint->reportPhotos->firstOrFail();
    expect($firstPhoto->kind)->toBe(ComplaintPhotoKind::Laporan);
    expect($firstPhoto->width)->toBeLessThanOrEqual(1600);
    expect($firstPhoto->height)->toBeLessThanOrEqual(1600);
    Storage::disk('local')->assertExists($firstPhoto->path);

    expect(AuditLog::query()->where('action', 'complaint.created')->where('subject_id', (string) $complaint->id)->exists())->toBeTrue();

    // Foto dapat diakses pemilik melalui route private file
    $this->get($firstPhoto->url())->assertOk();

    // Validasi: lebih dari 3 foto ditolak
    $this->post(route('pengaduan.store'), [
        'category' => ComplaintCategory::Kebersihan->value,
        'title' => 'Terlalu banyak foto',
        'description' => 'Mencoba mengunggah lebih dari tiga foto sekaligus.',
        'location' => 'Jl. Mawar No. 1',
        'photos' => [
            UploadedFile::fake()->image('a.jpg', 400, 400),
            UploadedFile::fake()->image('b.jpg', 400, 400),
            UploadedFile::fake()->image('c.jpg', 400, 400),
            UploadedFile::fake()->image('d.jpg', 400, 400),
        ],
    ])->assertSessionHasErrors('photos');

    // Validasi: file non-gambar ditolak
    $this->post(route('pengaduan.store'), [
        'category' => ComplaintCategory::Kebersihan->value,
        'title' => 'File bukan gambar',
        'description' => 'Mencoba mengunggah file dokumen sebagai foto pengaduan.',
        'location' => 'Jl. Mawar No. 1',
        'photos' => [
            UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ],
    ])->assertSessionHasErrors('photos.0');
});

test('visibilitas per peran, 404 lintas KK, dan tampilan publik tanpa identitas pelapor (FR-ADU-02)', function () {
    Storage::fake('local');

    $pelapor = createComplaintResident('Rahasia Nama Pelapor', 'Jl. Rahasia No. 99', '0201', '0201');
    $wargaLain = createComplaintResident('Warga Tetangga', 'Jl. Kenanga No. 2', '0202', '0202');
    $bendahara = userWithRole('bendahara');
    $sekretaris = userWithRole('sekretaris');
    $ketua = userWithRole('ketua');

    // Pelapor mengirim pengaduan dengan foto
    $this->actingAs($pelapor['user'])
        ->post(route('pengaduan.store'), [
            'category' => ComplaintCategory::Keamanan->value,
            'title' => 'Gerbang gang tidak terkunci malam hari',
            'description' => 'Mohon penjagaan malam lebih diperhatikan karena gerbang sering terbuka.',
            'location' => 'Gerbang Utara RT 66',
            'photos' => [UploadedFile::fake()->image('gerbang.jpg', 600, 400)],
        ])
        ->assertRedirect();

    /** @var Complaint $complaint */
    $complaint = Complaint::query()->with('reportPhotos')->firstOrFail();
    $photo = $complaint->reportPhotos->firstOrFail();

    // Default privat: warga lain & bendahara mendapat 404 (tidak membocorkan keberadaan aduan)
    $this->actingAs($wargaLain['user']);
    $this->get(route('pengaduan.show', ['complaint' => $complaint->public_id]))->assertNotFound();
    $this->get($photo->url())->assertNotFound();
    $this->get(route('pengaduan.index', ['tab' => 'publik']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengaduan/Index')
            ->has('complaints.data', 0)
            ->where('filters.tab', 'publik')
            ->where('can.create', true)
        );
    $this->get(route('pengurus.pengaduan.index'))->assertForbidden();
    $this->post(route('pengurus.pengaduan.public', ['complaint' => $complaint->public_id]), [
        'is_public' => true,
    ])->assertForbidden();

    $this->actingAs($bendahara);
    $this->get(route('pengaduan.show', ['complaint' => $complaint->public_id]))->assertNotFound();
    $this->get($photo->url())->assertNotFound();
    $this->get(route('pengurus.pengaduan.index'))->assertForbidden();
    $this->post(route('pengurus.pengaduan.public', ['complaint' => $complaint->public_id]), [
        'is_public' => true,
    ])->assertForbidden();

    // Sekretaris & Ketua dapat melihat pengaduan di antrian pengurus (memuat identitas pelapor) & unduh foto
    $this->actingAs($sekretaris);
    $this->get($photo->url())->assertOk();
    $this->get(route('pengurus.pengaduan.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Pengaduan/Index')
            ->has('complaints.data', 1)
            ->where('complaints.data.0.public_id', $complaint->public_id)
            ->where('complaints.data.0.reporter.display_name', 'Rahasia Nama Pelapor')
            ->where('complaints.data.0.reporter.household_public_id', $pelapor['household']->public_id)
            ->where('complaints.data.0.reporter.household_address', 'Jl. Rahasia No. 99')
            ->where('complaints.data.0.can.update_status', true)
            ->where('complaints.data.0.can.toggle_public', true)
        );

    // Sekretaris menandai pengaduan menjadi publik
    $this->post(route('pengurus.pengaduan.public', ['complaint' => $complaint->public_id]), [
        'is_public' => true,
    ])->assertRedirect(route('pengurus.pengaduan.index'));

    $complaint->refresh();
    expect($complaint->is_public)->toBeTrue();
    expect(AuditLog::query()->where('action', 'complaint.visibility_updated')->where('subject_id', (string) $complaint->id)->exists())->toBeTrue();

    // Warga lain kini dapat melihat di tab publik & halaman detail, TANPA identitas pelapor di props
    $this->actingAs($wargaLain['user']);
    $this->get($photo->url())->assertOk();

    $indexResponse = $this->get(route('pengaduan.index', ['tab' => 'publik']));
    $indexResponse->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengaduan/Index')
            ->has('complaints.data', 1)
            ->where('complaints.data.0.public_id', $complaint->public_id)
            ->where('complaints.data.0.is_public', true)
            ->where('complaints.data.0.is_mine', false)
            ->missing('complaints.data.0.reporter')
            ->missing('complaints.data.0.reporter_user_id')
            ->missing('complaints.data.0.household_id')
            ->missing('complaints.data.0.household_public_id')
            ->missing('complaints.data.0.household_address')
        );

    $indexBody = $indexResponse->getContent();
    expect($indexBody)->not->toContain('Rahasia Nama Pelapor');
    expect($indexBody)->not->toContain('Jl. Rahasia No. 99');
    expect($indexBody)->not->toContain($pelapor['user']->username);

    $showResponse = $this->get(route('pengaduan.show', ['complaint' => $complaint->public_id]));
    $showResponse->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengaduan/Show')
            ->where('complaint.public_id', $complaint->public_id)
            ->where('complaint.is_public', true)
            ->where('complaint.is_mine', false)
            ->has('complaint.photos', 1)
            ->missing('complaint.reporter')
            ->missing('complaint.reporter_user_id')
            ->missing('complaint.household_id')
            ->missing('complaint.household_public_id')
            ->missing('complaint.household_address')
        );

    $showBody = $showResponse->getContent();
    expect($showBody)->not->toContain('Rahasia Nama Pelapor');
    expect($showBody)->not->toContain('Jl. Rahasia No. 99');
    expect($showBody)->not->toContain($pelapor['user']->username);

    // Bendahara juga dapat melihat pengaduan publik
    $this->actingAs($bendahara)
        ->get(route('pengaduan.show', ['complaint' => $complaint->public_id]))
        ->assertOk();

    // Ketua dapat mengembalikan pengaduan menjadi privat
    $this->actingAs($ketua)
        ->post(route('pengurus.pengaduan.public', ['complaint' => $complaint->public_id]), [
            'is_public' => false,
        ])
        ->assertRedirect(route('pengurus.pengaduan.index'));

    $this->actingAs($wargaLain['user'])
        ->get(route('pengaduan.show', ['complaint' => $complaint->public_id]))
        ->assertNotFound();
});

test('alur status pengaduan, tanggapan wajib, foto penyelesaian, dan notifikasi in-app tanpa WA (FR-ADU-03)', function () {
    Storage::fake('local');

    $pelapor = createComplaintResident('Siti Pelapor', 'Jl. Anggrek No. 5', '0301', '0301');
    $sekretaris = userWithRole('sekretaris');
    $ketua = userWithRole('ketua');
    $bendahara = userWithRole('bendahara');

    $this->actingAs($pelapor['user'])
        ->post(route('pengaduan.store'), [
            'category' => ComplaintCategory::Kebersihan->value,
            'title' => 'Drainase mampet di blok C',
            'description' => 'Air hujan menggenang karena saluran drainase tersumbat lumpur.',
            'location' => 'Blok C RT 66',
        ])
        ->assertRedirect();

    /** @var Complaint $complaint */
    $complaint = Complaint::query()->firstOrFail();

    // Warga & Bendahara tidak boleh mengubah status
    $this->actingAs($pelapor['user'])
        ->post(route('pengurus.pengaduan.status', ['complaint' => $complaint->public_id]), [
            'status' => ComplaintStatus::Diproses->value,
            'response' => 'Mencoba ubah sendiri',
        ])
        ->assertForbidden();

    $this->actingAs($bendahara)
        ->post(route('pengurus.pengaduan.status', ['complaint' => $complaint->public_id]), [
            'status' => ComplaintStatus::Diproses->value,
            'response' => 'Mencoba ubah sebagai bendahara',
        ])
        ->assertForbidden();

    // Tanggapan wajib diisi
    $this->actingAs($sekretaris)
        ->post(route('pengurus.pengaduan.status', ['complaint' => $complaint->public_id]), [
            'status' => ComplaintStatus::Diproses->value,
            'response' => '',
        ])
        ->assertSessionHasErrors('response');

    // Transisi langsung diterima -> selesai ditolak
    $this->actingAs($sekretaris)
        ->post(route('pengurus.pengaduan.status', ['complaint' => $complaint->public_id]), [
            'status' => ComplaintStatus::Selesai->value,
            'response' => 'Langsung selesai tanpa diproses',
        ])
        ->assertSessionHasErrors('status');

    // Sekretaris memproses pengaduan (diterima -> diproses)
    $this->actingAs($sekretaris)
        ->post(route('pengurus.pengaduan.status', ['complaint' => $complaint->public_id]), [
            'status' => ComplaintStatus::Diproses->value,
            'response' => 'Tim kerja bakti sudah dijadwalkan hari Minggu pagi.',
        ])
        ->assertRedirect(route('pengurus.pengaduan.index'));

    $complaint->refresh();
    expect($complaint->status)->toBe(ComplaintStatus::Diproses);

    // Ketua menyelesaikan pengaduan dengan foto penyelesaian (diproses -> selesai)
    $this->travel(1)->minutes();
    $this->actingAs($ketua)
        ->post(route('pengurus.pengaduan.status', ['complaint' => $complaint->public_id]), [
            'status' => ComplaintStatus::Selesai->value,
            'response' => 'Saluran drainase sudah dibersihkan dan air kembali mengalir lancar.',
            'photo' => UploadedFile::fake()->image('selesai.jpg', 1200, 900),
        ])
        ->assertRedirect(route('pengurus.pengaduan.index'));

    $complaint->refresh();
    expect($complaint->status)->toBe(ComplaintStatus::Selesai);

    // Status terminal (selesai) tidak dapat diubah lagi
    $this->actingAs($ketua)
        ->post(route('pengurus.pengaduan.status', ['complaint' => $complaint->public_id]), [
            'status' => ComplaintStatus::Ditolak->value,
            'response' => 'Mencoba ubah dari selesai',
        ])
        ->assertSessionHasErrors('status');

    // Pelapor menerima 2 notifikasi in-app ComplaintUpdated dan 0 pesan WhatsApp
    $notifications = $pelapor['user']->notifications()->reorder('created_at')->get();
    expect($notifications)->toHaveCount(2);
    expect($notifications[0]->type)->toBe(ComplaintUpdated::class);
    expect($notifications[0]->data['kind'])->toBe('complaint_updated');
    expect($notifications[0]->data['status'])->toBe(ComplaintStatus::Diproses->value);
    expect($notifications[1]->data['status'])->toBe(ComplaintStatus::Selesai->value);
    expect(WhatsAppMessage::query()->count())->toBe(0);

    // Audit log mencatat kedua transisi
    expect(AuditLog::query()->where('action', 'complaint.status_updated')->where('subject_id', (string) $complaint->id)->count())->toBe(2);

    // Pelapor melihat riwayat lengkap + foto penyelesaian dengan actor_label berbasis peran
    $this->actingAs($pelapor['user'])
        ->get(route('pengaduan.show', ['complaint' => $complaint->public_id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengaduan/Show')
            ->where('complaint.status', ComplaintStatus::Selesai->value)
            ->has('complaint.updates', 2)
            ->where('complaint.updates.0.from_status', ComplaintStatus::Diterima->value)
            ->where('complaint.updates.0.to_status', ComplaintStatus::Diproses->value)
            ->where('complaint.updates.0.actor_label', 'Sekretaris')
            ->where('complaint.updates.0.photo', null)
            ->where('complaint.updates.1.from_status', ComplaintStatus::Diproses->value)
            ->where('complaint.updates.1.to_status', ComplaintStatus::Selesai->value)
            ->where('complaint.updates.1.actor_label', 'Ketua RT')
            ->whereType('complaint.updates.1.photo.url', 'string')
        );

    $resolutionPhoto = $complaint->photos()->where('kind', ComplaintPhotoKind::Penyelesaian->value)->firstOrFail();
    $this->actingAs($pelapor['user'])->get($resolutionPhoto->url())->assertOk();
});

test('pengaduan dapat ditolak dari diterima dan filter pengurus berfungsi', function () {
    $pelapor = createComplaintResident('Dedi Pelapor', 'Jl. Flamboyan No. 7', '0401', '0401');
    $sekretaris = userWithRole('sekretaris');

    $this->actingAs($pelapor['user'])
        ->post(route('pengaduan.store'), [
            'category' => ComplaintCategory::Sosial->value,
            'title' => 'Laporan duplikat',
            'description' => 'Laporan yang sama sudah pernah diselesaikan minggu lalu.',
            'location' => 'RT 66',
        ])
        ->assertRedirect();

    /** @var Complaint $complaint */
    $complaint = Complaint::query()->firstOrFail();

    $this->actingAs($sekretaris)
        ->post(route('pengurus.pengaduan.status', ['complaint' => $complaint->public_id]), [
            'status' => ComplaintStatus::Ditolak->value,
            'response' => 'Laporan ini duplikat dengan pengaduan yang sudah selesai.',
        ])
        ->assertRedirect(route('pengurus.pengaduan.index'));

    $complaint->refresh();
    expect($complaint->status)->toBe(ComplaintStatus::Ditolak);

    // Filter status & kategori di halaman pengurus
    $this->actingAs($sekretaris)
        ->get(route('pengurus.pengaduan.index', [
            'status' => ComplaintStatus::Ditolak->value,
            'category' => ComplaintCategory::Sosial->value,
            'visibility' => 'privat',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pengurus/Pengaduan/Index')
            ->has('complaints.data', 1)
            ->where('complaints.data.0.allowed_next_statuses', [])
            ->where('complaints.data.0.can.update_status', false)
            ->where('filters.status', ComplaintStatus::Ditolak->value)
            ->where('filters.category', ComplaintCategory::Sosial->value)
            ->where('filters.visibility', 'privat')
        );
});
