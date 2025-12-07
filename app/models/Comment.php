<?php
class Comment
{
    private $conn;
    private $table_name = "comments";

    public $id;
    public $user_id;
    public $comic_id;
    public $parent_id;
    public $depth;
    public $content;
    public $created_at;
    public $username;
    public $avatar;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function create()
    {
        $query = "INSERT INTO " . $this->table_name . " 
                SET user_id=:user_id, comic_id=:comic_id, parent_id=:parent_id, 
                    depth=:depth, content=:content";

        $stmt = $this->conn->prepare($query);

        $this->content = htmlspecialchars(strip_tags($this->content));

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":comic_id", $this->comic_id);
        $stmt->bindParam(":parent_id", $this->parent_id);
        $stmt->bindParam(":depth", $this->depth);
        $stmt->bindParam(":content", $this->content);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function readByComic($comic_id)
    {
        $query = "SELECT c.*, u.username, u.avatar 
                FROM " . $this->table_name . " c 
                LEFT JOIN users u ON c.user_id = u.id 
                WHERE c.comic_id = ? 
                ORDER BY c.created_at ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $comic_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buildCommentTree($comments, $parent_id = null, $depth = 0)
    {
        $branch = [];
        foreach ($comments as $comment) {
            if ($comment['parent_id'] == $parent_id) {
                $children = $this->buildCommentTree($comments, $comment['id'], $depth + 1);
                if ($children) {
                    $comment['children'] = $children;
                }
                $branch[] = $comment;
            }
        }
        return $branch;
    }

    public function getCommentCount($comic_id)
    {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " WHERE comic_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $comic_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total_rows'];
    }

    public function getTotalCount()
    {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }


    public function delete($comment_id = null)
    {
        try {
            $id_to_delete = $comment_id ?? $this->id;

            if (!$id_to_delete) {
                throw new Exception("ID комментария не указан");
            }

            $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id_to_delete);

            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Comment delete error: " . $e->getMessage());
            return false;
        }
    }
    public function getAllComments()
    {
        $query = "SELECT c.*, u.username, com.title as comic_title 
             FROM " . $this->table_name . " c 
             LEFT JOIN users u ON c.user_id = u.id 
             LEFT JOIN comics com ON c.comic_id = com.id 
             ORDER BY c.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateComment()
    {
        $query = "UPDATE " . $this->table_name . " 
             SET content = :content 
             WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":id", $this->id);

        return $stmt->execute();
    }

    public function deleteComment()
    {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        return $stmt->execute();
    }
}
