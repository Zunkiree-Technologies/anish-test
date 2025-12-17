<?php
/**
 * Prime Tiles Lead Controller
 *
 * Manages contact form submissions/leads
 */

class LeadController
{
    /**
     * Submit lead (public - contact form)
     */
    public function store(array $params, array $body): void
    {
        $errors = $this->validate($body);

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        $id = Database::insert('leads', [
            'name' => trim($body['name']),
            'email' => trim($body['email']),
            'phone' => trim($body['phone'] ?? ''),
            'subject' => trim($body['subject'] ?? ''),
            'message' => trim($body['message'] ?? ''),
            'inquiry_type' => $body['inquiry_type'] ?? 'General',
            'source_page' => $body['source_page'] ?? null
        ]);

        // Send email notification (optional)
        $this->sendNotification($id);

        Response::success(['id' => $id], 'Thank you for your inquiry. We will contact you soon.', 201);
    }

    /**
     * Get all leads (admin)
     */
    public function index(array $params, array $body): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = min(MAX_PAGE_SIZE, max(1, (int) ($_GET['per_page'] ?? 20)));
        $offset = ($page - 1) * $perPage;

        $where = ['1=1'];
        $queryParams = [];

        // Filter by read status
        if (isset($_GET['is_read'])) {
            $where[] = 'is_read = ?';
            $queryParams[] = (int) $_GET['is_read'];
        }

        // Filter by resolved status
        if (isset($_GET['is_resolved'])) {
            $where[] = 'is_resolved = ?';
            $queryParams[] = (int) $_GET['is_resolved'];
        }

        // Filter by inquiry type
        if (!empty($_GET['inquiry_type'])) {
            $where[] = 'inquiry_type = ?';
            $queryParams[] = $_GET['inquiry_type'];
        }

        // Search
        if (!empty($_GET['search'])) {
            $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR subject LIKE ?)';
            $searchTerm = '%' . $_GET['search'] . '%';
            $queryParams = array_merge($queryParams, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }

        $whereClause = implode(' AND ', $where);

        $total = Database::queryOne(
            "SELECT COUNT(*) as total FROM leads WHERE {$whereClause}",
            $queryParams
        )['total'];

        $leads = Database::query(
            "SELECT * FROM leads
             WHERE {$whereClause}
             ORDER BY created_at DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $queryParams
        );

        Response::paginated($leads, $total, $page, $perPage);
    }

    /**
     * Get single lead (admin)
     */
    public function show(array $params, array $body): void
    {
        $id = (int) ($params['id'] ?? 0);

        $lead = Database::queryOne("SELECT * FROM leads WHERE id = ?", [$id]);

        if (!$lead) {
            Response::notFound('Lead not found');
        }

        // Mark as read
        if (!$lead['is_read']) {
            Database::update('leads', ['is_read' => 1], 'id = ?', [$id]);
            $lead['is_read'] = 1;
        }

        Response::success($lead);
    }

    /**
     * Update lead status (admin)
     */
    public function update(array $params, array $body): void
    {
        $id = (int) ($params['id'] ?? 0);

        $lead = Database::queryOne("SELECT * FROM leads WHERE id = ?", [$id]);

        if (!$lead) {
            Response::notFound('Lead not found');
        }

        $updateData = [];

        if (isset($body['is_read'])) $updateData['is_read'] = (int) $body['is_read'];
        if (isset($body['is_resolved'])) $updateData['is_resolved'] = (int) $body['is_resolved'];
        if (isset($body['notes'])) $updateData['notes'] = $body['notes'];

        if (!empty($updateData)) {
            Database::update('leads', $updateData, 'id = ?', [$id]);
        }

        $lead = Database::queryOne("SELECT * FROM leads WHERE id = ?", [$id]);

        Response::success($lead, 'Lead updated successfully');
    }

    /**
     * Delete lead (admin)
     */
    public function destroy(array $params, array $body): void
    {
        $id = (int) ($params['id'] ?? 0);

        $lead = Database::queryOne("SELECT * FROM leads WHERE id = ?", [$id]);

        if (!$lead) {
            Response::notFound('Lead not found');
        }

        Database::delete('leads', 'id = ?', [$id]);

        Response::success(null, 'Lead deleted successfully');
    }

    /**
     * Validate lead data
     */
    private function validate(array $data): array
    {
        $errors = [];

        if (empty($data['name'])) {
            $errors['name'] = 'Name is required';
        }

        if (empty($data['email'])) {
            $errors['email'] = 'Email is required';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email format';
        }

        if (empty($data['message'])) {
            $errors['message'] = 'Message is required';
        }

        return $errors;
    }

    /**
     * Send email notification for new lead
     */
    private function sendNotification(int $leadId): void
    {
        if (empty(ADMIN_EMAIL)) {
            return;
        }

        $lead = Database::queryOne("SELECT * FROM leads WHERE id = ?", [$leadId]);

        if (!$lead) {
            return;
        }

        $subject = "New Inquiry from {$lead['name']} - Prime Tiles";
        $message = "
New contact form submission received:

Name: {$lead['name']}
Email: {$lead['email']}
Phone: {$lead['phone']}
Inquiry Type: {$lead['inquiry_type']}
Subject: {$lead['subject']}

Message:
{$lead['message']}

---
Submitted on: {$lead['created_at']}
Source: {$lead['source_page']}
        ";

        $headers = [
            'From: noreply@primetiles.com',
            'Reply-To: ' . $lead['email'],
            'X-Mailer: PHP/' . phpversion()
        ];

        @mail(ADMIN_EMAIL, $subject, $message, implode("\r\n", $headers));
    }
}
