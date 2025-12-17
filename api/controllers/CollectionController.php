<?php
/**
 * Prime Tiles - Collection Controller
 * Handles collection CRUD operations
 */

require_once __DIR__ . '/../models/Database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';

class CollectionController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get all collections (public)
     */
    public function index() {
        try {
            $collections = $this->db->query(
                "SELECT id, name, slug, description, image_url, hero_image_url, is_featured
                 FROM collections
                 WHERE is_active = 1
                 ORDER BY display_order ASC, name ASC"
            );

            Response::success($collections);
        } catch (Exception $e) {
            Response::error('Failed to fetch collections', 500);
        }
    }

    /**
     * Get single collection with products (public)
     */
    public function show($slug) {
        try {
            $collection = $this->db->query(
                "SELECT * FROM collections WHERE slug = ? AND is_active = 1",
                [$slug]
            );

            if (empty($collection)) {
                Response::notFound('Collection not found');
                return;
            }

            $collection = $collection[0];

            // Get products in this collection
            $products = $this->db->query(
                "SELECT p.id, p.name, p.slug, p.short_description, p.size, p.finish, p.material,
                        (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image_url
                 FROM products p
                 WHERE p.collection_id = ? AND p.is_active = 1
                 ORDER BY p.name ASC",
                [$collection['id']]
            );

            $collection['products'] = $products;

            Response::success($collection);
        } catch (Exception $e) {
            Response::error('Failed to fetch collection', 500);
        }
    }

    /**
     * Get featured collections (public)
     */
    public function featured() {
        try {
            $collections = $this->db->query(
                "SELECT id, name, slug, description, image_url, hero_image_url
                 FROM collections
                 WHERE is_active = 1 AND is_featured = 1
                 ORDER BY display_order ASC
                 LIMIT 6"
            );

            Response::success($collections);
        } catch (Exception $e) {
            Response::error('Failed to fetch featured collections', 500);
        }
    }

    /**
     * Get all collections (admin)
     */
    public function adminIndex() {
        try {
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
            $offset = ($page - 1) * $limit;

            $collections = $this->db->query(
                "SELECT c.*,
                        (SELECT COUNT(*) FROM products WHERE collection_id = c.id) as product_count
                 FROM collections c
                 ORDER BY c.display_order ASC, c.name ASC
                 LIMIT ? OFFSET ?",
                [$limit, $offset]
            );

            $total = $this->db->count('collections');

            Response::paginated($collections, $page, $limit, $total);
        } catch (Exception $e) {
            Response::error('Failed to fetch collections', 500);
        }
    }

    /**
     * Create collection (admin)
     */
    public function store($data) {
        try {
            $validator = new Validator($data);
            $validator->required('name', 'Collection name is required');

            if (!$validator->passes()) {
                Response::validationError($validator->errors());
                return;
            }

            $slug = $this->db->generateSlug($data['name'], 'collections');

            $collectionId = $this->db->insert('collections', [
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'image_url' => $data['image_url'] ?? null,
                'hero_image_url' => $data['hero_image_url'] ?? null,
                'display_order' => $data['display_order'] ?? 0,
                'is_featured' => $data['is_featured'] ?? 0,
                'is_active' => $data['is_active'] ?? 1
            ]);

            $collection = $this->db->query(
                "SELECT * FROM collections WHERE id = ?",
                [$collectionId]
            );

            Response::created($collection[0], 'Collection created successfully');
        } catch (Exception $e) {
            Response::error('Failed to create collection: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update collection (admin)
     */
    public function update($id, $data) {
        try {
            $existing = $this->db->query("SELECT * FROM collections WHERE id = ?", [$id]);

            if (empty($existing)) {
                Response::notFound('Collection not found');
                return;
            }

            $updateData = [];

            if (isset($data['name'])) {
                $updateData['name'] = $data['name'];
                if ($data['name'] !== $existing[0]['name']) {
                    $updateData['slug'] = $this->db->generateSlug($data['name'], 'collections', $id);
                }
            }

            $fields = ['description', 'image_url', 'hero_image_url', 'display_order', 'is_featured', 'is_active'];
            foreach ($fields as $field) {
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                }
            }

            if (!empty($updateData)) {
                $this->db->update('collections', $updateData, 'id = ?', [$id]);
            }

            $collection = $this->db->query("SELECT * FROM collections WHERE id = ?", [$id]);

            Response::success($collection[0], 'Collection updated successfully');
        } catch (Exception $e) {
            Response::error('Failed to update collection: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete collection (admin)
     */
    public function destroy($id) {
        try {
            $existing = $this->db->query("SELECT * FROM collections WHERE id = ?", [$id]);

            if (empty($existing)) {
                Response::notFound('Collection not found');
                return;
            }

            // Set collection_id to NULL for products in this collection
            $this->db->query(
                "UPDATE products SET collection_id = NULL WHERE collection_id = ?",
                [$id]
            );

            $this->db->delete('collections', 'id = ?', [$id]);

            Response::success(null, 'Collection deleted successfully');
        } catch (Exception $e) {
            Response::error('Failed to delete collection: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Reorder collections (admin)
     */
    public function reorder($data) {
        try {
            if (!isset($data['order']) || !is_array($data['order'])) {
                Response::validationError(['order' => 'Order array is required']);
                return;
            }

            foreach ($data['order'] as $index => $id) {
                $this->db->update('collections', ['display_order' => $index], 'id = ?', [$id]);
            }

            Response::success(null, 'Collections reordered successfully');
        } catch (Exception $e) {
            Response::error('Failed to reorder collections: ' . $e->getMessage(), 500);
        }
    }
}
