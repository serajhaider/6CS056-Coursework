<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isStudio();
    }

    public function rules(): array
    {
        $id = (int) $this->route('record');
        $name = 'required|string|max:150';
        $description = 'required|string|max:2500';
        $times = ['start' => 'required|date_format:Y-m-d\TH:i', 'end' => 'required|date_format:Y-m-d\TH:i|after:start'];
        $location = 'required|integer|exists:locations,id';

        return match ($this->route('section')) {
            'categories' => ['name' => ['required', 'string', 'max:70', Rule::unique('categories')->ignore($id)]],
            'locations' => ['name' => ['required', 'string', 'max:150', Rule::unique('locations')->ignore($id)], 'city' => $name, 'address' => 'required|string|max:255', 'instructions' => $description, 'latitude' => 'required|numeric|between:-90,90', 'longitude' => 'required|numeric|between:-180,180', 'place_id' => 'nullable|string|max:255'],
            'packages' => ['title' => $name, 'description' => $description, 'category_id' => 'required|integer|exists:categories,id', 'location_id' => $location, 'price' => 'required|integer|min:1|max:99999999', 'duration' => 'required|integer|between:1,1440', 'edits' => 'required|integer|between:1,5000', 'active' => 'required|boolean', 'featured' => 'required|boolean'],
            'photos' => ['package_id' => 'required|integer|exists:packages,id', 'alt' => $name, 'position' => 'required|integer|between:0,65535', 'cover' => 'required|boolean', 'image' => [$id ? 'nullable' : 'required', 'file', 'max:5120', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'dimensions:min_width=32,min_height=32,max_width=4200,max_height=4200']],
            'slots' => $times + ['package_id' => 'nullable|integer|exists:packages,id', 'status' => 'required|in:open,blocked'],
            'walks' => $times + ['title' => $name, 'description' => $description, 'location_id' => $location, 'capacity' => 'required|integer|between:1,200', 'status' => 'required|in:draft,published,cancelled'],
            default => abort(404)
        };
    }
}
