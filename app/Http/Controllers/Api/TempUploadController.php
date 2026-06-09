<?php

namespace App\Http\Controllers\Api;

use App\Actions\TempUpload as TempUploadActions;
use App\Http\Controllers\Controller;
use App\Models\File;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TempUploadController extends Controller
{
    /**
     * Upload temp files (public, max 100MB per file, auto-delete after 24h)
     */
    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['file', 'max:102400'], // Max 100MB per file (102400 KB)
        ]);

        try {
            $result = (new TempUploadActions\UploadFile)->execute($request);

            // Add presigned URLs to files
            $files = File::where('related_type', 'metadata')
                ->where('related_id', $result->id)
                ->get();

            TempUploadActions\FileHelper::attachPresignedUrls($files);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $result->id,
                    'name' => $result->name,
                    'data' => $result->data,
                    'files' => $files->toArray(),
                ],
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_INPUT',
                    'message' => $e->getMessage(),
                ],
            ], 400);
        } catch (\Exception $e) {
            \Log::error('Temp upload failed', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'UPLOAD_FAILED',
                    'message' => 'Failed to upload files: '.$e->getMessage(),
                ],
            ], 500);
        }
    }

    /**
     * Create shortlink for sharing files (public)
     */
    public function createShortlink(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file_ids' => ['required', 'array', 'min:1', 'max:50'],
            'file_ids.*' => ['string'], // UUID validation
        ]);

        try {
            $result = (new TempUploadActions\CreateShortlink)->execute($validated['file_ids']);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $result->id,
                    'shortlink_code' => $result->data['shortlink_code'],
                    'shortlink_url' => url('/files/'.$result->data['shortlink_code']),
                    'file_ids' => $result->data['file_ids'],
                    'expires_at' => $result->data['expires_at'],
                ],
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_INPUT',
                    'message' => $e->getMessage(),
                ],
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'CREATE_FAILED',
                    'message' => 'Failed to create shortlink',
                ],
            ], 500);
        }
    }

    /**
     * Get files by shortlink code (public)
     */
    public function getShortlink(string $code): JsonResponse
    {
        try {
            $result = (new TempUploadActions\GetShortlink)->execute($code);

            return response()->json([
                'success' => true,
                'data' => array_merge($result, [
                    'expires_at' => $result['expires_at'] ?? null,
                ]),
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Shortlink not found or expired',
                ],
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'FETCH_FAILED',
                    'message' => 'Failed to fetch files',
                ],
            ], 500);
        }
    }
}
