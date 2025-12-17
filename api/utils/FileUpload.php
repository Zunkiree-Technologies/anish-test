<?php
/**
 * Prime Tiles - File Upload Utility
 * Handles file upload operations
 */

class FileUpload {
    private $allowedImageTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
    private $allowedDocTypes = ['application/pdf', 'application/zip', 'application/x-zip-compressed'];
    private $maxImageSize = 5 * 1024 * 1024; // 5MB
    private $maxDocSize = 50 * 1024 * 1024; // 50MB
    private $uploadPath;

    public function __construct($uploadPath = null) {
        $this->uploadPath = $uploadPath ?? __DIR__ . '/../../uploads/';
    }

    /**
     * Upload an image file
     */
    public function uploadImage($file, $subDir = 'general', $createThumbnail = false) {
        // Validate file
        $validation = $this->validateFile($file, $this->allowedImageTypes, $this->maxImageSize);
        if ($validation !== true) {
            return ['error' => $validation];
        }

        // Create upload directory
        $uploadDir = $this->uploadPath . $subDir . '/';
        if (!$this->ensureDirectory($uploadDir)) {
            return ['error' => 'Failed to create upload directory'];
        }

        // Generate unique filename
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = $this->generateFilename($extension);
        $filepath = $uploadDir . $filename;

        // Move file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            return ['error' => 'Failed to move uploaded file'];
        }

        $result = [
            'success' => true,
            'url' => 'uploads/' . $subDir . '/' . $filename,
            'filename' => $filename,
            'size' => $file['size'],
            'type' => $file['type']
        ];

        // Create thumbnail if requested
        if ($createThumbnail) {
            $thumbnailUrl = $this->createThumbnail($filepath, $uploadDir, $filename);
            if ($thumbnailUrl) {
                $result['thumbnail_url'] = 'uploads/' . $subDir . '/thumb_' . $filename;
            }
        }

        return $result;
    }

    /**
     * Upload a document file
     */
    public function uploadDocument($file, $subDir = 'downloads') {
        // Validate file
        $validation = $this->validateFile($file, $this->allowedDocTypes, $this->maxDocSize);
        if ($validation !== true) {
            return ['error' => $validation];
        }

        // Create upload directory
        $uploadDir = $this->uploadPath . $subDir . '/';
        if (!$this->ensureDirectory($uploadDir)) {
            return ['error' => 'Failed to create upload directory'];
        }

        // Generate filename (preserve original name but make it safe)
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $originalName = pathinfo($file['name'], PATHINFO_FILENAME);
        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalName);
        $filename = $safeName . '_' . time() . '.' . $extension;
        $filepath = $uploadDir . $filename;

        // Move file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            return ['error' => 'Failed to move uploaded file'];
        }

        return [
            'success' => true,
            'url' => 'uploads/' . $subDir . '/' . $filename,
            'filename' => $filename,
            'original_name' => $file['name'],
            'size' => $this->formatFileSize($file['size']),
            'size_bytes' => $file['size'],
            'type' => $extension
        ];
    }

    /**
     * Delete a file
     */
    public function deleteFile($url) {
        // Security check
        if (strpos($url, '..') !== false) {
            return ['error' => 'Invalid file path'];
        }

        $filepath = $this->uploadPath . str_replace('uploads/', '', $url);

        if (!file_exists($filepath)) {
            return ['error' => 'File not found'];
        }

        if (!unlink($filepath)) {
            return ['error' => 'Failed to delete file'];
        }

        // Try to delete thumbnail too
        $pathInfo = pathinfo($filepath);
        $thumbnailPath = $pathInfo['dirname'] . '/thumb_' . $pathInfo['basename'];
        if (file_exists($thumbnailPath)) {
            unlink($thumbnailPath);
        }

        return ['success' => true];
    }

    /**
     * Validate uploaded file
     */
    private function validateFile($file, $allowedTypes, $maxSize) {
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return $this->getUploadErrorMessage($file['error']);
        }

        // Check file type
        if (!in_array($file['type'], $allowedTypes)) {
            return 'Invalid file type';
        }

        // Check file size
        if ($file['size'] > $maxSize) {
            return 'File too large. Maximum size: ' . $this->formatFileSize($maxSize);
        }

        return true;
    }

    /**
     * Ensure directory exists
     */
    private function ensureDirectory($dir) {
        if (!file_exists($dir)) {
            return mkdir($dir, 0755, true);
        }
        return true;
    }

    /**
     * Generate unique filename
     */
    private function generateFilename($extension) {
        return uniqid() . '_' . time() . '.' . $extension;
    }

    /**
     * Create thumbnail from image
     */
    private function createThumbnail($sourcePath, $uploadDir, $filename, $maxWidth = 400, $maxHeight = 400) {
        $imageInfo = @getimagesize($sourcePath);
        if (!$imageInfo) return null;

        $mimeType = $imageInfo['mime'];
        $width = $imageInfo[0];
        $height = $imageInfo[1];

        // Calculate dimensions
        $ratio = min($maxWidth / $width, $maxHeight / $height);
        if ($ratio >= 1) return null;

        $newWidth = round($width * $ratio);
        $newHeight = round($height * $ratio);

        // Create source image
        switch ($mimeType) {
            case 'image/jpeg':
            case 'image/jpg':
                $source = @imagecreatefromjpeg($sourcePath);
                break;
            case 'image/png':
                $source = @imagecreatefrompng($sourcePath);
                break;
            case 'image/webp':
                $source = @imagecreatefromwebp($sourcePath);
                break;
            case 'image/gif':
                $source = @imagecreatefromgif($sourcePath);
                break;
            default:
                return null;
        }

        if (!$source) return null;

        // Create thumbnail
        $thumbnail = imagecreatetruecolor($newWidth, $newHeight);

        // Handle transparency
        if ($mimeType === 'image/png' || $mimeType === 'image/gif') {
            imagealphablending($thumbnail, false);
            imagesavealpha($thumbnail, true);
            $transparent = imagecolorallocatealpha($thumbnail, 255, 255, 255, 127);
            imagefilledrectangle($thumbnail, 0, 0, $newWidth, $newHeight, $transparent);
        }

        // Resize
        imagecopyresampled($thumbnail, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        // Save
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

    /**
     * Get upload error message
     */
    private function getUploadErrorMessage($errorCode) {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'File too large';
            case UPLOAD_ERR_PARTIAL:
                return 'File upload was interrupted';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Server configuration error';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file';
            default:
                return 'Unknown upload error';
        }
    }
}
