<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomeSlide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HomeSlideController extends Controller
{
    public function index()
    {
        $slides = HomeSlide::query()->orderBy('sort_order')->orderBy('id')->get();

        return view('admin.slides.index', compact('slides'));
    }

    public function create()
    {
        return view('admin.slides.form', ['slide' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validateSlide($request, true);
        unset($data['image']);
        $data['image_path'] = $request->file('image')->store('slides', 'public');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        HomeSlide::query()->create($data);

        return redirect()->route('admin.slides.index')->with('success', 'Slide publicado.');
    }

    public function edit(HomeSlide $slide)
    {
        return view('admin.slides.form', compact('slide'));
    }

    public function update(Request $request, HomeSlide $slide)
    {
        $data = $this->validateSlide($request, false);
        unset($data['image']);
        if ($request->file('image')) {
            Storage::disk('public')->delete($slide->image_path);
            $data['image_path'] = $request->file('image')->store('slides', 'public');
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        $slide->update($data);

        return redirect()->route('admin.slides.index')->with('success', 'Slide actualizado.');
    }

    public function destroy(HomeSlide $slide)
    {
        Storage::disk('public')->delete($slide->image_path);
        $slide->delete();

        return redirect()->route('admin.slides.index')->with('success', 'Slide eliminado.');
    }

    /** @return array<string, mixed> */
    private function validateSlide(Request $request, bool $creating): array
    {
        return $request->validate([
            'title' => 'nullable|string|max:125',
            'link_url' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'is_active' => 'nullable|boolean',
            'image' => [$creating ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'image.required' => 'Subí una imagen para el slide.',
            'image.image' => 'El slide tiene que ser jpg, png o webp.',
            'image.max' => 'La imagen puede pesar hasta 4 MB.',
        ]);
    }
}
