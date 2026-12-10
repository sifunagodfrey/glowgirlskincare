<?php

declare(strict_types=1);

namespace Isokoni\Api\Core\Services;

/**
 * --------------------------------------------------------------------------
 * UploadService
 * --------------------------------------------------------------------------
 *
 * Purpose:
 * Handles secure file uploads for Isokoni platform.
 *
 * Storage Location:
 * Files are stored in Laravel's public/uploads/ directory.
 * Set the absolute path via UPLOAD_DISK_PATH in your .env file.
 *
 * Example .env:
 *     UPLOAD_DISK_PATH=/var/www/isokoni/public/uploads
 *
 * The URL path (/uploads/...) stays the same because Laravel's
 * public/ directory is served as the web root.
 *
 * Responsibilities:
 * - Validate uploaded file
 * - Enforce allowed extensions
 * - Enforce file size limits
 * - Generate safe unique file names
 * - Create organized folder structure (year/month)
 * - Return relative file path for DB storage
 *
 * Related Controllers:
 * - TicketController (ticket attachments)
 * - ReviewController (review images)
 * - ProductController (product images)
 * - AccountController (profile avatar)
 * - VendorProductController (gallery images)
 * - VendorStoreController (logo, banner)
 *
 * Related Models:
 * - TicketMessage
 * - Review
 * - ProductImage
 *
 * Security:
 * - Prevents PHP execution
 * - Validates extension
 * - Limits file size
 * - Never trusts original filename
 *
 * Return Format (upload/store):
 * On success:
 *     "/uploads/{folder}/{year}/{month}/{filename.ext}"
 *
 * On failure:
 *     null
 *
 */

class UploadService
{
    /**
     * Absolute base path to uploads directory.
     *
     * Resolved from UPLOAD_DISK_PATH env variable.
     * Example: /var/www/isokoni/public/uploads
     */
    private string $basePath;

    /**
     * Maximum file size (5MB by default).
     */
    private int $maxSize = 5 * 1024 * 1024;

    /**
     * Allowed file extensions.
     */
    private array $allowedExtensions = [
        'jpg',
        'jpeg',
        'png',
        'pdf',
        'doc',
        'docx'
    ];

    // ---------------------------------------------------------------------
    // Constructor
    // ---------------------------------------------------------------------

    public function __construct(?string $uploadsRoot = null)
    {
        /**
         * Use the caller's upload root when supplied, otherwise use UPLOAD_DISK_PATH from .env.
         *
         * Previously this used dirname(__DIR__, 3) . '/uploads' which
         * navigated relative to the API directory — correct for the old
         * plain PHP setup but wrong after migrating the site to Laravel,
         * where uploads now live inside public/uploads/ (Laravel's web root).
         *
         * Set UPLOAD_DISK_PATH in your .env to the absolute path of
         * Laravel's public/uploads/ directory on the server.
         */
        $diskPath = $uploadsRoot ?? ($_ENV['UPLOAD_DISK_PATH'] ?? null);

        if ($diskPath) {
            $this->basePath = rtrim($diskPath, '/');

            // A wrong UPLOAD_DISK_PATH (e.g. a copy-pasted example value
            // that was never adjusted to the real server) makes every
            // single upload fail at move_uploaded_file() with no
            // indication why unless someone happens to check dir_exists
            // in that later log line. Check it once, up front, so a
            // misconfiguration shows up the instant the very first
            // request touches this service instead of only being
            // inferable after the fact from a failed upload.
            if (! is_dir($this->basePath)) {
                error_log(sprintf(
                    'UploadService: UPLOAD_DISK_PATH "%s" does not exist on this ' .
                    'server — every upload will fail until this is corrected to ' .
                    'the real absolute path of the website\'s public/uploads ' .
                    'directory (check via the hosting file manager or SSH, not ' .
                    'guessed/copied from an example).',
                    $this->basePath
                ));
            }
        } else {
            // Fallback: 3 levels up from Core/Services/ then /uploads
            // Only correct if API sits directly inside the web root.
            $this->basePath = dirname(__DIR__, 3) . '/uploads';
        }
    }

    // ---------------------------------------------------------------------
    // Public Upload Method (array response — used by controllers)
    // ---------------------------------------------------------------------

