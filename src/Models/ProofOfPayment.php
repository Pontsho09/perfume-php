<?php
/**
 * ProofOfPayment Model
 */

require_once __DIR__ . '/BaseModel.php';

class ProofOfPayment extends BaseModel {
    protected $table = 'proof_of_payments';
    
    /**
     * Get proofs for order
     */
    public function getOrderProofs($orderId, $userId = null) {
        if ($userId) {
            return $this->where(['order_id = ? AND user_id = ?'], [$orderId, $userId], 'uploaded_at DESC');
        }
        return $this->where(['order_id = ?'], [$orderId], 'uploaded_at DESC');
    }
    
    /**
     * Create proof of payment
     */
    public function createProof($orderId, $userId, $proofImage = null, $proofDocument = null) {
        $data = [
            'order_id' => $orderId,
            'user_id' => $userId,
            'status' => 'pending'
        ];
        
        if ($proofImage) {
            $data['proof_image'] = $proofImage;
        }
        if ($proofDocument) {
            $data['proof_document'] = $proofDocument;
        }
        
        return $this->insert($data);
    }
    
    /**
     * Update proof status
     */
    public function updateStatus($proofId, $status, $notes = null) {
        $data = ['status' => $status];
        if ($notes !== null) {
            $data['notes'] = $notes;
        }
        return $this->update($proofId, $data);
    }
    
    /**
     * Get pending proofs
     */
    public function getPending() {
        return $this->where(['status = ?'], ['pending'], 'uploaded_at DESC');
    }
}
