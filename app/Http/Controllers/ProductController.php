<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Stock;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $columns = [
            ['data' => 'id', 'title' => 'ID'],
            ['data' => 'name', 'title' => 'Nombre'],
            ['data' => 'price', 'title' => 'Precio'],
            ['data' => 'stock_quantity', 'title' => 'Stock'],
            ['data' => 'actions', 'title' => 'Acciones', 'orderable' => false, 'searchable' => false],
        ];

        return view('products.index', compact('columns'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric',
            'stock_quantity' => 'nullable|integer',
        ]);

        $product = Product::create(Arr::only($data, ['name', 'description', 'price']));

        $qty = isset($data['stock_quantity']) ? (int)$data['stock_quantity'] : 0;
        Stock::create(['product_id' => $product->id, 'quantity' => $qty]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'product_id' => $product->id]);
        }

        return redirect()->route('products.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    {
        // Devuelve JSON para edición desde modal
        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'stock_quantity' => optional($product->stock)->quantity ?? 0,
            ]);
        }

        return view('products.show', compact('product'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product)
    {
        // Devuelve JSON para edición desde modal (AJAX)
        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'stock_quantity' => optional($product->stock)->quantity ?? 0,
            ]);
        }

        return view('products.edit', compact('product'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric',
            'stock_quantity' => 'nullable|integer',
        ]);

        $product->update(Arr::only($data, ['name', 'description', 'price']));

        $qty = isset($data['stock_quantity']) ? (int)$data['stock_quantity'] : 0;
        if ($product->stock) {
            $product->stock->update(['quantity' => $qty]);
        } else {
            Stock::create(['product_id' => $product->id, 'quantity' => $qty]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'product_id' => $product->id]);
        }

        return redirect()->route('products.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        $product->delete();
        if (request()->wantsJson() || request()->ajax()) {
            return response()->json(['success' => true]);
        }
        return redirect()->route('products.index');
    }

    /**
     * Crea un movimiento de stock y actualiza la cantidad en `stock`.
     * Espera: { quantity: int, movement_type: 'in'|'out' }
     */
    // stock movements handled in StockMovementController

    /**
     * Endpoint AJAX que devuelve columnas y datos de productos (incluye cantidad en stock).
     * Acepta filtros en `filters` (objeto) por cualquier campo: si se envía `q` hace búsqueda en nombre/description.
     */
    public function data(Request $request)
    {
        $filters = $request->input('filters', []);

        $query = Product::query()->with('stock');

        foreach ($filters as $key => $value) {
            if ($value === null || $value === '') continue;

            if (is_array($value)) {
                $query->whereIn($key, $value);
                continue;
            }

            if ($key === 'q') {
                $query->where(function ($q) use ($value) {
                    $q->where('name', 'like', "%{$value}%")
                        ->orWhere('description', 'like', "%{$value}%");
                });
                continue;
            }

            $query->where($key, $value);
        }

        $products = $query->get();

        $data = $products->map(function ($p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'price' => $p->price,
                'stock_quantity' => optional($p->stock)->quantity ?? 0,
                'actions' => '<button type="button" class="edit-product px-2 py-1 bg-yellow-500 text-white rounded mr-2" data-id="' . $p->id . '" title="Editar" aria-label="Editar">' .
                    '<i class="fas fa-edit"></i>' .
                    '</button>' .
                    '<button type="button" class="stock-product px-2 py-1 bg-indigo-600 text-white rounded mr-2" data-id="' . $p->id . '" title="Ajustar stock" aria-label="Ajustar stock">' .
                    '<i class="fas fa-boxes"></i>' .
                    '</button>' .
                    '<button type="button" class="delete-product px-2 py-1 bg-red-600 text-white rounded" data-id="' . $p->id . '" title="Eliminar" aria-label="Eliminar">' .
                    '<i class="fas fa-trash"></i>' .
                    '</button>',
            ];
        })->values();

        $columns = [
            ['data' => 'id', 'title' => 'ID'],
            ['data' => 'name', 'title' => 'Nombre'],
            ['data' => 'price', 'title' => 'Precio'],
            ['data' => 'stock_quantity', 'title' => 'Stock'],
            ['data' => 'actions', 'title' => 'Acciones', 'orderable' => false, 'searchable' => false],
        ];

        return response()->json([
            'columns' => $columns,
            'data' => $data,
        ]);
    }
}
