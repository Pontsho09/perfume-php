<?php
/**
 * ContactInfo Model
 */

require_once __DIR__ . '/BaseModel.php';

class ContactInfo extends BaseModel {
    protected $table = 'contact_info';
    
    /**
     * Get contact info (single record)
     */
    public function get() {
        $stmt = $this->db->query("SELECT * FROM contact_info LIMIT 1");
        return $stmt->fetch();
    }
    
    /**
     * Update contact info
     */
    public function updateInfo($data) {
        $info = $this->get();
        if ($info) {
            return $this->update($info['id'], $data);
        } else {
            return $this->insert($data);
        }
    }
}
