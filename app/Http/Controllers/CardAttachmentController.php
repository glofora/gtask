<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\CardAttachment;
use App\Services\BoardStateService;
use App\Services\RbacService;
use App\Services\UploadQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CardAttachmentController extends Controller
{
    public const MAX_FILE_SIZE_KB = 25600; // 25 MB

    public function __construct(
        private readonly BoardStateService $state,
        private readonly RbacService $rbac,
        private readonly UploadQuotaService $quota,
    ) {}

    public function store(Request $request, Card $card): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        if (! $this->rbac->canAccessWorkspace($actor, $card->workspace) || ! $this->rbac->canManageAttachments($actor)) {
            return response()->json(['message' => 'Your role cannot upload attachments.'], 403);
        }

        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'max:'.self::MAX_FILE_SIZE_KB,
                'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip',
            ],
            'original_size_bytes' => ['nullable', 'integer', 'min:0'],
        ], [
            'file.max' => 'Attachment exceeds the 25 MB maximum file size limit.',
        ]);

        /** @var UploadedFile $file */
        $file = $validated['file'];
        $quotaCheck = $this->quota->checkCanUpload($actor, (int) $file->getSize());

        if (! $quotaCheck['allowed']) {
            return response()->json([
                'message' => "Daily upload limit reached ({$quotaCheck['limit_mb']} MB/day). Send a request to extend your upload limit.",
                'limit_reached' => true,
                'can_request_extension' => filled(config('gtask.request_email') ?: config('gtask.approval_email')),
                'quota' => [
                    'used_bytes' => $quotaCheck['used_bytes'],
                    'limit_bytes' => $quotaCheck['limit_bytes'],
                    'limit_mb' => $quotaCheck['limit_mb'],
                    'remaining_bytes' => $quotaCheck['remaining_bytes'],
                ],
            ], 429);
        }

        $mime = (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream');
        $isImage = str_starts_with($mime, 'image/');
        $rawOriginalSize = $validated['original_size_bytes'] ?? $file->getSize();

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $filename = Str::uuid().'.'.$extension;
        $directory = 'attachments/card_'.$card->id;
        $storagePath = $directory.'/'.$filename;

        $storedSize = $this->storeOptimized($file, $storagePath, $mime);

        $card->attachments()->create([
            'user_id' => $actor->id,
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 240, ''),
            'storage_path' => $storagePath,
            'mime_type' => $mime,
            'size_bytes' => $storedSize,
            'original_size_bytes' => (int) $rawOriginalSize,
            'is_image' => $isImage,
        ]);

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ], 201);
    }

    public function show(Request $request, CardAttachment $attachment): StreamedResponse
    {
        $actor = $this->state->resolveActor($request);
        if (! $this->rbac->canAccessWorkspace($actor, $attachment->card->workspace)) {
            abort(403, 'You do not have access to this workspace attachment.');
        }

        if (! Storage::disk('local')->exists($attachment->storage_path)) {
            abort(404, 'Attachment file not found.');
        }

        $inlineRequested = $request->boolean('inline');
        $canInline = $attachment->is_image || $attachment->mime_type === 'application/pdf';
        $disposition = ($inlineRequested && $canInline) ? 'inline' : 'attachment';

        return Storage::disk('local')->response(
            $attachment->storage_path,
            $attachment->original_name,
            [
                'Content-Type' => $attachment->mime_type,
                'Content-Disposition' => $disposition.'; filename="'.addcslashes($attachment->original_name, '"\\').'"',
            ]
        );
    }

    public function destroy(Request $request, CardAttachment $attachment): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        $workspace = $attachment->card->workspace;

        if (! $this->rbac->canAccessWorkspace($actor, $workspace) || ! $this->rbac->canDeleteAttachment($actor, $attachment)) {
            return response()->json(['message' => 'Your role cannot delete this attachment.'], 403);
        }

        if ($attachment->storage_path && Storage::disk('local')->exists($attachment->storage_path)) {
            Storage::disk('local')->delete($attachment->storage_path);
        }

        $attachment->delete();

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }

    private function storeOptimized(UploadedFile $file, string $storagePath, string $mime): int
    {
        $realPath = $file->getRealPath();
        $originalSize = (int) $file->getSize();

        if (
            $realPath
            && extension_loaded('gd')
            && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
        ) {
            $compressed = $this->compressWithGd($realPath, $mime);
            if ($compressed !== null && strlen($compressed) < $originalSize) {
                Storage::disk('local')->put($storagePath, $compressed);

                return strlen($compressed);
            }
        }

        $stream = fopen($realPath, 'rb');
        Storage::disk('local')->put($storagePath, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        return $originalSize;
    }

    private function compressWithGd(string $path, string $mime): ?string
    {
        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };

        if (! $source) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $maxDim = 1920;

        $target = $source;
        if ($width > $maxDim || $height > $maxDim) {
            $ratio = min($maxDim / $width, $maxDim / $height);
            $newW = max(1, (int) round($width * $ratio));
            $newH = max(1, (int) round($height * $ratio));

            $resized = imagecreatetruecolor($newW, $newH);
            if ($mime === 'image/png' || $mime === 'image/webp') {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
            }
            imagecopyresampled($resized, $source, 0, 0, 0, 0, $newW, $newH, $width, $height);
            imagedestroy($source);
            $target = $resized;
        }

        ob_start();
        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($target, null, 82),
            'image/png' => imagepng($target, null, 7),
            'image/webp' => function_exists('imagewebp') ? imagewebp($target, null, 82) : false,
            default => false,
        };
        $buffer = ob_get_clean();
        imagedestroy($target);

        return ($ok && is_string($buffer) && $buffer !== '') ? $buffer : null;
    }
}
