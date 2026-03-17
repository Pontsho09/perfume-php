<?php
/**
 * BankingDetails Model
 */

require_once __DIR__ . '/BaseModel.php';

class BankingDetails extends BaseModel {
    protected $table = 'banking_details';
    
    /**
     * Get banking details (single record)
     */
    public function get() {
        $stmt = $this->db->query("SELECT * FROM banking_details LIMIT 1");
        return $stmt->fetch();
    }
    
    /**
     * Update banking details
     */
    public function updateDetails($data) {
        $details = $this->get();
        if ($details) {
            return $this->update($details['id'], $data);
        } else {
            return $this->insert($data);
        }
    }
}
