<?php
/**
 * Prime Tiles - Download Controller
 * Handles catalogues and document downloads
 */

require_once __DIR__ . '/../models/Database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';

class DownloadController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get all downloads (public)
     */
    public function index() {
        try {
            $category = $_GET['category'] ?? null;

            $query = "SELECT id, title, description, file_type, file_url, file_size, thumbnail_url, category, download_count
                      FROM downloads WHERE is_active = 1";
            $params = [];

            if ($category) {
                $query .= " AND category = ?";
                $params[] = $category;
            }

            $query .= " ORDER BY category ASC, title ASC";

            $downloads = $this->db->query($query, $params);

            Response::success($downloads);
        } catch (Exception $e) {
            Response::error('Failed to fetch downloads', 500);
        }
    }

    /**
     * Get downloads grouped by category (public)
     */
    public function byCategory() {
        try {
            $downloads = $this->db->query(
                "SELECT id, title, description, file_type, file_url, file_size, thumbnail_url, category, download_count
                 FROM downloads WHERE is_active = 1 ORDER BY category ASC, title ASC"
            );

            // Group by category
            $grouped = [];
            foreach ($downloads as $download) {
                $category = $download['category'] ?? 'Other';
                if (!isset($grouped[$category])) {
                    $grouped[$category] = [];
                }
                $grouped[$category][] = $download;
            }

            Response::success($grouped);
        } catch (Exception $e) {
            Response::error('Failed to fetch downloads', 500);
        }
    }

    /**
     * Track download and return file URL (public)
     */
    public function download($id) {
        try {
            $download = $this->db->query(
                "SELECT * FROM downloads WHERE id = ? AND is_active = 1",
                [$id]
            );

            if (empty($download)) {
                Response::notFound('Download not found');
                return;
            }

            // Increment download count
            $this->db->query(
                "UPDATE downloads SET download_count = download_count + 1 WHERE id = ?",
                [$id]
            );

            Response::success([
                'file_url' => $download[0]['file_url'],
                'title' => $download[0]['title'],
                'file_type' => $download[0]['file_type']
            ]);
        } catch (Exception $e) {
            Response::error('Failed to process download', 500);
        }
    }

    /**
     * Get all downloads (admin)
     */
    public function adminIndex() {
        try {
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
            $offset = ($page - 1) * $limit;

            $downloads = $this->db->query(
                "SELECT * FROM downloads ORDER BY category ASC, title ASC LIMIT ? OFFSET ?",
                [$limit, $offset]
            );

            $total = $this->db->count('downloads');

            Response::paginated($downloads, $page, $limit, $total);
        } catch (Exception $e) {
            Response::error('Failed to fetch downloads', 500);
        }
    }

    /**
     * Get single download (admin)
     */
    public function show($id) {
        try {
            $download = $this->db->query("SELECT * FROM downloads WHERE id = ?", [$id]);

            if (empty($download)) {
                Response::notFound('Download not found');
                return;
            }

            Response::success($download[0]);
        } catch (Exception $e) {
            Response::error('Failed to fetch download', 500);
        }
    }

    /**
     * Create download (admin)
     */
    public function store($data) {
        try {
            $validator = new Validator($data);
            $validator->required('title', 'Title is required');
            $validator->required('file_url', 'File URL is required');

            if (!$validator->passes()) {
                Response::validationError($validator->errors());
                return;
            }

            $downloadId = $this->db->insert('downloads', [
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'file_type' => $data['file_type'] ?? 'PDF',
                'file_url' => $data['file_url'],
                'file_size' => $data['file_size'] ?? null,
                'thumbnail_url' => $data['thumbnail_url'] ?? null,
                'category' => $data['category'] ?? 'Catalogue',
                'is_active' => $data['is_active'] ?? 1
            ]);

            $download = $this->db->query("SELECT * FROM downloads WHERE id = ?", [$downloadId]);

            Response::created($download[0], 'Download created successfully');
        } catch (Exception $e) {
            Response::error('Failed to create download: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update download (admin)
     */
    public function update($id, $data) {
        try {
            $existing = $this->db->query("SELECT * FROM downloads WHERE id = ?", [$id]);

            if (empty($existing)) {
                Response::notFound('Download not found');
                return;
            }

            $fields = ['title', 'description', 'file_type', 'file_url', 'file_size',
                       'thumbnail_url', 'category', 'is_active'];
            $updateData = [];

            foreach ($fields as $field) {
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                }
            }

            if (!empty($updateData)) {
                $this->db->update('downloads', $updateData, 'id = ?', [$id]);
            }

            $download = $this->db->query("SELECT * FROM downloads WHERE id = ?", [$id]);

            Response::success($download[0], 'Download updated successfully');
        } catch (Exception $e) {
            Response::error('Failed to update download: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete download (admin)
     */
    public function destroy($id) {
        try {
            $existing = $this->db->query("SELECT * FROM downloads WHERE id = ?", [$id]);

            if (empty($existing)) {
                Response::notFound('Download not found');
                return;
            }

            // Optionally delete the actual file
            // $filePath = __DIR__ . '/../../' . $existing[0]['file_url'];
            // if (file_exists($filePath)) {
            //     unlink($filePath);
            // }

            $this->db->delete('downloads', 'id = ?', [$id]);

            Response::success(null, 'Download deleted successfully');
        } catch (Exception $e) {
            Response::error('Failed to delete download: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get download statistics (admin)
     */
    public function stats() {
        try {
            $stats = $this->db->query(
                "SELECT
                    COUNT(*) as total_downloads,
                    SUM(download_count) as total_download_count,
                    category,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_count
                 FROM downloads
                 GROUP BY category"
            );

            $totalDownloads = $this->db->query(
                "SELECT SUM(download_count) as total FROM downloads"
            );

            Response::success([
                'by_category' => $stats,
                'total_download_count' => $totalDownloads[0]['total'] ?? 0
            ]);
        } catch (Exception $e) {
            Response::error('Failed to fetch download stats', 500);
        }
    }
}
