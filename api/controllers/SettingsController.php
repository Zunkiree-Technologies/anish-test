<?php
/**
 * Prime Tiles Settings Controller
 *
 * Manages site settings and statistics
 */

class SettingsController
{
    /**
     * Get public settings
     */
    public function index(array $params, array $body): void
    {
        $settings = Database::query("SELECT setting_key, setting_value FROM site_settings");

        $result = [];
        foreach ($settings as $setting) {
            $result[$setting['setting_key']] = $setting['setting_value'];
        }

        Response::success($result);
    }

    /**
     * Get statistics (public)
     */
    public function statistics(array $params, array $body): void
    {
        $stats = Database::query(
            "SELECT stat_key, stat_value, stat_label
             FROM statistics
             ORDER BY display_order ASC"
        );

        Response::success($stats);
    }

    /**
     * Get all settings (admin)
     */
    public function adminIndex(array $params, array $body): void
    {
        $settings = Database::query("SELECT * FROM site_settings ORDER BY id ASC");

        Response::success($settings);
    }

    /**
     * Update settings (admin)
     */
    public function update(array $params, array $body): void
    {
        if (empty($body['settings']) || !is_array($body['settings'])) {
            Response::validationError(['settings' => 'Settings data is required']);
        }

        foreach ($body['settings'] as $key => $value) {
            $exists = Database::queryOne(
                "SELECT id FROM site_settings WHERE setting_key = ?",
                [$key]
            );

            if ($exists) {
                Database::update(
                    'site_settings',
                    ['setting_value' => $value],
                    'setting_key = ?',
                    [$key]
                );
            } else {
                Database::insert('site_settings', [
                    'setting_key' => $key,
                    'setting_value' => $value
                ]);
            }
        }

        Response::success(null, 'Settings updated successfully');
    }

    /**
     * Update statistics (admin)
     */
    public function updateStatistics(array $params, array $body): void
    {
        if (empty($body['statistics']) || !is_array($body['statistics'])) {
            Response::validationError(['statistics' => 'Statistics data is required']);
        }

        foreach ($body['statistics'] as $stat) {
            if (empty($stat['stat_key'])) {
                continue;
            }

            $exists = Database::queryOne(
                "SELECT id FROM statistics WHERE stat_key = ?",
                [$stat['stat_key']]
            );

            if ($exists) {
                Database::update(
                    'statistics',
                    [
                        'stat_value' => $stat['stat_value'] ?? '',
                        'stat_label' => $stat['stat_label'] ?? '',
                        'display_order' => $stat['display_order'] ?? 0
                    ],
                    'stat_key = ?',
                    [$stat['stat_key']]
                );
            } else {
                Database::insert('statistics', [
                    'stat_key' => $stat['stat_key'],
                    'stat_value' => $stat['stat_value'] ?? '',
                    'stat_label' => $stat['stat_label'] ?? '',
                    'display_order' => $stat['display_order'] ?? 0
                ]);
            }
        }

        Response::success(null, 'Statistics updated successfully');
    }
}
