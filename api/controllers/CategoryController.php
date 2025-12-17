<?php
/**
 * Prime Tiles Category Controller
 *
 * Manages product categories
 */

class CategoryController
{
    /**
     * Get active categories (public)
     */
    public function index(array $params, array $body): void
    {
        $categories = Database::query(
            "SELECT c.id, c.name, c.slug, c.description, c.image_url,
                    (SELECT COUNT(*) FROM products WHERE category_id = c.id AND is_active = 1) as product_count
             FROM categories c
             WHERE c.is_active = 1
             ORDER BY c.display_order ASC, c.name ASC"
        );

        Response::success($categories);
    }

    /**
     * Get all categories (admin)
     */
    public function adminIndex(array $params, array $body): void
    {
        $categories = Database::query(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count
             FROM categories c
             ORDER BY c.display_order ASC, c.name ASC"
        );

        Response::success($categories);
    }

    /**
     * Create category
     */
    public function store(array $params, array $body): void
    {
        $errors = $this->validate($body);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        $slug = Database::generateSlug($body['name']);
        $slug = Database::uniqueSlug('categories', $slug);

        $maxOrder = Database::queryOne("SELECT MAX(display_order) as max_order FROM categories");
        $displayOrder = ($maxOrder['max_order'] ?? 0) + 1;

        $id = Database::insert('categories', [
            'name' => $body['name'],
            'slug' => $slug,
            'description' => $body['description'] ?? null,
            'image_url' => $body['image_url'] ?? null,
            'display_order' => $displayOrder,
            'is_active' => $body['is_active'] ?? 1
        ]);

        $category = Database::queryOne("SELECT * FROM categories WHERE id = ?", [$id]);

        Response::success($category, 'Category created successfully', 201);
    }

    /**
     * Update category
     */
    public function update(array $params, array $body): void
    {
        $id = (int) ($params['id'] ?? 0);

        $category = Database::queryOne("SELECT * FROM categories WHERE id = ?", [$id]);

        if (!$category) {
            Response::notFound('Category not found');
        }

        $errors = $this->validate($body, $id);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        $updateData = [];

        if (isset($body['name'])) {
            $updateData['name'] = $body['name'];
            if ($body['name'] !== $category['name']) {
                $slug = Database::generateSlug($body['name']);
                $updateData['slug'] = Database::uniqueSlug('categories', $slug, $id);
            }
        }

        if (isset($body['description'])) $updateData['description'] = $body['description'];
        if (isset($body['image_url'])) $updateData['image_url'] = $body['image_url'];
        if (isset($body['display_order'])) $updateData['display_order'] = (int) $body['display_order'];
        if (isset($body['is_active'])) $updateData['is_active'] = (int) $body['is_active'];

        if (!empty($updateData)) {
            Database::update('categories', $updateData, 'id = ?', [$id]);
        }

        $category = Database::queryOne("SELECT * FROM categories WHERE id = ?", [$id]);

        Response::success($category, 'Category updated successfully');
    }

    /**
     * Delete category
     */
    public function destroy(array $params, array $body): void
    {
        $id = (int) ($params['id'] ?? 0);

        $category = Database::queryOne("SELECT * FROM categories WHERE id = ?", [$id]);

        if (!$category) {
            Response::notFound('Category not found');
        }

        // Check if category has products
        $productCount = Database::count('products', 'category_id = ?', [$id]);

        if ($productCount > 0) {
            Response::error("Cannot delete category with {$productCount} products. Reassign products first.", 400);
        }

        Database::delete('categories', 'id = ?', [$id]);

        Response::success(null, 'Category deleted successfully');
    }

    /**
     * Validate category data
     */
    private function validate(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        if (empty($data['name']) && $excludeId === null) {
            $errors['name'] = 'Category name is required';
        }

        return $errors;
    }
}
