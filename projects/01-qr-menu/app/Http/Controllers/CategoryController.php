<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('categories/index', [
            'categories' => Category::query()
                ->withCount('products')
                ->ordered()
                ->get(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->toModelData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Category added.']);

        return to_route('categories.index');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->toModelData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Category updated.']);

        return to_route('categories.index');
    }

    public function destroy(Category $category): RedirectResponse
    {
        // The database deletes the product rows (cascadeOnDelete), but it knows nothing
        // about files on disk. We delete the images before the rows are gone.
        $paths = $category->products()->whereNotNull('image_path')->pluck('image_path');
        Storage::disk('public')->delete($paths->all());

        $category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Category deleted.']);

        return to_route('categories.index');
    }
}
