<?php
/**
 * Prime Tiles Product Controller
 *
 * Manages products and product images
 */

class ProductController
{
    /**
     * Get products (public) with filters
     */
    public function index(array $params, array $body): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = min(MAX_PAGE_SIZE, max(1, (int) ($_GET['per_page'] ?? DEFAULT_PAGE_SIZE)));
        $offset = ($page - 1) * $perPage;

        // Build query with filters
        $where = ['p.is_active = 1'];
        $queryParams = [];

        // Category filter
        if (!empty($_GET['category'])) {
            $where[] = 'c.slug = ?';
            $queryParams[] = $_GET['category'];
        }

        // Collection filter
        if (!empty($_GET['collection'])) {
            $where[] = 'col.slug = ?';
            $queryParams[] = $_GET['collection'];
        }

        // Finish filter
        if (!empty($_GET['finish'])) {
            $where[] = 'p.finish = ?';
            $queryParams[] = $_GET['finish'];
        }

        // Material filter
        if (!empty($_GET['material'])) {
            $where[] = 'p.material = ?';
            $queryParams[] = $_GET['material'];
        }

        // Size filter
        if (!empty($_GET['size'])) {
            $where[] = 'p.size = ?';
            $queryParams[] = $_GET['size'];
        }

        // Color filter
        if (!empty($_GET['color'])) {
            $where[] = 'p.color = ?';
            $queryParams[] = $_GET['color'];
        }

        // Usage filter
        if (!empty($_GET['usage'])) {
            $where[] = 'p.usage_type LIKE ?';
            $queryParams[] = '%' . $_GET['usage'] . '%';
        }

        // Search
        if (!empty($_GET['search'])) {
            $where[] = '(p.name LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)';
            $searchTerm = '%' . $_GET['search'] . '%';
            $queryParams[] = $searchTerm;
            $queryParams[] = $searchTerm;
            $queryParams[] = $searchTerm;
        }

        $whereClause = implode(' AND ', $where);

        // Get total count
        $countSql = "SELECT COUNT(*) as total
                     FROM products p
                     LEFT JOIN categories c ON p.category_id = c.id
                     LEFT JOIN collections col ON p.collection_id = col.id
                     WHERE {$whereClause}";
        $total = Database::queryOne($countSql, $queryParams)['total'];

        // Sort
        $sortOptions = [
            'newest' => 'p.created_at DESC',
            'oldest' => 'p.created_at ASC',
            'name_asc' => 'p.name ASC',
            'name_desc' => 'p.name DESC',
        ];
        $sort = $sortOptions[$_GET['sort'] ?? 'newest'] ?? 'p.created_at DESC';

        // Get products
        $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug,
                       col.name as collection_name, col.slug as collection_slug,
                       (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN collections col ON p.collection_id = col.id
                WHERE {$whereClause}
                ORDER BY {$sort}
                LIMIT {$perPage} OFFSET {$offset}";

        $products = Database::query($sql, $queryParams);

        // Parse JSON applications
        foreach ($products as &$product) {
            $product['applications'] = json_decode($product['applications'] ?? '[]', true);
        }

        Response::paginated($products, $total, $page, $perPage);
    }

