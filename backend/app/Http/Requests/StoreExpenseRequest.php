<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'trip_id' => 'nullable|exists:trips,id',
            'category' => 'required|in:fuel,maintenance,insurance,toll,parking,fine,other',
            'expense_date' => 'required|date|before_or_equal:today',
            'amount' => 'required|numeric|min:0|max:999999.99',
            'vendor' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'payment_method' => 'required|in:cash,card,bank_transfer,other',
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => 'Expense category is required.',
            'category.in' => 'Invalid expense category.',
            'expense_date.required' => 'Expense date is required.',
            'amount.required' => 'Amount is required.',
            'amount.numeric' => 'Amount must be a number.',
            'amount.min' => 'Amount must be at least 0.',
            'receipt.file' => 'Receipt must be a file.',
            'receipt.mimes' => 'Receipt must be a jpg, jpeg, png, or pdf file.',
            'receipt.max' => 'Receipt must not exceed 5MB.',
            'payment_method.required' => 'Payment method is required.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}

