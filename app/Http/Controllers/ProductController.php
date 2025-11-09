<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ProductsExport;
use Spatie\Browsershot\Browsershot;
use App\Models\Supplier;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // return view('layouts-percobaan.app');
        // $data = Product::paginate(perPage: 2);
        // return view('master-data.product-master.index-product', compact('data'));

        // Membuat query builder baru untuk model Product\
        $query = Product::with('supplier');
        // $query = Product::query();

        // Cek apakah ada parameter 'search' di request
        if ($request->has('search') && $request->search != '') {

            // Melakukan pencarian berdasarkan nama produk atau informasi
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', '%' . $search . '%');
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'id'); // default: id
        $sortOrder = $request->get('sort_order', 'asc'); // default: asc

        // Validasi agar hanya kolom tertentu yang bisa di-sort
        $allowedSorts = ['product_name', 'unit', 'type', 'information', 'qty', 'producer', 'id'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $data = $query->paginate(2)->appends($request->all());

        // return $data;
        return view('master-data.product-master.index-product', compact('data'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $suppliers = Supplier::all();
        return view("master-data.product-master.create-product", compact('suppliers')); //ganti jadi suppliers (sblmnya data)
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validasi_data = $request->validate([
                'product_name' => 'required|string|max:225',
                'unit' => 'required|string|max:225',
                'type' => 'required|string|max:225',
                'information' => 'nullable|string',
                'qty' => 'required|integer',
                'producer' => 'required|string|max:225',
                'supplier_id' => 'required|exists:suppliers,id',
            ]);

            Product::create($validasi_data);

            // Success notification
            return redirect()->route('product-index')->with('success', 'Product created successfully');
        } catch (\Exception $e) {
            // Error notification
            return redirect()->back()->with('error', 'Failed to create product: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {

        //ADA 2 CARA MENAMPILKAN DETAIL PRODUCT
        //PAKAI FIND ATAU findOrFail
        $product = Product::findOrFail($id);
        return view('master-data.product-master.detail-product', compact('product'));

        // $product = Product::find($id);
        // if(!$product){
        //     return redirect()->route('product-index')->with('error', 'Product not found');
        // }
        // return view ('product-detail', compact ('product'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $product = Product::findOrFail($id);
        return view('master-data.product-master.edit-product', compact('product'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try {
            $request->validate([
                'product_name' => 'required|string|max:225',
                'unit' => 'required|string|max:225',
                'type' => 'required|string|max:225',
                'information' => 'nullable|string',
                'qty' => 'required|integer|min:1',
                'producer' => 'required|string|max:225',
            ]);

            $product = Product::findOrFail($id);
            $product->update($request->all());

            // Success notification
            return redirect()->route('product-index')->with('success', 'Product updated successfully');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to update product: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $product = Product::find($id);
        if($product) {
            $product->delete();
            return redirect()->back()->with('success', 'Product berhasil dihapus');
        }
        return redirect()->back()->with('error', 'Product tidak ditemukan');
    }

    public function exportExcel(){
        return Excel::download(new ProductsExport, 'product.xlsx');
    }

    public function exportPdf()
    {
        $periode_mulai = Product::min('created_at');
        $periode_selesai = Product::max('created_at');
        $products = Product::all();

        $html = view('exports.products-pdf', compact('products', 'periode_mulai', 'periode_selesai'))->render();

        $path = storage_path('app/public/products.pdf');

        Browsershot::html($html)
            ->setOption('landscape', true)
            ->margins(10, 10, 10, 10)
            ->format('A4')
            ->savePdf($path);

        return response()->download($path);
    }

    public function exportJpg()
    {
        $periode_mulai = Product::min('created_at');
        $periode_selesai = Product::max('created_at');
        $products = Product::all();

        $html = view('exports.products-pdf', compact('products', 'periode_mulai', 'periode_selesai'))->render();
        $path = storage_path('app/public/products.jpg');

        Browsershot::html($html)
            ->windowSize(1600, 900)
            ->setOption('landscape', true)
            ->save($path);

        return response()->download($path);
    }
}
