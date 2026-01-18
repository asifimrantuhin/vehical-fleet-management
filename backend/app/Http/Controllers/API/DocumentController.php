<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Document::with(['vehicle', 'user', 'uploadedBy']);

            if ($request->has('vehicle_id')) {
                $query->where('vehicle_id', $request->vehicle_id);
            }

            if ($request->has('user_id')) {
                $query->where('user_id', $request->user_id);
            }

            if ($request->has('category')) {
                $query->where('category', $request->category);
            }

            if ($request->has('expiring_soon')) {
                $days = $request->get('expiring_soon', 30);
                $query->where('expiry_date', '<=', now()->addDays($days))
                      ->where('expiry_date', '>=', now())
                      ->where('is_expired', false);
            }

            if ($request->has('expired')) {
                $query->where('is_expired', true);
            }

            $perPage = min($request->get('per_page', 15), 100);
            $documents = $query->orderBy('created_at', 'desc')
                ->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => DocumentResource::collection($documents),
                'meta' => [
                    'current_page' => $documents->currentPage(),
                    'last_page' => $documents->lastPage(),
                    'per_page' => $documents->perPage(),
                    'total' => $documents->total(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching documents', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch documents',
            ], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'vehicle_id' => 'nullable|exists:vehicles,id',
                'user_id' => 'nullable|exists:users,id',
                'category' => 'required|in:insurance,registration,inspection,license,permit,tax,other',
                'document_number' => 'nullable|string|max:255',
                'title' => 'required|string|max:255',
                'description' => 'nullable|string|max:1000',
                'file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240', // 10MB max
                'issue_date' => 'nullable|date',
                'expiry_date' => 'nullable|date|after:issue_date',
            ]);

            if (!$request->has('vehicle_id') && !$request->has('user_id')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Either vehicle_id or user_id is required',
                ], 422);
            }

            $file = $request->file('file');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('documents', $filename, 'public');

            $validated['file_path'] = $path;
            $validated['file_name'] = $file->getClientOriginalName();
            $validated['file_type'] = $file->getClientOriginalExtension();
            $validated['file_size'] = $file->getSize();
            $validated['uploaded_by'] = $request->user()->id;

            $document = Document::create($validated);

            // Log activity
            \App\Services\ActivityLogService::logCreate($document, $request->user());

            // Clear cache
            Cache::forget('documents.expiring');
            Cache::forget('documents.expired');

            return response()->json([
                'success' => true,
                'message' => 'Document uploaded successfully',
                'data' => new DocumentResource($document->load(['vehicle', 'user', 'uploadedBy'])),
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error uploading document', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload document',
            ], 500);
        }
    }

    public function show(Document $document): JsonResponse
    {
        try {
            $document->load(['vehicle', 'user', 'uploadedBy']);
            
            // Log activity
            \App\Services\ActivityLogService::logView($document, request()->user());

            return response()->json([
                'success' => true,
                'data' => new DocumentResource($document),
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching document', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch document',
            ], 500);
        }
    }

    public function update(Request $request, Document $document): JsonResponse
    {
        try {
            $oldValues = $document->toArray();

            $validated = $request->validate([
                'vehicle_id' => 'nullable|exists:vehicles,id',
                'user_id' => 'nullable|exists:users,id',
                'category' => 'sometimes|in:insurance,registration,inspection,license,permit,tax,other',
                'document_number' => 'nullable|string|max:255',
                'title' => 'sometimes|string|max:255',
                'description' => 'nullable|string|max:1000',
                'file' => 'sometimes|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
                'issue_date' => 'nullable|date',
                'expiry_date' => 'nullable|date|after:issue_date',
            ]);

            // Handle file update
            if ($request->hasFile('file')) {
                // Delete old file
                if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                    Storage::disk('public')->delete($document->file_path);
                }

                $file = $request->file('file');
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('documents', $filename, 'public');

                $validated['file_path'] = $path;
                $validated['file_name'] = $file->getClientOriginalName();
                $validated['file_type'] = $file->getClientOriginalExtension();
                $validated['file_size'] = $file->getSize();
            }

            $document->update($validated);

            // Log activity
            \App\Services\ActivityLogService::logUpdate($document, $oldValues, $document->toArray(), $request->user());

            // Clear cache
            Cache::forget('documents.expiring');
            Cache::forget('documents.expired');

            return response()->json([
                'success' => true,
                'message' => 'Document updated successfully',
                'data' => new DocumentResource($document->load(['vehicle', 'user', 'uploadedBy'])),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error updating document', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update document',
            ], 500);
        }
    }

    public function destroy(Document $document): JsonResponse
    {
        try {
            // Delete file
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }

            // Log activity
            \App\Services\ActivityLogService::logDelete($document, request()->user());

            $document->delete();

            // Clear cache
            Cache::forget('documents.expiring');
            Cache::forget('documents.expired');

            return response()->json([
                'success' => true,
                'message' => 'Document deleted successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting document', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete document',
            ], 500);
        }
    }

    public function download(Document $document)
    {
        try {
            if (!Storage::disk('public')->exists($document->file_path)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File not found',
                ], 404);
            }

            // Log activity
            \App\Services\ActivityLogService::logView($document, request()->user(), 'Document downloaded');

            return Storage::disk('public')->download($document->file_path, $document->file_name);
        } catch (\Exception $e) {
            Log::error('Error downloading document', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to download document',
            ], 500);
        }
    }
}

