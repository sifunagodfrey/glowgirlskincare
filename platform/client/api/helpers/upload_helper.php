<?php
declare(strict_types=1);

/**
 * Safe file upload handler.
 *
 * Example usage:
 * $path = upload_file($_FILES['image'], 'uploads/products/');
 */

function upload_file(array $file, string $destPath, array $allowedTypes = [], int $maxSize = 5242880): array
{
    // Prepare response
    $response = [
        'success' => false,
        'filename' => null,
        'error' => null
    ];

    // Ensure upload exists
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        $response['error'] = 'Invalid upload or no file received.';
        return $response;
    }

    // Validate max size
    if ($file['size'] > $maxSize) {
        $response['error'] = 'File is too large.';
        return $response;
    }

    $mime = mime_content_type($file['tmp_name']);

    // Validate file types if required
    if (!empty($allowedTypes) && !in_array($mime, $allowedTypes, true)) {
        $response['error'] = 'Unsupported file type.';
        return $response;
    }

    // Ensure path exists
    if (!is_dir($destPath)) {
        mkdir($destPath, 0777, true);
    }

    // Generate a unique filename
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newName = uniqid('file_', true) . '.' . strtolower($ext);

    $fullPath = rtrim($destPath, '/') . '/' . $newName;

    // Move file
    if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
        $response['error'] = 'Upload failed while moving file.';
        return $response;
    }

    return [
        'success'  => true,
        'filename' => $newName,
        'path'     => $fullPath
    ];
}
