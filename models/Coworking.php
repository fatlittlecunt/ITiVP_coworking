<?php
class Coworking {
    private $conn;
    private $table_name = "coworkings";
    
    public $id;
    public $name;
    public $address;
    public $description;
    public $total_seats;
    public $available_seats;
    public $price_per_hour;
    public $admin_id;
    public $rows_count;
    public $cols;
    public $created_at;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  (name, address, description, rows_count, cols, total_seats, available_seats, price_per_hour, admin_id) 
                  VALUES (:name, :address, :description, :rows_count, :cols, :total_seats, :available_seats, :price_per_hour, :admin_id)";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":address", $this->address);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":rows_count", $this->rows_count);
        $stmt->bindParam(":cols", $this->cols);
        $stmt->bindParam(":total_seats", $this->total_seats);
        $stmt->bindParam(":available_seats", $this->available_seats);
        $stmt->bindParam(":price_per_hour", $this->price_per_hour);
        $stmt->bindParam(":admin_id", $this->admin_id);
        
        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }
    
    public function readAll($search = '') {
        $query = "SELECT * FROM " . $this->table_name;
        if (!empty($search)) {
            $query .= " WHERE name LIKE :search OR address LIKE :search OR description LIKE :search";
        }
        $query .= " ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        if (!empty($search)) {
            $searchParam = "%{$search}%";
            $stmt->bindParam(":search", $searchParam);
        }
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function readOne($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->name = $row['name'];
            $this->address = $row['address'];
            $this->description = $row['description'];
            $this->rows_count = $row['rows_count'];
            $this->cols = $row['cols'];
            $this->total_seats = $row['total_seats'];
            $this->available_seats = $row['available_seats'];
            $this->price_per_hour = $row['price_per_hour'];
            $this->admin_id = $row['admin_id'];
            $this->created_at = $row['created_at'];
            return true;
        }
        return false;
    }
    
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET name = :name, address = :address, description = :description, 
                      rows_count = :rows_count, cols = :cols,
                      total_seats = :total_seats, available_seats = :available_seats, 
                      price_per_hour = :price_per_hour 
                  WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":address", $this->address);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":rows_count", $this->rows_count);
        $stmt->bindParam(":cols", $this->cols);
        $stmt->bindParam(":total_seats", $this->total_seats);
        $stmt->bindParam(":available_seats", $this->available_seats);
        $stmt->bindParam(":price_per_hour", $this->price_per_hour);
        $stmt->bindParam(":id", $this->id);
        
        return $stmt->execute();
    }
    
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        return $stmt->execute();
    }
}
?>

