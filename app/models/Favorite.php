<?php
class Favorite
{
    private $conn;
    private $table_name = "favorites";

    public $id;
    public $user_id;
    public $comic_id;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function checkFavorite()
    {
        $query = "SELECT id FROM " . $this->table_name . " 
                WHERE user_id = ? AND comic_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->bindParam(2, $this->comic_id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return true;
        }
        return false;
    }

    public function addFavorite()
    {
        $query = "INSERT INTO " . $this->table_name . " 
                SET user_id=:user_id, comic_id=:comic_id";

        $stmt = $this->conn->prepare($query);

        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $this->comic_id = htmlspecialchars(strip_tags($this->comic_id));

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":comic_id", $this->comic_id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function removeFavorite()
    {
        $query = "DELETE FROM " . $this->table_name . " 
                WHERE user_id = ? AND comic_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->bindParam(2, $this->comic_id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function getUserFavorites($user_id)
    {
        $query = "SELECT f.*, c.title, c.cover_image, c.description, u.username as author_name 
                FROM " . $this->table_name . " f 
                LEFT JOIN comics c ON f.comic_id = c.id 
                LEFT JOIN users u ON c.author_id = u.id 
                WHERE f.user_id = ? 
                ORDER BY f.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $user_id);
        $stmt->execute();

        return $stmt;
    }
}
