<?php
/**
 * DeveloperPayment Model
 */

require_once __DIR__ . '/BaseModel.php';

class DeveloperPayment extends BaseModel {
    protected $table = 'developer_payments';
    
    /**
     * Calculate developer's pay (5% of total orders after last payment)
     */
    public function calculatePay() {
        // Get last payment date
        $lastPayment = $this->all('payment_date DESC');
        $lastPaymentDate = $lastPayment ? $lastPayment[0]['payment_date'] : null;
        
        // Valid order statuses for commission
        $validStatuses = ['approved', 'shipped', 'delivered'];
        
        // Calculate total from orders
        $order = new Order();
        $db = getDB();
        
        if ($lastPaymentDate) {
            $stmt = $db->prepare("
                SELECT COALESCE(SUM(total), 0) as total 
                FROM orders 
                WHERE created_at > ? 
                AND status IN ('" . implode("','", $validStatuses) . "')
            ");
            $stmt->execute([$lastPaymentDate]);
        } else {
            $stmt = $db->query("
                SELECT COALESCE(SUM(total), 0) as total 
                FROM orders 
                WHERE status IN ('" . implode("','", $validStatuses) . "')
            ");
        }
        
        $result = $stmt->fetch();
        $totalAmount = (float)$result['total'];
        
        return $totalAmount * DEVELOPER_COMMISSION;
    }
    
    /**
     * Create payment record
     */
    public function createPayment($amount, $reference, $paymentMethod, $proofOfPayment = null, $ordersIncluded = null) {
        return $this->insert([
            'amount' => $amount,
            'reference' => $reference,
            'payment_method' => $paymentMethod,
            'proof_of_payment' => $proofOfPayment,
            'orders_included' => $ordersIncluded,
            'processed' => 0
        ]);
    }
    
    /**
     * Get recent payments
     */
    public function getRecent($limit = 10) {
        return $this->all('payment_date DESC');
    }
}