    /**
     * Get single product by slug (public)
     */
    public function show(array $params, array $body): void
    {
        $slug = $params['slug'] ?? '';

        $product = Database::queryOne(
            "SELECT p.*, c.name as category_name, c.slug as category_slug,
                    col.name as collection_name, col.slug as collection_slug
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             LEFT JOIN collections col ON p.collection_id = col.id
             WHERE p.slug = ? AND p.is_active = 1",
            [$slug]
        );

        if (!$product) {
            Response::notFound('Product not found');
        }

        // Get images
        $images = Database::query(
            "SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, display_order ASC",
            [$product['id']]
        );

        $product['images'] = $images;
        $product['applications'] = json_decode($product['applications'] ?? '[]', true);

        // Get related products
        $related = Database::query(
            "SELECT p.id, p.name, p.slug, p.short_description,
                    (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
             FROM products p
             WHERE p.id != ? AND p.is_active = 1
               AND (p.category_id = ? OR p.collection_id = ?)
             ORDER BY RAND()
             LIMIT 4",
            [$product['id'], $product['category_id'], $product['collection_id']]
        );

        $product['related'] = $related;

        Response::success($product);
    }

    /**
     * Get featured products (public)
     */
    public function featured(array $params, array $body): void
    {
        $limit = min(20, max(1, (int) ($_GET['limit'] ?? 8)));

        $products = Database::query(
            "SELECT p.id, p.name, p.slug, p.short_description, p.size, p.finish,
                    c.name as category_name, c.slug as category_slug,
                    (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             WHERE p.is_active = 1 AND p.is_featured = 1
             ORDER BY p.created_at DESC
             LIMIT ?",
            [$limit]
        );

        Response::success($products);
    }

    /**
     * Get all products (admin)
     */
    public function adminIndex(array $params, array $body): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = min(MAX_PAGE_SIZE, max(1, (int) ($_GET['per_page'] ?? 20)));
        $offset = ($page - 1) * $perPage;

        // Filters
        $where = ['1=1'];
        $queryParams = [];

        if (isset($_GET['is_active'])) {
            $where[] = 'p.is_active = ?';
            $queryParams[] = (int) $_GET['is_active'];
        }

        if (!empty($_GET['category_id'])) {
            $where[] = 'p.category_id = ?';
            $queryParams[] = (int) $_GET['category_id'];
        }

        if (!empty($_GET['search'])) {
            $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
            $searchTerm = '%' . $_GET['search'] . '%';
            $queryParams[] = $searchTerm;
            $queryParams[] = $searchTerm;
        }

        $whereClause = implode(' AND ', $where);

        $total = Database::queryOne(
            "SELECT COUNT(*) as total FROM products p WHERE {$whereClause}",
            $queryParams
        )['total'];

        $products = Database::query(
            "SELECT p.*, c.name as category_name, col.name as collection_name,
                    (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             LEFT JOIN collections col ON p.collection_id = col.id
             WHERE {$whereClause}
             ORDER BY p.created_at DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $queryParams
        );

        Response::paginated($products, $total, $page, $perPage);
    }

    /**
     * Get single product (admin)
     */
    public function adminShow(array $params, array $body): void
    {
        $id = (int) ($params['id'] ?? 0);

        $product = Database::queryOne(
            "SELECT p.*, c.name as category_name, col.name as collection_name
             FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             LEFT JOIN collections col ON p.collection_id = col.id
             WHERE p.id = ?",
            [$id]
        );

        if (!$product) {
            Response::notFound('Product not found');
        }

        $images = Database::query(
            "SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, display_order ASC",
            [$id]
        );

        $product['images'] = $images;
        $product['applications'] = json_decode($product['applications'] ?? '[]', true);

        Response::success($product);
    }

    /**
     * Create product
     */
    public function store(array $params, array $body): void
    {
        $errors = $this->validate($body);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // Generate slug
        $slug = Database::generateSlug($body['name']);
        $slug = Database::uniqueSlug('products', $slug);

        $id = Database::insert('products', [
            'name' => $body['name'],
            'slug' => $slug,
            'sku' => $body['sku'] ?? null,
            'description' => $body['description'] ?? null,
            'short_description' => $body['short_description'] ?? null,
            'category_id' => $body['category_id'] ?? null,
            'collection_id' => $body['collection_id'] ?? null,
            'size' => $body['size'] ?? null,
            'thickness' => $body['thickness'] ?? null,
            'finish' => $body['finish'] ?? null,
            'material' => $body['material'] ?? null,
            'color' => $body['color'] ?? null,
            'usage_type' => $body['usage_type'] ?? null,
            'applications' => json_encode($body['applications'] ?? []),
            'is_featured' => $body['is_featured'] ?? 0,
            'is_active' => $body['is_active'] ?? 1
        ]);

        // Add images
        if (!empty($body['images'])) {
            foreach ($body['images'] as $index => $image) {
                Database::insert('product_images', [
                    'product_id' => $id,
                    'image_url' => $image['image_url'],
                    'thumbnail_url' => $image['thumbnail_url'] ?? null,
                    'is_primary' => $index === 0 ? 1 : 0,
                    'display_order' => $index
                ]);
            }
        }

        $product = Database::queryOne("SELECT * FROM products WHERE id = ?", [$id]);

        Response::success($product, 'Product created successfully', 201);
    }

    /**
     * Update product
     */
    public function update(array $params, array $body): void
    {
        $id = (int) ($params['id'] ?? 0);

        $product = Database::queryOne("SELECT * FROM products WHERE id = ?", [$id]);

        if (!$product) {
            Response::notFound('Product not found');
        }

        $errors = $this->validate($body, $id);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        $updateData = [];

        if (isset($body['name'])) {
            $updateData['name'] = $body['name'];
            if ($body['name'] !== $product['name']) {
                $slug = Database::generateSlug($body['name']);
                $updateData['slug'] = Database::uniqueSlug('products', $slug, $id);
            }
        }

        $fields = ['sku', 'description', 'short_description', 'category_id', 'collection_id',
                   'size', 'thickness', 'finish', 'material', 'color', 'usage_type',
                   'is_featured', 'is_active'];

        foreach ($fields as $field) {
            if (isset($body[$field])) {
                $updateData[$field] = $body[$field];
            }
        }

        if (isset($body['applications'])) {
            $updateData['applications'] = json_encode($body['applications']);
        }

        if (!empty($updateData)) {
            Database::update('products', $updateData, 'id = ?', [$id]);
        }

        // Update images if provided
        if (isset($body['images'])) {
            // Delete existing images
            Database::delete('product_images', 'product_id = ?', [$id]);

            // Add new images
            foreach ($body['images'] as $index => $image) {
                Database::insert('product_images', [
                    'product_id' => $id,
                    'image_url' => $image['image_url'],
                    'thumbnail_url' => $image['thumbnail_url'] ?? null,
                    'is_primary' => $index === 0 ? 1 : 0,
                    'display_order' => $index
                ]);
            }
        }

        $product = Database::queryOne("SELECT * FROM products WHERE id = ?", [$id]);

        Response::success($product, 'Product updated successfully');
    }

    /**
     * Delete product
     */
    public function destroy(array $params, array $body): void
    {
        $id = (int) ($params['id'] ?? 0);

        $product = Database::queryOne("SELECT * FROM products WHERE id = ?", [$id]);

        if (!$product) {
            Response::notFound('Product not found');
        }

        // Images will be deleted automatically due to CASCADE
        Database::delete('products', 'id = ?', [$id]);

        Response::success(null, 'Product deleted successfully');
    }

    /**
     * Validate product data
     */
    private function validate(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        if (empty($data['name']) && $excludeId === null) {
            $errors['name'] = 'Product name is required';
        }

        return $errors;
    }
}
