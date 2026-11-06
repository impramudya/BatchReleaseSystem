<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductMasterController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $products = Product::query()
            ->when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('product_code', 'like', "%{$search}%");
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('product-master.index', compact('products', 'search'));
    }

    public function create()
    {
        return view('product-master.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_code' => ['required', 'string', 'max:50', 'unique:products,product_code'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $product = Product::create($validated);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'create_product',
            'action_label' => 'Add Product',
            'target_type' => 'Product',
            'target_id' => $product->id,
            'details' => "Added product \"{$product->name}\" (Code: {$product->product_code}, Status: {$product->status})",
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('product-master.index')
            ->with('status', 'Product successfully added.');
    }

    public function edit(Product $product)
    {
        return view('product-master.edit', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'product_code' => [
                'required', 'string', 'max:50',
                Rule::unique('products', 'product_code')->ignore($product->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $old = [
            'product_code' => $product->product_code,
            'name' => $product->name,
            'status' => $product->status,
            'description' => $product->description,
        ];

        $product->update($validated);

        $changes = [];
        if ($old['product_code'] !== $product->product_code) {
            $changes[] = "Code: \"{$old['product_code']}\" → \"{$product->product_code}\"";
        }
        if ($old['name'] !== $product->name) {
            $changes[] = "Name: \"{$old['name']}\" → \"{$product->name}\"";
        }
        if ($old['status'] !== $product->status) {
            $changes[] = "Status: \"{$old['status']}\" → \"{$product->status}\"";
        }
        if ($old['description'] !== $product->description) {
            $changes[] = "Description updated";
        }

        $detailStr = !empty($changes) ? implode('; ', $changes) : 'No attributes modified';

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'edit_product',
            'action_label' => 'Edit Product',
            'target_type' => 'Product',
            'target_id' => $product->id,
            'details' => "Updated product \"{$old['name']}\": {$detailStr}",
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('product-master.index')
            ->with('status', 'Product successfully updated.');
    }

    public function destroy(Product $product)
    {
        if ($product->batches()->exists()) {
            return redirect()
                ->route('product-master.index')
                ->with('error', 'Product cannot be deleted because it is associated with existing batch records.');
        }

        $name = $product->name;
        $code = $product->product_code;
        $id = $product->id;

        $product->delete();

        ActivityLog::create([
            'user_id' => request()->user()?->id,
            'action' => 'delete_product',
            'action_label' => 'Delete Product',
            'target_type' => 'Product',
            'target_id' => $id,
            'details' => "Deleted product \"{$name}\" (Code: {$code})",
            'ip_address' => request()->ip(),
        ]);

        return redirect()
            ->route('product-master.index')
            ->with('status', 'Product successfully deleted.');
    }
}
