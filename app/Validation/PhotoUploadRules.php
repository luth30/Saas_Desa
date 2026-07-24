<?php

namespace App\Validation;

/**
 * Centralised validation rule set for photo uploads.
 *
 * Implements the constraints defined in Requirement 25.4:
 *   - file types restricted to jpg, jpeg, png, webp
 *   - maximum 5 MB per file (5120 KB)
 *   - maximum 5 photos per submission
 *
 * The MIME type checks rely on Laravel's `mimes` rule which validates the
 * actual file contents (the binary signature reported by the underlying
 * MimeTypes guesser), not just the client-supplied extension. This
 * satisfies the server-side MIME validation requirement (27.5).
 */
class PhotoUploadRules
{
    /**
     * Maximum number of photos accepted per submission (Requirement 25.4).
     */
    public const MAX_PHOTOS = 5;

    /**
     * Maximum size of a single photo expressed in kilobytes
     * (5 MB == 5120 KB) per Requirement 25.4.
     */
    public const MAX_SIZE_KB = 5120;

    /**
     * Allowed image extensions/MIME aliases (Requirement 25.4 + 27.5).
     *
     * @var list<string>
     */
    public const ALLOWED_MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * Build the validation rule array for a `photos` field.
     *
     * @param  string  $field  The form field name holding the array of files
     *                         (defaults to `photos`).
     * @param  int|null  $max   Optional override for the maximum number of
     *                          photos per submission. Defaults to `MAX_PHOTOS`.
     * @return array<string, array<int, string>>
     */
    public static function rules(string $field = 'photos', ?int $max = null): array
    {
        $maxPhotos = $max ?? self::MAX_PHOTOS;
        $allowed = implode(',', self::ALLOWED_MIMES);

        return [
            $field => ['sometimes', 'array', 'max:'.$maxPhotos],
            $field.'.*' => [
                'file',
                'image',
                'mimes:'.$allowed,
                'max:'.self::MAX_SIZE_KB,
            ],
        ];
    }
}
