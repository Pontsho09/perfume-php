<?php
/**
 * Base Model Class
 */

class BaseModel {
    protected $db;
    protected $table;
    protected $primaryKey = 'id';
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Get all records
     */
 public function all($orderBy = null) {
           $sql = "SELECT * FROM {$this->table}";
           if ($orderBy) {
               // Simple validation to prevent SQL injection
               $allowedColumns = ['id', 'name', 'brand', 'price', 'category_id', 'created_at'];
               $orderParts = explode(',', $orderBy);
               $validatedParts = [];
               foreach ($orderParts as $part) {
                   $part = trim($part);
                  if (in_array($part, $allowedColumns)) {
                      $validatedParts[] = $part;
                  }
              }
              if (!empty($validatedParts)) {
                  $sql .= " ORDER BY " . implode(', ', $validatedParts);
              }
          }
          $stmt = $this->db->query($sql);
          return $stmt->fetchAll();
      }
    
    /**
     * Find record by ID
     */
    public function find($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    /**
     * Find record by column
     */
    public function findBy($column, $value) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE $column = ? LIMIT 1");
        $stmt->execute([$value]);
        return $stmt->fetch();
    }
    
    /**
     * Get records by condition
     */
    public function where($conditions, $params = [], $orderBy = null) {
        $sql = "SELECT * FROM {$this->table} WHERE " . implode(' AND ', $conditions);
        if ($orderBy) {
            $sql .= " ORDER BY $orderBy";
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Insert new record
     */
    public function insert($data) {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $sql = "INSERT INTO {$this->table} ($columns) VALUES ($placeholders)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);
        
        return $this->db->lastInsertId();
    }
    
    /**
     * Update record
     */
    public function update($id, $data) {
        $set = [];
        foreach (array_keys($data) as $column) {
            $set[] = "$column = :$column";
        }
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $set) . " WHERE {$this->primaryKey} = :id";
        $data['id'] = $id;
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }
    
    /**
     * Delete record
     */
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Count records
     */
    public function count($conditions = null, $params = []) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        if ($conditions) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return (int)$result['count'];
    }
    
    /**
     * Get or create record
     */
    public function firstOrCreate($conditions, $defaults = []) {
        $record = $this->where(array_keys($conditions), array_values($conditions));
        if ($record) {
            return $record[0];
        }
        
        $data = array_merge($conditions, $defaults);
        $id = $this->insert($data);
        return $this->find($id);
    }
}
