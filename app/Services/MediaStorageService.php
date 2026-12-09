<?php

namespace App\Services;

use App\Models\MediaFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaStorageService
{
    /**
     * Store an uploaded file safely on Laravel Storage and persist file metadata.
     */
    public function storePublicFile(
        UploadedFile $file,
        string $collection,
        ?User $owner = null,
        ?Model $mediable = null
    ): MediaFile {
        $disk = 'public';
        $extension = $this->resolveSafeExtension($file);
        $safeFilename = Str::uuid()->toString() . '.' . $extension;
        $relativePath = trim($collection, '/') . '/' . $safeFilename;

        Storage::disk($disk)->putFileAs(trim($collection, '/'), $file, $safeFilename);

        return MediaFile::create([
            'owner_id' => $owner?->id,
            'disk' => $disk,
            'path' => $relativePath,
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 250, ''),
            'mime_type' => (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream'),
            'size' => (int) ($file->getSize() ?? 0),
            'collection' => $collection,
            'mediable_type' => $mediable ? $mediable::class : null,
            'mediable_id' => $mediable?->getKey(),
        ]);
    }

    /**
     * Attach an existing MediaFile record to a newly created model.
     */
    public function attachToModel(MediaFile $mediaFile, Model $mediable): void
    {
        $mediaFile->mediable_type = $mediable::class;
        $mediaFile->mediable_id = $mediable->getKey();
        $mediaFile->save();
    }

    /**
     * Convert a stored relative path to its public URL path.
     */
    public function toPublicUrl(MediaFile $mediaFile): string
    {
        return '/storage/' . ltrim($mediaFile->path, '/');
    }

    /**
     * Delete a stored file from disk if no other active MediaFile record references it.
     */
    public function deleteStoredPublicUrlIfUnused(?string $publicUrl, string $expectedCollectionPrefix): void
    {
        if (!$publicUrl || !str_starts_with($publicUrl, '/storage/' . trim($expectedCollectionPrefix, '/') . '/')) {
            return;
        }

        $relativePath = substr($publicUrl, strlen('/storage/'));
        $mediaRecords = MediaFile::where('disk', 'public')
            ->where('path', $relativePath)
            ->get();

        if ($mediaRecords->count() > 1) {
            return;
        }

        if (Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }

        foreach ($mediaRecords as $record) {
            $record->delete();
        }
    }

    private function resolveSafeExtension(UploadedFile $file): string
    {
        $mime = strtolower((string) ($file->getMimeType() ?: ''));
        $mapped = match ($mime) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'video/quicktime' => 'mov',
            default => null,
        };

        if ($mapped !== null) {
            return $mapped;
        }

        $guessed = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin'));

        return preg_replace('/[^a-z0-9]/', '', $guessed) ?: 'bin';
    }
}
