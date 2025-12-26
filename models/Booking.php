<?php
class Booking {
    private $conn;
    private $table_name = "bookings";
    
    public $id;
    public $user_id;
    public $coworking_id;
    public $start_time;
    public $end_time;
    public $seat_row;
    public $seat_col;
    public $total_price;
    public $status;
    public $created_at;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  (user_id, coworking_id, start_time, end_time, seat_row, seat_col, total_price, status) 
                  VALUES (:user_id, :coworking_id, :start_time, :end_time, :seat_row, :seat_col, :total_price, :status)";
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":coworking_id", $this->coworking_id);
        $stmt->bindParam(":start_time", $this->start_time);
        $stmt->bindParam(":end_time", $this->end_time);
        $stmt->bindParam(":seat_row", $this->seat_row);
        $stmt->bindParam(":seat_col", $this->seat_col);
        $stmt->bindParam(":total_price", $this->total_price);
        $stmt->bindParam(":status", $this->status);
        
        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }
    
    public function readByUser($user_id) {
        $query = "SELECT b.*, c.name as coworking_name, c.address as coworking_address 
                  FROM " . $this->table_name . " b
                  JOIN coworkings c ON b.coworking_id = c.id
                  WHERE b.user_id = :user_id 
                  ORDER BY b.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Получить занятые места (ряд/столбец) для коворкинга на заданный интервал
    public function getBookedSeats($coworking_id, $start_time, $end_time) {
        $query = "SELECT seat_row, seat_col FROM " . $this->table_name . " 
                  WHERE coworking_id = :coworking_id 
                  AND status = 'confirmed'
                  AND ((start_time <= :start_time AND end_time > :start_time) 
                       OR (start_time < :end_time AND end_time >= :end_time)
                       OR (start_time >= :start_time AND end_time <= :end_time))";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":coworking_id", $coworking_id);
        $stmt->bindParam(":start_time", $start_time);
        $stmt->bindParam(":end_time", $end_time);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        foreach ($rows as $row) {
            $result[] = $row['seat_row'] . '_' . $row['seat_col'];
        }
        return $result;
    }
    
    public function readAll() {
        $query = "SELECT b.*, c.name as coworking_name, u.name as user_name, u.email as user_email 
                  FROM " . $this->table_name . " b
                  JOIN coworkings c ON b.coworking_id = c.id
                  JOIN users u ON b.user_id = u.id
                  ORDER BY b.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function cancel() {
        $query = "UPDATE " . $this->table_name . " SET status = 'cancelled' WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        return $stmt->execute();
    }
}
?>

