<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use App\Models\Stock;
use App\Models\Product;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StockMovementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:1',
            'movement_type' => 'required|in:in,out',
        ]);

        $qty = (int) $data['quantity'];
        $type = $data['movement_type'];
        $delta = $type === 'in' ? $qty : -$qty;

        StockMovement::create([
            'product_id' => $product->id,
            'quantity' => $qty,
            'movement_type' => $type,
            'movable_type' => \App\Models\User::class,
            'movable_id' => optional(auth()->user())->id,
        ]);

        $stock = $product->stock;
        if ($stock) {
            $stock->quantity = max(0, $stock->quantity + $delta);
            $stock->save();
        } else {
            $stockQty = max(0, $delta);
            Stock::create(['product_id' => $product->id, 'quantity' => $stockQty]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Display the specified resource.
     */
    public function show(StockMovement $stockMovement)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(StockMovement $stockMovement)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, StockMovement $stockMovement)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(StockMovement $stockMovement)
    {
        //
    }
}
