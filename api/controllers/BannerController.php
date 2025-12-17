<?php
/**
 * Prime Tiles Banner Controller
 *
 * Manages hero banners/sliders
 */

class BannerController
{
    /**
     * Get active banners (public)
     */
    public function index(array $params, array $body): void
    {
        $banners = Database::query(
            "SELECT id, title, subtitle, cta_text, cta_link, image_url, image_mobile_url
             FROM banners
             WHERE is_active = 1
             ORDER BY display_order ASC, id DESC"
        );

        Response::success($banners);
    }

    /**
     * Get all banners (admin)
     */
    public function adminIndex(array $params, array $body): void
    {
        $banners = Database::query(
            "SELECT *
             FROM banners
             ORDER BY display_order ASC, id DESC"
        );

        Response::success($banners);
    }

    /**
     * Create banner
     */
    public function store(array $params, array $body): void
    {
        $errors = $this->validate($body);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // Get max display order
        $maxOrder = Database::queryOne("SELECT MAX(display_order) as max_order FROM banners");
        $displayOrder = ($maxOrder['max_order'] ?? 0) + 1;

        $id = Database::insert('banners', [
            'title' => $body['title'] ?? null,
            'subtitle' => $body['subtitle'] ?? null,
            'cta_text' => $body['cta_text'] ?? null,
            'cta_link' => $body['cta_link'] ?? null,
            'image_url' => $body['image_url'],
            'image_mobile_url' => $body['image_mobile_url'] ?? null,
            'display_order' => $displayOrder,
            'is_active' => $body['is_active'] ?? 1
        ]);

        $banner = Database::queryOne("SELECT * FROM banners WHERE id = ?", [$id]);

        Response::success($banner, 'Banner created successfully', 201);
    }

    /**
     * Update banner
     */
    public function update(array $params, array $body): void
    {
        $id = (int) ($params['id'] ?? 0);

        $banner = Database::queryOne("SELECT * FROM banners WHERE id = ?", [$id]);

        if (!$banner) {
            Response::notFound('Banner not found');
        }

        $errors = $this->validate($body, $id);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        $updateData = [];

        if (isset($body['title'])) $updateData['title'] = $body['title'];
        if (isset($body['subtitle'])) $updateData['subtitle'] = $body['subtitle'];
        if (isset($body['cta_text'])) $updateData['cta_text'] = $body['cta_text'];
        if (isset($body['cta_link'])) $updateData['cta_link'] = $body['cta_link'];
        if (isset($body['image_url'])) $updateData['image_url'] = $body['image_url'];
        if (isset($body['image_mobile_url'])) $updateData['image_mobile_url'] = $body['image_mobile_url'];
        if (isset($body['is_active'])) $updateData['is_active'] = (int) $body['is_active'];

        if (!empty($updateData)) {
            Database::update('banners', $updateData, 'id = ?', [$id]);
        }

        $banner = Database::queryOne("SELECT * FROM banners WHERE id = ?", [$id]);

        Response::success($banner, 'Banner updated successfully');
    }

    /**
     * Update banner order
     */
    public function updateOrder(array $params, array $body): void
    {
        $id = (int) ($params['id'] ?? 0);
        $newOrder = (int) ($body['display_order'] ?? 0);

        $banner = Database::queryOne("SELECT * FROM banners WHERE id = ?", [$id]);

        if (!$banner) {
            Response::notFound('Banner not found');
        }

        Database::update('banners', ['display_order' => $newOrder], 'id = ?', [$id]);

        Response::success(null, 'Order updated successfully');
    }

    /**
     * Delete banner
     */
    public function destroy(array $params, array $body): void
    {
        $id = (int) ($params['id'] ?? 0);

        $banner = Database::queryOne("SELECT * FROM banners WHERE id = ?", [$id]);

        if (!$banner) {
            Response::notFound('Banner not found');
        }

        Database::delete('banners', 'id = ?', [$id]);

        Response::success(null, 'Banner deleted successfully');
    }

    /**
     * Validate banner data
     */
    private function validate(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        if (empty($data['image_url']) && $excludeId === null) {
            $errors['image_url'] = 'Image is required';
        }

        return $errors;
    }
}
