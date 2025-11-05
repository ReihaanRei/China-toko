<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Inventory::with('product')->latest();

        if ($request->product) {
            $query->whereHas('product', function ($q) use ($request) {
                $q->where('nama', 'like', '%' . $request->product . '%');
            });
        }

        if ($request->tipe) {
            $query->where('tipe', $request->tipe);
        }

        $purchases = Purchase::latest()->get();

        return Inertia::render('Admin/Inventory/Index', [
            'products' => Product::all(),
            'logs' => $query->get(),
            'purchases' => $purchases,
            'filters' => $request->only('product', 'tipe'),
        ]);
    }

    public function storeMasuk(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'jumlah' => 'required|integer|min:1',
            'keterangan' => 'nullable|string'
        ]);

        Inventory::create([
            'product_id' => $data['product_id'],
            'jumlah' => $data['jumlah'],
            'tipe' => 'masuk',
            'keterangan' => $data['keterangan'],
        ]);

        $product = Product::find($data['product_id']);
        $product->increment('stok', $data['jumlah']);

        return redirect()->route('inventory.index');
    }

    public function storeKeluar(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'jumlah' => 'required|integer|min:1',
            'keterangan' => 'nullable|string'
        ]);

        $product = Product::find($data['product_id']);
        if ($product->stok < $data['jumlah']) {
            return back()->withErrors(['jumlah' => 'Stok tidak cukup']);
        }

        Inventory::create([
            'product_id' => $data['product_id'],
            'jumlah' => $data['jumlah'],
            'tipe' => 'keluar',
            'keterangan' => $data['keterangan'],
        ]);

        $product->decrement('stok', $data['jumlah']);

        return redirect()->route('inventory.index');
    }

    public function report()
    {
        $report = Inventory::with('product')
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as bulan, tipe, product_id, SUM(jumlah) as total_jumlah")
            ->groupBy('bulan', 'tipe', 'product_id')
            ->orderBy('bulan')
            ->get()
            ->groupBy('bulan')
            ->map(function ($items, $bulan) {
                $masuk = 0;
                $keluar = 0;
                $pendapatan = 0;

                foreach ($items as $item) {
                    if ($item->tipe === 'masuk') {
                        $masuk += $item->total_jumlah;
                    } elseif ($item->tipe === 'keluar') {
                        $keluar += $item->total_jumlah;
                        $pendapatan += $item->total_jumlah * ($item->product->harga ?? 0);
                    }
                }

                return [
                    'bulan' => $bulan,
                    'masuk' => $masuk,
                    'keluar' => $keluar,
                    'pendapatan' => $pendapatan,
                ];
            })
            ->values();

        return Inertia::render('Admin/Inventory/Laporan', [
            'monthlyReport' => $report,
        ]);
    }
}
