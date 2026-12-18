<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryStoreRequest;
use App\Http\Requests\CategoryUpdateRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        // withCount dodaje tickets_count bez učitavanja samih tiketa (jedan COUNT upit).
        $categories = Category::withCount('tickets')->orderBy('name')->get();

        return view('category.index', [
            'categories' => $categories,
        ]);
    }

    public function create(Request $request): View
    {
        return view('category.create');
    }

    public function store(CategoryStoreRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        $request->session()->flash('category.id', $category->id);

        return redirect()->route('categories.index')->with('success', "Kategorija „{$category->name}” je dodata.");
    }

    public function show(Request $request, Category $category): View
    {
        $category->loadCount('tickets')->load(['tickets' => fn ($query) => $query->latest()->latest('id')->limit(10)]);

        return view('category.show', [
            'category' => $category,
        ]);
    }

    public function edit(Request $request, Category $category): View
    {
        return view('category.edit', [
            'category' => $category,
        ]);
    }

    public function update(CategoryUpdateRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        $request->session()->flash('category.id', $category->id);

        return redirect()->route('categories.index')->with('success', "Kategorija „{$category->name}” je izmenjena.");
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        // Tiketi pokazuju na ovaj zapis (strani ključ); brisanje bi ih ostavilo bez kategorije.
        if ($category->tickets()->exists()) {
            return redirect()
                ->route('categories.index')
                ->with('error', 'Ne može se obrisati – postoje tiketi u ovoj kategoriji.');
        }

        $category->delete();

        return redirect()->route('categories.index')->with('success', "Kategorija „{$category->name}” je obrisana.");
    }
}
