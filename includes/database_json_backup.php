<?php

// Simple file-based database simulation for demo purposes
// In production, use MySQL/PostgreSQL with PDO

class SimpleDB {
    private $dataDir;
    
    public function __construct($dataDir = 'data/') {
        $this->dataDir = $dataDir;
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0755, true);
        }
    }
    
    private function getFilePath($table) {
        return $this->dataDir . $table . '.json';
    }
    
    public function select($table, $conditions = []) {
        $filePath = $this->getFilePath($table);
        if (!file_exists($filePath)) {
            return [];
        }
        
        $data = json_decode(file_get_contents($filePath), true) ?: [];
        
        if (empty($conditions)) {
            return $data;
        }
        
        return array_filter($data, function($row) use ($conditions) {
            foreach ($conditions as $key => $value) {
                if (!isset($row[$key]) || $row[$key] != $value) {
                    return false;
                }
            }
            return true;
        });
    }
    
    public function insert($table, $data) {
        $filePath = $this->getFilePath($table);
        $existingData = [];
        
        if (file_exists($filePath)) {
            $existingData = json_decode(file_get_contents($filePath), true) ?: [];
        }
        
        // Generate ID if not provided
        if (!isset($data['id'])) {
            $data['id'] = uniqid();
        }
        
        $data['created_at'] = date('Y-m-d H:i:s');
        $existingData[] = $data;
        
        file_put_contents($filePath, json_encode($existingData, JSON_PRETTY_PRINT));
        return $data['id'];
    }
    
    public function update($table, $id, $data) {
        $filePath = $this->getFilePath($table);
        if (!file_exists($filePath)) {
            return false;
        }
        
        $existingData = json_decode(file_get_contents($filePath), true) ?: [];
        
        foreach ($existingData as &$row) {
            if ($row['id'] == $id) {
                $row = array_merge($row, $data);
                $row['updated_at'] = date('Y-m-d H:i:s');
                break;
            }
        }
        
        file_put_contents($filePath, json_encode($existingData, JSON_PRETTY_PRINT));
        return true;
    }
    
    public function delete($table, $id) {
        $filePath = $this->getFilePath($table);
        if (!file_exists($filePath)) {
            return false;
        }
        
        $existingData = json_decode(file_get_contents($filePath), true) ?: [];
        $existingData = array_filter($existingData, function($row) use ($id) {
            return $row['id'] != $id;
        });
        
        file_put_contents($filePath, json_encode(array_values($existingData), JSON_PRETTY_PRINT));
        return true;
    }
}

// Initialize database instance
$db = new SimpleDB();

// Seed initial data if tables don't exist
function seedInitialData() {
    global $db;
    
    // Check if requests table exists and has data
    $requests = $db->select('requests');
    if (empty($requests)) {
        // Seed sample requests
        $sampleRequests = [
            [
                'id' => 'REQ-001',
                'user_id' => '1',
                'item_name' => 'Laptop Dell Inspiron',
                'description' => 'Laptop untuk development dengan RAM 16GB, SSD 512GB',
                'quantity' => 1,
                'estimated_price' => 'Rp 8.500.000',
                'status' => 'pending',
                'urgency' => 'high',
                'department' => 'IT',
                'justification' => 'Diperlukan untuk development aplikasi baru',
                'specification_image' => '',
                'preference_link' => 'https://www.dell.com/id-id/shop/laptop-dell/inspiron-15-3000/spd/inspiron-15-3511-laptop',
                'created_at' => '2024-01-15 10:00:00'
            ],
            [
                'id' => 'REQ-002',
                'user_id' => '1',
                'item_name' => 'Mouse Wireless Logitech',
                'description' => 'Mouse wireless untuk keperluan kantor',
                'quantity' => 1,
                'estimated_price' => 'Rp 250.000',
                'status' => 'approved',
                'urgency' => 'medium',
                'department' => 'IT',
                'justification' => 'Mouse lama sudah rusak',
                'specification_image' => '',
                'preference_link' => 'https://www.logitech.com/id-id/products/mice/mx-master-3s.html',
                'created_at' => '2024-01-14 09:30:00'
            ],
            [
                'id' => 'REQ-003',
                'user_id' => '1',
                'item_name' => 'Keyboard Mechanical',
                'description' => 'Keyboard mechanical untuk programming',
                'quantity' => 1,
                'estimated_price' => 'Rp 1.200.000',
                'status' => 'rejected',
                'urgency' => 'low',
                'department' => 'IT',
                'justification' => 'Untuk meningkatkan produktivitas coding',
                'specification_image' => '',
                'preference_link' => 'https://www.keychron.com/products/keychron-k2-wireless-mechanical-keyboard',
                'rejection_reason' => 'Budget tidak mencukupi untuk item ini',
                'created_at' => '2024-01-13 14:15:00'
            ]
        ];
        
        foreach ($sampleRequests as $request) {
            $db->insert('requests', $request);
        }
    }
    
    // Seed purchase orders
    $purchaseOrders = $db->select('purchase_orders');
    if (empty($purchaseOrders)) {
        $samplePOs = [
            [
                'id' => 'PO-001',
                'request_id' => 'REQ-002',
                'supplier_name' => 'PT Maju Jaya',
                'items' => 'Mouse Wireless Logitech',
                'amount' => 'Rp 250.000',
                'status' => 'approved',
                'delivery_date' => '2024-01-20',
                'created_at' => '2024-01-16 11:00:00'
            ],
            [
                'id' => 'PO-002',
                'request_id' => 'REQ-001',
                'supplier_name' => 'CV Berkah',
                'items' => 'Laptop Dell Inspiron',
                'amount' => 'Rp 8.500.000',
                'status' => 'pending',
                'delivery_date' => '2024-01-25',
                'created_at' => '2024-01-17 09:15:00'
            ]
        ];
        
        foreach ($samplePOs as $po) {
            $db->insert('purchase_orders', $po);
        }
    }
}

// Initialize data
seedInitialData();
?>
