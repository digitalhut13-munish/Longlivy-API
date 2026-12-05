<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Integrations\BarcodeLookupService;
use App\Http\Controllers\Controller;
use App\Models\ExternalFood;
use App\Models\Food;
use App\Services\Nutrition\FoodService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;

class FoodDatabaseController extends Controller
{
    public function __construct(
        private readonly FoodService $foodService,
        private readonly BarcodeLookupService $barcodeLookup
    ) {
    }

    /**
     * Search the external food database proxy.
     *
     * Results come from the cached external_foods table (populated by
     * barcode lookups and scheduled imports). Open Food Facts is only
     * called for barcode misses, not for search-as-you-type.
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'lang' => ['nullable', 'in:en,de'],
        ]);

        $query = ExternalFood::query();

        $term = mb_strtolower(trim($validated['q']));
        $expanded = str_replace(
            ['ä', 'ö', 'ü', 'ß'],
            ['ae', 'oe', 'ue', 'ss'],
            $term
        );

        $ascii = Str::ascii($term);
        $asciiExpanded = Str::ascii($expanded);

        $like = '%'.$term.'%';
        $likeExpanded = '%'.$expanded.'%';
        $likeAscii = '%'.$ascii.'%';
        $likeAsciiExpanded = '%'.$asciiExpanded.'%';

        $query->where(function ($builder) use (
            $like, $likeExpanded, $likeAscii, $likeAsciiExpanded
        ) {
            $builder->where('search_text', 'like', $like)
                ->orWhere('search_text', 'like', $likeExpanded)
                ->orWhere('search_text', 'like', $likeAscii)
                ->orWhere('search_text', 'like', $likeAsciiExpanded)
                ->orWhere('name', 'like', $like)
                ->orWhere('name_de', 'like', $like)
                ->orWhere('brand', 'like', $like);
        });

        // Exact matches first, then starts-with, then contains.
        $query->orderByRaw(
            'CASE '
            .'WHEN LOWER(name) = ? THEN 0 '
            .'WHEN LOWER(name_de) = ? THEN 0 '
            .'WHEN LOWER(name) LIKE ? THEN 1 '
            .'WHEN LOWER(name_de) LIKE ? THEN 1 '
            .'WHEN LOWER(brand) = ? THEN 2 '
            .'WHEN LOWER(brand) LIKE ? THEN 2 '
            .'ELSE 3 END',
            [
                $term, $term,
                $term.'%', $term.'%',
                $term, $term.'%',
            ]
        );

        $query->orderBy('is_custom', 'desc');
        $query->orderBy('name');

        $perPage = (int) ($validated['per_page'] ?? 20);
        $results = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Food database search results.',
            'data' => [
                'foods' => collect($results->items())->map(fn ($item) => $this->normalizeExternalFood($item))->all(),
                'meta' => [
                    'current_page' => $results->currentPage(),
                    'per_page' => $results->perPage(),
                    'total' => $results->total(),
                    'last_page' => $results->lastPage(),
                ],
            ],
        ]);
    }

    /**
     * Look up a product by barcode.
     *
     * Order: own catalog → cache → Open Food Facts → store.
     */
    public function barcode(
        Request $request,
        string $code,
        BarcodeLookupService $lookup
    ): JsonResponse {
        if (! preg_match('/^\d{8}$|^\d{12}$|^\d{13}$|^\d{14}$/', $code)) {
            return response()->json([
                'success' => false,
                'message' => 'The barcode must be 8, 12, 13 or 14 digits.',
                'errors' => [
                    'code' => [
                        'The barcode must be 8, 12, 13 or 14 digits.',
                    ],
                ],
            ], 422);
        }

        // 1. Own catalog (shared or user's own).
        $local = Food::where('barcode', $code)
            ->where(function ($builder) use ($request) {
                $builder->where('is_custom', false)
                    ->orWhere('user_id', $request->user()->id);
            })
            ->first();

        if ($local !== null) {
            return response()->json([
                'success' => true,
                'data' => [
                    'food' => $this->foodResourceArray($local),
                ],
            ]);
        }

        // 2. Cache.
        $cached = ExternalFood::where('barcode', $code)->first();

        if ($cached !== null) {
            return response()->json([
                'success' => true,
                'data' => [
                    'food' => $this->normalizeExternalFood($cached),
                ],
            ]);
        }

        // 3. Open Food Facts.
        $remote = $lookup->lookup($code);

        if ($remote === null) {
            return response()->json([
                'success' => false,
                'message' => 'Barcode not known.',
                'data' => [
                    'barcode' => $code,
                ],
            ], 404);
        }

        // 4. Store as catalog food.
        $isLiquid = in_array(
            strtolower((string) ($remote['unit'] ?? '')),
            ['ml', 'l'],
            true
        );

        $food = $this->foodService->findOrCreateCatalog([
            'name' => $remote['name'] ?? 'Unknown product',
            'name_en' => $remote['name_en'] ?? null,
            'name_de' => $remote['name_de'] ?? null,
            'brand' => $remote['brand'] ?? null,
            'barcode' => $code,
            'base_unit' => $isLiquid ? 'ml' : 'g',
            'base_amount' => 100,
            'calories' => $remote['calories'] ?? null,
            'protein' => $remote['protein'] ?? null,
            'carbohydrates' => $remote['carbohydrates'] ?? null,
            'fat' => $remote['fat'] ?? null,
            'fiber' => $remote['fiber'] ?? null,
            'sugar' => $remote['sugar'] ?? null,
            'salt' => $remote['salt'] ?? null,
            'saturated_fat' => $remote['saturated_fat'] ?? null,
            'sodium' => $remote['sodium'] ?? null,
            'sodium_unit' => $remote['sodium_unit'] ?? null,
            'verified' => true,
            'is_custom' => false,
            'source' => $remote['source'] ?? 'open_food_facts',
            'external_id' => $code,
        ]);

        // Also cache in external_foods.
        ExternalFood::updateOrCreate(
            ['source' => 'open_food_facts', 'source_id' => $code],
            [
                'barcode' => $code,
                'name' => $remote['name'] ?? 'Unknown product',
                'name_de' => $remote['name_de'] ?? null,
                'brand' => $remote['brand'] ?? null,
                'base_amount' => 100,
                'base_unit' => $isLiquid ? 'ml' : 'g',
                'nutrients' => [
                    'calories' => $remote['calories'] ?? null,
                    'protein' => $remote['protein'] ?? null,
                    'carbohydrates' => $remote['carbohydrates'] ?? null,
                    'fat' => $remote['fat'] ?? null,
                    'fiber' => $remote['fiber'] ?? null,
                    'sugar' => $remote['sugar'] ?? null,
                    'salt' => $remote['salt'] ?? null,
                    'sodium' => $remote['sodium'] ?? null,
                ],
                'attribution' => '© Open Food Facts contributors (ODbL)',
                'retrieved_at' => now(),
                'search_text' => $this->buildSearchText(
                    $remote['name'] ?? '',
                    $remote['brand'] ?? null,
                    $remote['name_de'] ?? null
                ),
            ]
        );

        return response()->json([
            'success' => true,
            'data' => [
                'food' => $this->foodResourceArray($food),
            ],
        ], 201);
    }

