<?php

namespace App\Http\Controllers\Informasi;

use App\Domain\Informasi\Enums\EmergencyContactCategory;
use App\Domain\Informasi\Models\EmergencyContact;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EmergencyContactController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', EmergencyContact::class);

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

        return Inertia::render('KontakDarurat/Index', [
            'contacts' => $contacts,
            'categories' => $categories,
            'filters' => [
                'category' => $categoryFilter,
            ],
        ]);
    }
}
