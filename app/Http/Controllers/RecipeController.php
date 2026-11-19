<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Models\Product;
use Illuminate\View\View;
use App\Models\ProductUnits;
use App\Models\ProductRecipe;
use Illuminate\Http\Request;
use App\Models\ProductRecipeItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;

class RecipeController extends Controller
{
    public function index(): View
    {
        $recipes = ProductRecipe::with(['product', 'items.rawProduct', 'items.unit'])
            ->orderByDesc('id')->get();

        foreach ($recipes as $recipe) {
            $recipe->total_cost = $this->recipeCost($recipe);
        }

        return view('recipe.index', compact('recipes'));
    }

    public function create(): View
    {
        $products = Product::where('category_id', 2)
            ->whereDoesntHave('recipe')
            ->orderBy('id', 'desc')->get();

        $rawProducts = Product::where('category_id', 1)
            ->where('status', 1)
            ->with('units')
            ->orderBy('name')->get();

        $units = Unit::statusActive()->get();

        return view('recipe.create', compact('products', 'rawProducts', 'units'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id|unique:product_recipes,product_id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.raw_product_id' => 'required|exists:products,id',
            'items.*.unit_id' => 'required|exists:units,id',
            'items.*.qty' => 'required|numeric|gt:0',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();

        $recipe = ProductRecipe::create([
            'product_id' => $request->product_id,
            'notes' => $request->notes,
        ]);

        foreach ($request->items as $item) {
            $purchasePrice = $this->unitPrice($item['raw_product_id'], $item['unit_id']);
            $price = $this->number($item['price']);

            ProductRecipeItem::create([
                'product_recipe_id' => $recipe->id,
                'raw_product_id' => $item['raw_product_id'],
                'unit_id' => $item['unit_id'],
                'qty' => $item['qty'],
                'price_override' => abs($price - $purchasePrice) > 0.00005 ? $price : null,
            ]);
        }

        DB::commit();

        return redirect()->route('recipe.index')->with('success_created', 'تمت إضافة الوصفة بنجاح.');
    }

    public function show(ProductRecipe $recipe): View
    {
        $recipe->load(['product', 'items.rawProduct', 'items.unit']);
        $recipe->total_cost = $this->recipeCost($recipe);

        return view('recipe.show', compact('recipe'));
    }

    public function edit(ProductRecipe $recipe): View
    {
        $recipe->load(['items']);

        $products = Product::where('category_id', 2)
            ->where(function ($query) use ($recipe) {
                $query->whereDoesntHave('recipe')
                    ->orWhere('id', $recipe->product_id);
            })
            ->orderBy('id', 'desc')->get();

        $rawProducts = Product::where('category_id', 1)
            ->where('status', 1)
            ->with('units')
            ->orderBy('name')->get();

        $units = Unit::statusActive()->get();

        return view('recipe.edit', compact('recipe', 'products', 'rawProducts', 'units'));
    }

    public function update(Request $request, ProductRecipe $recipe): RedirectResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id|unique:product_recipes,product_id,' . $recipe->id,
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.raw_product_id' => 'required|exists:products,id',
            'items.*.unit_id' => 'required|exists:units,id',
            'items.*.qty' => 'required|numeric|gt:0',
            'items.*.price' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();

        $recipe->update([
            'product_id' => $request->product_id,
            'notes' => $request->notes,
        ]);

        ProductRecipeItem::where('product_recipe_id', $recipe->id)->delete();

        foreach ($request->items as $item) {
            $purchasePrice = $this->unitPrice($item['raw_product_id'], $item['unit_id']);
            $price = $this->number($item['price']);

            ProductRecipeItem::create([
                'product_recipe_id' => $recipe->id,
                'raw_product_id' => $item['raw_product_id'],
                'unit_id' => $item['unit_id'],
                'qty' => $item['qty'],
                'price_override' => abs($price - $purchasePrice) > 0.00005 ? $price : null,
            ]);
        }

        DB::commit();

        return redirect()->route('recipe.index')->with('success_updated', 'تم تحديث الوصفة بنجاح.');
    }

    public function destroy(ProductRecipe $recipe): RedirectResponse
    {
        $recipe->delete();

        return back()->with('success_deleted', 'تم الحذف بنجاح ');
    }

    private function recipeCost(ProductRecipe $recipe): float
    {
        $total = 0;

        foreach ($recipe->items as $item) {
            $total += (float) $item->qty * $this->itemPrice($item);
        }

        return $total;
    }

    private function itemPrice(ProductRecipeItem $item): float
    {
        if ($item->price_override !== null) {
            return (float) $item->price_override;
        }

        return $this->unitPrice($item->raw_product_id, $item->unit_id);
    }

    private function unitPrice($productId, $unitId): float
    {
        $productUnit = ProductUnits::where([
            'product_id' => $productId,
            'unit_id' => $unitId,
        ])->first();

        return (float) ($productUnit->price ?? 0);
    }

    private function number($value): float
    {
        return (float) str_replace(',', '', $value);
    }
}