    private function normalizeExternalFood(ExternalFood $item): array
    {
        $nutrients = is_array($item->nutrients) ? $item->nutrients : [];
        $units = is_array($item->units) ? $item->units : [];

        return [
            'source' => $item->source,
            'source_id' => $item->source_id,
            'name' => $item->name,
            'name_de' => $item->name_de,
            'brand' => $item->brand,
            'barcode' => $item->barcode,
            'category' => $item->category,
            'image_url' => $item->image_url,
            'base_amount' => (float) $item->base_amount,
            'base_unit' => $item->base_unit,
            'nutrients' => [
                'calories' => $nutrients['calories'] ?? null,
                'protein' => $nutrients['protein'] ?? null,
                'carbohydrates' => $nutrients['carbohydrates'] ?? null,
                'fat' => $nutrients['fat'] ?? null,
                'fiber' => $nutrients['fiber'] ?? null,
                'sugar' => $nutrients['sugar'] ?? null,
                'salt' => $nutrients['salt'] ?? null,
                'sodium' => $nutrients['sodium'] ?? null,
                'sodium_unit' => $nutrients['sodium_unit'] ?? null,
            ],
            'units' => array_values($units),
            'attribution' => $item->attribution,
            'retrieved_at' => $item->retrieved_at?->toDateString(),
        ];
    }

    private function foodResourceArray(Food $food): array
    {
        return [
            'id' => $food->id,
            'name' => $food->name,
            'name_en' => $food->name_en,
            'name_de' => $food->name_de,
            'brand' => $food->brand,
            'barcode' => $food->barcode,
            'base_unit' => $food->base_unit,
            'base_amount' => $food->base_amount,
            'nutrients' => [
                'calories' => $food->calories,
                'protein' => $food->protein,
                'carbohydrates' => $food->carbohydrates,
                'fat' => $food->fat,
                'fiber' => $food->fiber,
                'sugar' => $food->sugar,
                'salt' => $food->salt,
                'sodium' => $food->sodium,
                'sodium_unit' => $food->sodium_unit,
            ],
            'units' => $food->foodUnits->map(fn ($unit) => [
                'id' => $unit->id,
                'unit' => $unit->unit,
                'label_en' => $unit->label_en,
                'label_de' => $unit->label_de,
                'grams' => $unit->grams,
                'milliliters' => $unit->milliliters,
            ])->values(),
            'source' => $food->source,
            'attribution' => $food->attribution ?? null,
            'verified' => $food->verified,
            'is_custom' => $food->is_custom,
            'owned' => $food->user_id !== null,
        ];
    }

    private function buildSearchText(?string $name, ?string $brand, ?string $nameDe): string
    {
        $parts = array_filter([$name, $nameDe, $brand]);
        $text = mb_strtolower(implode(' ', $parts));
        $expanded = str_replace(
            ['ä', 'ö', 'ü', 'ß'],
            ['ae', 'oe', 'ue', 'ss'],
            $text
        );
        $search = Str::ascii($text).' '.Str::ascii($expanded);

        return trim(preg_replace('/\s+/', ' ', $search) ?? '');
    }
}
