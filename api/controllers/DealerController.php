<?php
/**
 * Prime Tiles - Dealer Controller
 * Handles dealer/showroom management
 */

require_once __DIR__ . '/../models/Database.php';
require_once __DIR__ . '/../utils/Response.php';
require_once __DIR__ . '/../utils/Validator.php';

class DealerController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get all dealers (public)
     */
    public function index() {
        try {
            $city = $_GET['city'] ?? null;
            $state = $_GET['state'] ?? null;
            $type = $_GET['type'] ?? null;

            $query = "SELECT id, name, dealer_type, address, city, state, pincode, phone, email, latitude, longitude
                      FROM dealers WHERE is_active = 1";
            $params = [];

            if ($city) {
                $query .= " AND city LIKE ?";
                $params[] = "%$city%";
            }

            if ($state) {
                $query .= " AND state LIKE ?";
                $params[] = "%$state%";
            }

            if ($type) {
                $query .= " AND dealer_type = ?";
                $params[] = $type;
            }

            $query .= " ORDER BY state ASC, city ASC, name ASC";

            $dealers = $this->db->query($query, $params);

            Response::success($dealers);
        } catch (Exception $e) {
            Response::error('Failed to fetch dealers', 500);
        }
    }

    /**
     * Search dealers by pincode or city (public)
     */
    public function search() {
        try {
            $q = $_GET['q'] ?? null;

            if (!$q || strlen($q) < 3) {
                Response::validationError(['q' => 'Search query must be at least 3 characters']);
                return;
            }

            $dealers = $this->db->query(
                "SELECT id, name, dealer_type, address, city, state, pincode, phone, email, latitude, longitude
                 FROM dealers
                 WHERE is_active = 1 AND (pincode LIKE ? OR city LIKE ? OR name LIKE ?)
                 ORDER BY city ASC, name ASC
                 LIMIT 50",
                ["%$q%", "%$q%", "%$q%"]
            );

            Response::success($dealers);
        } catch (Exception $e) {
            Response::error('Failed to search dealers', 500);
        }
    }

    /**
     * Get dealers grouped by city (public)
     */
    public function byCity() {
        try {
            $dealers = $this->db->query(
                "SELECT city, state, COUNT(*) as count
                 FROM dealers
                 WHERE is_active = 1
                 GROUP BY city, state
                 ORDER BY state ASC, city ASC"
            );

            Response::success($dealers);
        } catch (Exception $e) {
            Response::error('Failed to fetch cities', 500);
        }
    }

    /**
     * Get states list (public)
     */
    public function states() {
        try {
            $states = $this->db->query(
                "SELECT DISTINCT state, COUNT(*) as dealer_count
                 FROM dealers
                 WHERE is_active = 1 AND state IS NOT NULL
                 GROUP BY state
                 ORDER BY state ASC"
            );

            Response::success($states);
        } catch (Exception $e) {
            Response::error('Failed to fetch states', 500);
        }
    }

    /**
     * Get all dealers (admin)
     */
    public function adminIndex() {
        try {
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
            $offset = ($page - 1) * $limit;
            $search = $_GET['search'] ?? null;

            $query = "SELECT * FROM dealers";
            $countQuery = "SELECT COUNT(*) as count FROM dealers";
            $params = [];

            if ($search) {
                $query .= " WHERE name LIKE ? OR city LIKE ? OR pincode LIKE ?";
                $countQuery .= " WHERE name LIKE ? OR city LIKE ? OR pincode LIKE ?";
                $params = ["%$search%", "%$search%", "%$search%"];
            }

            $query .= " ORDER BY state ASC, city ASC, name ASC LIMIT ? OFFSET ?";

            $queryParams = array_merge($params, [$limit, $offset]);
            $dealers = $this->db->query($query, $queryParams);

            $totalResult = $this->db->query($countQuery, $params);
            $total = $totalResult[0]['count'];

            Response::paginated($dealers, $page, $limit, $total);
        } catch (Exception $e) {
            Response::error('Failed to fetch dealers', 500);
        }
    }

    /**
     * Get single dealer (admin)
     */
    public function show($id) {
        try {
            $dealer = $this->db->query("SELECT * FROM dealers WHERE id = ?", [$id]);

            if (empty($dealer)) {
                Response::notFound('Dealer not found');
                return;
            }

            Response::success($dealer[0]);
        } catch (Exception $e) {
            Response::error('Failed to fetch dealer', 500);
        }
    }

    /**
     * Create dealer (admin)
     */
    public function store($data) {
        try {
            $validator = new Validator($data);
            $validator->required('name', 'Dealer name is required');
            $validator->required('address', 'Address is required');
            $validator->required('city', 'City is required');

            if (!$validator->passes()) {
                Response::validationError($validator->errors());
                return;
            }

            $dealerId = $this->db->insert('dealers', [
                'name' => $data['name'],
                'dealer_type' => $data['dealer_type'] ?? 'Authorized Dealer',
                'address' => $data['address'],
                'city' => $data['city'],
                'state' => $data['state'] ?? null,
                'pincode' => $data['pincode'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'is_active' => $data['is_active'] ?? 1
            ]);

            $dealer = $this->db->query("SELECT * FROM dealers WHERE id = ?", [$dealerId]);

            Response::created($dealer[0], 'Dealer created successfully');
        } catch (Exception $e) {
            Response::error('Failed to create dealer: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update dealer (admin)
     */
    public function update($id, $data) {
        try {
            $existing = $this->db->query("SELECT * FROM dealers WHERE id = ?", [$id]);

            if (empty($existing)) {
                Response::notFound('Dealer not found');
                return;
            }

            $fields = ['name', 'dealer_type', 'address', 'city', 'state', 'pincode',
                       'phone', 'email', 'latitude', 'longitude', 'is_active'];
            $updateData = [];

            foreach ($fields as $field) {
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                }
            }

            if (!empty($updateData)) {
                $this->db->update('dealers', $updateData, 'id = ?', [$id]);
            }

            $dealer = $this->db->query("SELECT * FROM dealers WHERE id = ?", [$id]);

            Response::success($dealer[0], 'Dealer updated successfully');
        } catch (Exception $e) {
            Response::error('Failed to update dealer: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete dealer (admin)
     */
    public function destroy($id) {
        try {
            $existing = $this->db->query("SELECT * FROM dealers WHERE id = ?", [$id]);

            if (empty($existing)) {
                Response::notFound('Dealer not found');
                return;
            }

            $this->db->delete('dealers', 'id = ?', [$id]);

            Response::success(null, 'Dealer deleted successfully');
        } catch (Exception $e) {
            Response::error('Failed to delete dealer: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Bulk import dealers from CSV (admin)
     */
    public function bulkImport($data) {
        try {
            if (!isset($data['dealers']) || !is_array($data['dealers'])) {
                Response::validationError(['dealers' => 'Dealers array is required']);
                return;
            }

            $imported = 0;
            $errors = [];

            foreach ($data['dealers'] as $index => $dealer) {
                if (empty($dealer['name']) || empty($dealer['address']) || empty($dealer['city'])) {
                    $errors[] = "Row $index: Missing required fields (name, address, city)";
                    continue;
                }

                try {
                    $this->db->insert('dealers', [
                        'name' => $dealer['name'],
                        'dealer_type' => $dealer['dealer_type'] ?? 'Authorized Dealer',
                        'address' => $dealer['address'],
                        'city' => $dealer['city'],
                        'state' => $dealer['state'] ?? null,
                        'pincode' => $dealer['pincode'] ?? null,
                        'phone' => $dealer['phone'] ?? null,
                        'email' => $dealer['email'] ?? null,
                        'is_active' => 1
                    ]);
                    $imported++;
                } catch (Exception $e) {
                    $errors[] = "Row $index: " . $e->getMessage();
                }
            }

            Response::success([
                'imported' => $imported,
                'errors' => $errors
            ], "Imported $imported dealers");
        } catch (Exception $e) {
            Response::error('Failed to import dealers: ' . $e->getMessage(), 500);
        }
    }
}
