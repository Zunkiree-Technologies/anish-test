<?php
/**
 * Prime Tiles - Upload Controller
 * Handles file uploads for images and documents
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/FileUpload.php';

class UploadController {

    /**
     * Upload an image
     */
    public function uploadImage() {
        try {
            if (!isset($_FILES['file'])) {
                Response::error('No file uploaded', 400);
                return;
            }

            $file = $_FILES['file'];
            $type = $_POST['type'] ?? 'general';

            // Validate file type
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
            if (!in_array($file['type'], $allowedTypes)) {
                Response::error('Invalid file type. Allowed: JPG, PNG, WebP, GIF', 400);
                return;
            }

            // Validate file size (max 5MB)
            $maxSize = UPLOAD_MAX_SIZE;
            if ($file['size'] > $maxSize) {
                Response::error('File too large. Maximum size: ' . ($maxSize / 1024 / 1024) . 'MB', 400);
                return;
            }

            // Determine upload directory based on type
            $uploadDirs = [
                'banner' => 'banners',
                'product' => 'products',
                'category' => 'categories',
                'collection' => 'collections',
                'general' => 'general'
            ];

            $subDir = $uploadDirs[$type] ?? 'general';
            $uploadDir = UPLOAD_PATH . $subDir . '/';

            // Create directory if it doesn't exist
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;

            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Generate thumbnail for products
                $thumbnailUrl = null;
                if ($type === 'product') {
                    $thumbnailUrl = $this->createThumbnail($filepath, $uploadDir, $filename);
                }

                $publicUrl = 'uploads/' . $subDir . '/' . $filename;
                $thumbnailPublicUrl = $thumbnailUrl ? 'uploads/' . $subDir . '/thumb_' . $filename : null;

                Response::success([
                    'url' => $publicUrl,
                    'thumbnail_url' => $thumbnailPublicUrl,
                    'filename' => $filename,
                    'size' => $file['size'],
                    'type' => $file['type']
                ], 'Image uploaded successfully');
            } else {
                Response::error('Failed to upload file', 500);
            }
        } catch (Exception $e) {
            Response::error('Upload failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Upload a document (PDF, etc.)
     */
    public function uploadDocument() {
        try {
            if (!isset($_FILES['file'])) {
                Response::error('No file uploaded', 400);
                return;
            }

            $file = $_FILES['file'];

            // Validate file type
            $allowedTypes = ['application/pdf', 'application/zip', 'application/x-zip-compressed'];
            if (!in_array($file['type'], $allowedTypes)) {
                Response::error('Invalid file type. Allowed: PDF, ZIP', 400);
                return;
            }

            // Validate file size (max 50MB for documents)
            $maxSize = 50 * 1024 * 1024;
            if ($file['size'] > $maxSize) {
                Response::error('File too large. Maximum size: 50MB', 400);
                return;
            }

            $uploadDir = UPLOAD_PATH . 'downloads/';

            // Create directory if it doesn't exist
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $originalName = pathinfo($file['name'], PATHINFO_FILENAME);
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalName);
            $filename = $safeName . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;

            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $publicUrl = 'uploads/downloads/' . $filename;

                // Calculate human-readable file size
                $fileSize = $this->formatFileSize($file['size']);

                Response::success([
                    'url' => $publicUrl,
                    'filename' => $filename,
                    'original_name' => $file['name'],
                    'size' => $fileSize,
                    'size_bytes' => $file['size'],
                    'type' => $extension
                ], 'Document uploaded successfully');
            } else {
                Response::error('Failed to upload file', 500);
            }
        } catch (Exception $e) {
            Response::error('Upload failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete an uploaded file
     */
    public function delete($data) {
        try {
            if (!isset($data['url'])) {
                Response::error('File URL is required', 400);
                return;
            }

            $url = $data['url'];

            // Security: Ensure the path is within uploads directory
            if (strpos($url, '..') !== false || strpos($url, 'uploads/') !== 0) {
                Response::error('Invalid file path', 400);
                return;
            }

            $filepath = __DIR__ . '/../../' . $url;

            if (file_exists($filepath)) {
                unlink($filepath);

                // Also delete thumbnail if exists
                $pathInfo = pathinfo($filepath);
                $thumbnailPath = $pathInfo['dirname'] . '/thumb_' . $pathInfo['basename'];
                if (file_exists($thumbnailPath)) {
                    unlink($thumbnailPath);
                }

                Response::success(null, 'File deleted successfully');
            } else {
                Response::notFound('File not found');
            }
        } catch (Exception $e) {
            Response::error('Failed to delete file: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Create thumbnail from image
     */
    private function createThumbnail($sourcePath, $uploadDir, $filename, $maxWidth = 400, $maxHeight = 400) {
        $imageInfo = getimagesize($sourcePath);
        if (!$imageInfo) return null;

        $mimeType = $imageInfo['mime'];
        $width = $imageInfo[0];
        $height = $imageInfo[1];

        // Calculate new dimensions
        $ratio = min($maxWidth / $width, $maxHeight / $height);
        if ($ratio >= 1) {
            // Image is smaller than thumbnail size, no need to resize
            return null;
        }

        $newWidth = round($width * $ratio);
        $newHeight = round($height * $ratio);

        // Create image from source
        switch ($mimeType) {
            case 'image/jpeg':
            case 'image/jpg':
                $source = imagecreatefromjpeg($sourcePath);
                break;
            case 'image/png':
                $source = imagecreatefrompng($sourcePath);
                break;
            case 'image/webp':
                $source = imagecreatefromwebp($sourcePath);
                break;
            case 'image/gif':
                $source = imagecreatefromgif($sourcePath);
                break;
            default:
                return null;
        }

        if (!$source) return null;

        // Create thumbnail
        $thumbnail = imagecreatetruecolor($newWidth, $newHeight);

        // Preserve transparency for PNG and GIF
        if ($mimeType === 'image/png' || $mimeType === 'image/gif') {
            imagealphablending($thumbnail, false);
            imagesavealpha($thumbnail, true);
            $transparent = imagecolorallocatealpha($thumbnail, 255, 255, 255, 127);
            imagefilledrectangle($thumbnail, 0, 0, $newWidth, $newHeight, $transparent);
        }

        // Resize
        imagecopyresampled($thumbnail, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        // Save thumbnail
        $thumbnailPath = $uploadDir . 'thumb_' . $filename;

        switch ($mimeType) {
            case 'image/jpeg':
            case 'image/jpg':
                imagejpeg($thumbnail, $thumbnailPath, 85);
                break;
            case 'image/png':
                imagepng($thumbnail, $thumbnailPath, 8);
                break;
            case 'image/webp':
                imagewebp($thumbnail, $thumbnailPath, 85);
                break;
            case 'image/gif':
                imagegif($thumbnail, $thumbnailPath);
                break;
        }

        // Free memory
        imagedestroy($source);
        imagedestroy($thumbnail);

        return $thumbnailPath;
    }

    /**
     * Format file size to human readable
     */
    private function formatFileSize($bytes) {
        $units = ['B', 'KB', 'MB', 'GB'];
        $unitIndex = 0;

        while ($bytes >= 1024 && $unitIndex < count($units) - 1) {
            $bytes /= 1024;
            $unitIndex++;
        }

        return round($bytes, 2) . ' ' . $units[$unitIndex];
    }
}
