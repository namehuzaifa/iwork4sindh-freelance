<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories', [
            'categories' => Category::withCount(['freelancers', 'projects', 'skills'])->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $category = Category::create($data + ['slug' => $this->slug($data['name'])]);
        AdminActivity::record('category.created', "Added category “{$category->name}”", $category);

        return back()->with('status', 'Category added.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        // The slug never changes: links to the category use it.
        $category->update($this->validated($request, $category));
        AdminActivity::record('category.updated', "Changed category “{$category->name}”", $category);

        return back()->with('status', 'Category saved.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->freelancers()->exists() || $category->projects()->exists()) {
            return back()->with('error', 'Freelancers or projects use this category, so it cannot be deleted. Hide it instead.');
        }
        $category->delete();
        AdminActivity::record('category.deleted', "Deleted category “{$category->name}”");

        return back()->with('status', 'Category deleted.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('categories')->ignore($category?->id)],
            'icon' => ['required', 'string', 'max:40', 'regex:/^bi-[a-z0-9-]+$/'],
            'sort_order' => ['required', 'integer', 'between:0,999'],
            'is_active' => ['required', 'boolean'],
        ], ['icon.regex' => 'Use a Bootstrap icon name, e.g. bi-palette.']);
    }

    private function slug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'category', 40, '');
        $slug = $base;
        for ($i = 2; Category::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
