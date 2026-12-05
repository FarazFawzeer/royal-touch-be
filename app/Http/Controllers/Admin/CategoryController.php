<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        $categories = Category::with('parent')->withCount('products')
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('parent_id')->orderBy('name')->paginate(25)->withQueryString();
        $parents = Category::whereNull('parent_id')->orderBy('name')->get();
        $editing = $request->edit ? Category::find($request->edit) : null;

        return view('catalog.categories', compact('categories', 'parents', 'editing'));
    }

    public function store(Request $request)
    {
        Category::create($this->validated($request));

        return back()->with('success', 'Category added.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validated($request, $category);
        if (($data['parent_id'] ?? null) == $category->id) {
            $data['parent_id'] = null;
        }
        if (isset($data['image'])) {
            $this->deleteUpload($category->image);
        }
        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists() || $category->children()->exists()) {
            return back()->with('error', 'This category still has products or sub-categories.');
        }
        $this->deleteUpload($category->image);
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'image' => 'nullable|image|max:2048',
        ]);
        $slug = Str::slug($data['name']);
        $exists = Category::where('slug', $slug)->when($category, fn ($q) => $q->whereKeyNot($category->id))->exists();
        $data['slug'] = $exists ? $slug.'-'.Str::lower(Str::random(4)) : $slug;
        $data['is_active'] = $request->boolean('is_active', true);
        if ($request->hasFile('image')) {
            $data['image'] = $this->storeUpload($request->file('image'), 'categories');
        } else {
            unset($data['image']);
        }

        return $data;
    }
}