    /**
     * Upload a file and return a structured result array.
     *
     * This is the method called by controllers. It wraps store() and
     * returns a consistent array so controllers can check success/failure
     * without handling nulls directly.
     *
     * @param array    $file        $_FILES['field']
     * @param string   $folder      logical folder name (e.g. 'products', 'tickets')
     * @param int|null $maxSizeBytes overrides the default 5MB limit for this call only
     *
     * @return array{success: bool, path: string|null, error: string|null}
     */
    public function upload(array $file, string $folder, ?int $maxSizeBytes = null, bool $flat = false): array
    {
        $maxSize = $maxSizeBytes ?? $this->maxSize;

        // Basic existence check before passing to store()
        if (empty($file['tmp_name']) || ! is_uploaded_file($file['tmp_name'])) {
            return [
                'success' => false,
                'path'    => null,
                'error'   => 'No valid file received.',
            ];
        }

        if ($file['size'] > $maxSize) {
            $maxMb = (int) round($maxSize / (1024 * 1024));
            return [
                'success' => false,
                'path'    => null,
                'error'   => "File exceeds the maximum allowed size of {$maxMb}MB.",
            ];
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (! in_array($extension, $this->allowedExtensions, true)) {
            return [
                'success' => false,
                'path'    => null,
                'error'   => "File type '.{$extension}' is not allowed.",
            ];
        }

        // -------------------
        // Determine the directory this attempt targeted (mirrors store()'s
        // own directory-building logic) so a failure surfaces exactly where
        // it tried to write — no more digging through server logs to find
        // the resolved path.
        // -------------------
        if ($flat) {
            $attemptedDir = "{$this->basePath}/{$folder}";
        } else {
            $attemptedDir = "{$this->basePath}/{$folder}/" . date('Y') . '/' . date('m');
        }

        $path = $this->store($file, $folder, $maxSizeBytes, $flat);

        if ($path === null) {
            return [
                'success' => false,
                'path'    => null,
                'error'   => "Upload failed. Could not move file to destination: {$attemptedDir}",
            ];
        }

        return [
            'success' => true,
            'path'    => $path,
            'error'   => null,
        ];
    }

    // ---------------------------------------------------------------------
    // Store Method (returns path string or null)
    // ---------------------------------------------------------------------

    /**
     * Store uploaded file securely.
     *
     * @param array    $file        $_FILES['file']
     * @param string   $folder      logical folder name (e.g. tickets, products)
     * @param int|null $maxSizeBytes overrides the default 5MB limit for this call only
     *
     * @return string|null relative path or null if failed
     */
    public function store(array $file, string $folder, ?int $maxSizeBytes = null, bool $flat = false): ?string
    {
        // -------------------------------------------------------------
        // Validate upload existence
        // -------------------------------------------------------------
        if (
            ! isset($file['tmp_name']) ||
            ! is_uploaded_file($file['tmp_name'])
        ) {
            return null;
        }

        // -------------------------------------------------------------
        // Validate file size
        // -------------------------------------------------------------
        if ($file['size'] > ($maxSizeBytes ?? $this->maxSize)) {
            return null;
        }

        // -------------------------------------------------------------
        // Validate extension
        // -------------------------------------------------------------
        $extension = strtolower(
            pathinfo($file['name'], PATHINFO_EXTENSION)
        );

        if (! in_array($extension, $this->allowedExtensions, true)) {
            return null;
        }

        // -------------------------------------------------------------
        // Build directory structure — year/month by default, or flat
        // (no subfolders) when $flat is true. Product images use flat
        // storage so app uploads land in the exact same directory as
        // website uploads (uploads/products/images/{filename}), instead
        // of a separate uploads/{folder}/{year}/{month}/ tree the
        // website has never used and never looks in.
        // -------------------------------------------------------------
        if ($flat) {
            $directory = "{$this->basePath}/{$folder}";
        } else {
            $year  = date('Y');
            $month = date('m');
            $directory = "{$this->basePath}/{$folder}/{$year}/{$month}";
        }

        // Create directory if not exists. mkdir()'s return value was
        // previously ignored — if directory creation silently failed
        // (e.g. the web server user can write into existing upload
        // folders but can't create new ones directly under uploads/),
        // move_uploaded_file() below would then fail too with no way to
        // tell the two failure modes apart from the logs.
        if (! is_dir($directory)) {
            if (! mkdir($directory, 0755, true) && ! is_dir($directory)) {
                error_log(sprintf(
                    'UploadService: failed to create directory "%s" (folder=%s). ' .
                    'Check that the web server user can create new directories ' .
                    'under "%s".',
                    $directory,
                    $folder,
                    $this->basePath
                ));
                return null;
            }
        }

        // -------------------------------------------------------------
        // Generate secure unique filename
        // -------------------------------------------------------------
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;

        $fullPath = "{$directory}/{$filename}";

        // -------------------------------------------------------------
        // Move uploaded file
        // -------------------------------------------------------------
        if (! move_uploaded_file($file['tmp_name'], $fullPath)) {
            error_log(sprintf(
                'UploadService: move_uploaded_file failed. tmp_name=%s exists=%s ' .
                'destination=%s dir_writable=%s dir_exists=%s',
                $file['tmp_name'],
                is_uploaded_file($file['tmp_name']) ? 'yes' : 'no',
                $fullPath,
                is_writable($directory) ? 'yes' : 'no',
                is_dir($directory) ? 'yes' : 'no'
            ));
            return null;
        }

        // -------------------------------------------------------------
        // Return relative path for DB storage
        // Example (year/month):  /uploads/tickets/2026/02/filename.pdf
        // Example (flat):        /uploads/products/images/filename.jpg
        // -------------------------------------------------------------
        return $flat
            ? "/uploads/{$folder}/{$filename}"
            : "/uploads/{$folder}/{$year}/{$month}/{$filename}";
    }

    // ---------------------------------------------------------------------
    // Delete File
    // ---------------------------------------------------------------------

    /**
     * Delete uploaded file safely.
     *
     * @param string $relativePath  e.g. /uploads/products/2026/05/file.jpg
     *
     * @return bool
     */
    public function delete(string $relativePath): bool
    {
        // Strip leading /uploads/ prefix since basePath already ends at uploads/
        $stripped     = preg_replace('#^/?uploads/#', '', $relativePath);
        $absolutePath = $this->basePath . '/' . ltrim($stripped, '/');

        if (file_exists($absolutePath)) {
            return unlink($absolutePath);
        }

        return false;
    }
}