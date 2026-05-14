<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'buy_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0|gt:buy_price',
            'stock' => 'required|integer|min:0',
            'min_stock' => 'required|integer|min:0',
            'sku' => 'nullable|string|max:50|unique:products,sku',
            'barcode' => 'nullable|string|max:50|unique:products,barcode',
            'image' => 'nullable|image|max:2048',
            'is_active' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Category is required',
            'category_id.exists' => 'Selected category does not exist',
            'name.required' => 'Product name is required',
            'buy_price.required' => 'Buy price is required',
            'buy_price.numeric' => 'Buy price must be a number',
            'buy_price.min' => 'Buy price cannot be negative',
            'sell_price.required' => 'Sell price is required',
            'sell_price.numeric' => 'Sell price must be a number',
            'sell_price.gt' => 'Sell price must be greater than buy price',
            'stock.required' => 'Stock quantity is required',
            'stock.integer' => 'Stock must be a whole number',
            'stock.min' => 'Stock cannot be negative',
            'min_stock.required' => 'Minimum stock is required',
            'min_stock.integer' => 'Minimum stock must be a whole number',
            'min_stock.min' => 'Minimum stock cannot be negative',
            'sku.unique' => 'SKU already exists',
            'barcode.unique' => 'Barcode already exists',
            'image.image' => 'File must be an image',
            'image.max' => 'Image size cannot exceed 2MB',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422)
        );
    }
}
