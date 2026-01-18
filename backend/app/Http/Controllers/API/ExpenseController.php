<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Expense::with(['vehicle', 'trip', 'createdBy']);

            if ($request->has('category')) {
                $query->where('category', $request->category);
            }

            if ($request->has('vehicle_id')) {
                $query->where('vehicle_id', $request->vehicle_id);
            }

            if ($request->has('date_from')) {
                $query->where('expense_date', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->where('expense_date', '<=', $request->date_to);
            }

            $perPage = min($request->get('per_page', 15), 100);
            $expenses = $query->orderBy('expense_date', 'desc')
                ->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => ExpenseResource::collection($expenses),
                'meta' => [
                    'current_page' => $expenses->currentPage(),
                    'last_page' => $expenses->lastPage(),
                    'per_page' => $expenses->perPage(),
                    'total' => $expenses->total(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching expenses', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch expenses',
            ], 500);
        }
    }

    public function store(StoreExpenseRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $validated['expense_number'] = 'EXP-' . strtoupper(uniqid());
            $validated['created_by'] = $request->user()->id;

            // Handle file upload
            if ($request->hasFile('receipt')) {
                $file = $request->file('receipt');
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('receipts', $filename, 'public');
                $validated['receipt_path'] = $path;
            }

            $expense = Expense::create($validated);

            // Log activity
            \App\Services\ActivityLogService::logCreate($expense, $request->user());

            // Clear cache
            Cache::forget('expenses.total');
            Cache::forget('expenses.by_category');

            return response()->json([
                'success' => true,
                'message' => 'Expense created successfully',
                'data' => new ExpenseResource($expense->load(['vehicle', 'trip', 'createdBy'])),
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error creating expense', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create expense',
            ], 500);
        }
    }

    public function show(Expense $expense): JsonResponse
    {
        try {
            $expense->load(['vehicle', 'trip', 'createdBy']);
            
            // Log activity
            \App\Services\ActivityLogService::logView($expense, request()->user());
            
            return response()->json([
                'success' => true,
                'data' => new ExpenseResource($expense),
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching expense', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch expense',
            ], 500);
        }
    }

    public function update(Request $request, Expense $expense): JsonResponse
    {
        try {
            $oldValues = $expense->toArray();
            
            $validated = $request->validate([
                'vehicle_id' => 'nullable|exists:vehicles,id',
                'trip_id' => 'nullable|exists:trips,id',
                'category' => 'sometimes|in:fuel,maintenance,insurance,toll,parking,fine,other',
                'expense_date' => 'sometimes|date|before_or_equal:today',
                'amount' => 'sometimes|numeric|min:0|max:999999.99',
                'vendor' => 'nullable|string|max:255',
                'description' => 'nullable|string|max:1000',
                'receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
                'payment_method' => 'sometimes|in:cash,card,bank_transfer,other',
            ]);

            // Handle file upload
            if ($request->hasFile('receipt')) {
                // Delete old receipt if exists
                if ($expense->receipt_path && Storage::disk('public')->exists($expense->receipt_path)) {
                    Storage::disk('public')->delete($expense->receipt_path);
                }

                $file = $request->file('receipt');
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('receipts', $filename, 'public');
                $validated['receipt_path'] = $path;
            }

            $expense->update($validated);

            // Log activity
            \App\Services\ActivityLogService::logUpdate($expense, $oldValues, $expense->toArray(), $request->user());

            // Clear cache
            Cache::forget('expenses.total');
            Cache::forget('expenses.by_category');

            return response()->json([
                'success' => true,
                'message' => 'Expense updated successfully',
                'data' => new ExpenseResource($expense->load(['vehicle', 'trip', 'createdBy'])),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error updating expense', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update expense',
            ], 500);
        }
    }

    public function destroy(Expense $expense): JsonResponse
    {
        try {
            // Log activity
            \App\Services\ActivityLogService::logDelete($expense, request()->user());
            
            // Delete receipt file if exists
            if ($expense->receipt_path && Storage::disk('public')->exists($expense->receipt_path)) {
                Storage::disk('public')->delete($expense->receipt_path);
            }

            $expense->delete();

            // Clear cache
            Cache::forget('expenses.total');
            Cache::forget('expenses.by_category');

            return response()->json([
                'success' => true,
                'message' => 'Expense deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting expense', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete expense',
            ], 500);
        }
    }
}
