<?php

namespace App\Http\Controllers\Pengurus;

use App\Domain\Informasi\Actions\CreateEmergencyContact;
use App\Domain\Informasi\Actions\DeleteEmergencyContact;
use App\Domain\Informasi\Actions\UpdateEmergencyContact;
use App\Domain\Informasi\Enums\EmergencyContactCategory;
use App\Domain\Informasi\Models\EmergencyContact;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengurus\StoreEmergencyContactRequest;
use App\Http\Requests\Pengurus\UpdateEmergencyContactRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EmergencyContactController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $viewer */
        $viewer = $request->user();
        Gate::authorize('manage', EmergencyContact::class);

        $categoryFilter = (string) $request->query('category', 'semua');
        if ($categoryFilter !== 'semua' && ! in_array($categoryFilter, EmergencyContactCategory::values(), true)) {
            $categoryFilter = 'semua';
        }

        $query = EmergencyContact::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id');

        if ($categoryFilter !== 'semua') {
            $query->where('category', $categoryFilter);
        }

        $canManage = $viewer->can('manage', EmergencyContact::class);

        $contacts = $query
            ->get()
            ->map(static fn (EmergencyContact $contact): array => [
                'public_id' => $contact->public_id,
                'category' => $contact->category->value,
                'name' => $contact->name,
                'phone' => $contact->phone,
                'phone_href' => $contact->phoneHref(),
                'whatsapp_href' => $contact->whatsappHref(),
                'address' => $contact->address,
                'sort_order' => $contact->sort_order,
                'can' => [
                    'update' => $canManage,
                    'delete' => $canManage,
                ],
            ])
            ->values()
            ->all();

        $categories = array_map(
            static fn (EmergencyContactCategory $category): array => [
                'value' => $category->value,
                'label' => $category->label(),
            ],
            EmergencyContactCategory::cases(),
        );

        return Inertia::render('Pengurus/Informasi/KontakDarurat', [
            'contacts' => $contacts,
            'categories' => $categories,
            'filters' => [
                'category' => $categoryFilter,
            ],
            'can' => [
                'create' => $viewer->can('create', EmergencyContact::class),
            ],
        ]);
    }

    public function store(StoreEmergencyContactRequest $request, CreateEmergencyContact $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $action->execute([
            'category' => $request->string('category')->toString(),
            'name' => $request->string('name')->toString(),
            'phone' => $request->string('phone')->toString(),
            'address' => $request->filled('address') ? $request->string('address')->toString() : null,
            'sort_order' => $request->filled('sort_order') ? $request->integer('sort_order') : null,
        ], $actor);

        return to_route('pengurus.kontak-darurat.index')
            ->with('success', 'Kontak darurat berhasil ditambahkan.');
    }

    public function update(UpdateEmergencyContactRequest $request, EmergencyContact $emergencyContact, UpdateEmergencyContact $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $action->execute($emergencyContact, [
            'category' => $request->string('category')->toString(),
            'name' => $request->string('name')->toString(),
            'phone' => $request->string('phone')->toString(),
            'address' => $request->filled('address') ? $request->string('address')->toString() : null,
            'sort_order' => $request->filled('sort_order') ? $request->integer('sort_order') : null,
        ], $actor);

        return to_route('pengurus.kontak-darurat.index')
            ->with('success', 'Kontak darurat berhasil diperbarui.');
    }

    public function destroy(Request $request, EmergencyContact $emergencyContact, DeleteEmergencyContact $action): RedirectResponse
    {
        Gate::authorize('delete', $emergencyContact);

        /** @var User $actor */
        $actor = $request->user();

        $action->execute($emergencyContact, $actor);

        return to_route('pengurus.kontak-darurat.index')
            ->with('success', 'Kontak darurat berhasil dihapus.');
    }
}
