<?php
class Like
{
    private $conn;
    private $table_name = "likes";

    public $id;
    public $user_id;
    public $comic_id;
    public $created_at;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function addLike()
    {
        $query = "INSERT INTO " . $this->table_name . " 
                SET user_id=:user_id, comic_id=:comic_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":comic_id", $this->comic_id);

        return $stmt->execute();
    }

    public function removeLike()
    {
        $query = "DELETE FROM " . $this->table_name . " 
                WHERE user_id=:user_id AND comic_id=:comic_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":comic_id", $this->comic_id);

        return $stmt->execute();
    }

    public function checkLike()
    {
        $query = "SELECT id FROM " . $this->table_name . " 
                WHERE user_id=:user_id AND comic_id=:comic_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":comic_id", $this->comic_id);

        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function getLikeCount($comic_id)
    {
        $query = "SELECT COUNT(*) as like_count FROM " . $this->table_name . " 
                WHERE comic_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $comic_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['like_count'];
    }

    public function getUserLikes($user_id)
    {
        $query = "SELECT l.*, c.title, c.cover_image, c.description 
                 FROM " . $this->table_name . " l 
                 JOIN comics c ON l.comic_id = c.id 
                 WHERE l.user_id = ? 
                 ORDER BY l.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $user_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
