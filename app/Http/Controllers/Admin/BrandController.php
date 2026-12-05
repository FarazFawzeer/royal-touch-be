<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BrandController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        $brands = Brand::withCount('products')
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')->paginate(20)->withQueryString();
        $editing = $request->edit ? Brand::find($request->edit) : null;

        return view('catalog.brands', compact('brands', 'editing'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Brand::create($data);

        return back()->with('success', 'Brand added.');
    }

    public function update(Request $request, Brand $brand)
    {
        $data = $this->validated($request, $brand);
        if (isset($data['logo'])) {
            $this->deleteUpload($brand->logo);
        }
        $brand->update($data);

        return redirect()->route('admin.brands.index')->with('success', 'Brand updated.');
    }

    public function destroy(Brand $brand)
    {
        if ($brand->products()->exists()) {
            return back()->with('error', 'This brand has products. Move them to another brand first.');
        }
        $this->deleteUpload($brand->logo);
        $brand->delete();

        return back()->with('success', 'Brand deleted.');
    }

    private function validated(Request $request, ?Brand $brand = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('brands', 'name')->ignore($brand)],
            'logo' => 'nullable|image|max:2048',
        ]);
        $data['slug'] = Str::slug($data['name']);
        $data['is_active'] = $request->boolean('is_active', true);
        if ($request->hasFile('logo')) {
            $data['logo'] = $this->storeUpload($request->file('logo'), 'brands');
        } else {
            unset($data['logo']);
        }

        return $data;
    }
}
