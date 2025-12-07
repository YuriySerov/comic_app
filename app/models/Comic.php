<?php
class Comic
{
    private $conn;
    private $table_name = "comics";

    public $id;
    public $title;
    public $description;
    public $author_id;
    public $author_name;
    public $cover_image;
    public $status;
    public $created_at;
    public $updated_at;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function create()
    {
        $query = "INSERT INTO " . $this->table_name . " 
                SET title=:title, description=:description, author_id=:author_id, 
                    cover_image=:cover_image, status=:status";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->status = 'draft';

        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":author_id", $this->author_id);
        $stmt->bindParam(":cover_image", $this->cover_image);
        $stmt->bindParam(":status", $this->status);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function readAll($from_record_num = 0, $records_per_page = 10)
    {
        $query = "SELECT c.*, u.username as author_name 
                FROM " . $this->table_name . " c 
                LEFT JOIN users u ON c.author_id = u.id 
                WHERE c.status = 'published' 
                ORDER BY c.created_at DESC 
                LIMIT ?, ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $from_record_num, PDO::PARAM_INT);
        $stmt->bindParam(2, $records_per_page, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt;
    }

    public function countAll()
    {
        $query = "SELECT COUNT(*) as total_rows FROM " . $this->table_name . " WHERE status = 'published'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total_rows'];
    }

    public function readOne()
    {
        $query = "SELECT c.*, u.username as author_name 
                FROM " . $this->table_name . " c 
                LEFT JOIN users u ON c.author_id = u.id 
                WHERE c.id = ? AND c.status = 'published' 
                LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->title = $row['title'];
            $this->description = $row['description'];
            $this->author_id = $row['author_id'];
            $this->author_name = $row['author_name'];
            $this->cover_image = $row['cover_image'];
            $this->created_at = $row['created_at'];
        }

        return $row ? $row : false;
    }


    public function addTag($comic_id, $tag_id)
    {
        $query = "INSERT INTO comic_tags (comic_id, tag_id) VALUES (?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $comic_id);
        $stmt->bindParam(2, $tag_id);
        return $stmt->execute();
    }

    public function getComicWithTags($comic_id)
    {
        $query = "SELECT c.*, GROUP_CONCAT(t.name) as tag_names 
              FROM comics c 
              LEFT JOIN comic_tags ct ON c.id = ct.comic_id 
              LEFT JOIN tags t ON ct.tag_id = t.id 
              WHERE c.id = ? 
              GROUP BY c.id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $comic_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getComicsByAuthor($author_id)
    {
        $query = "SELECT * FROM " . $this->table_name . " 
              WHERE author_id = ? 
              ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $author_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTotalCount()
    {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    public function getRecentComics($limit = 5)
    {
        $query = "SELECT c.*, u.username as author_name 
              FROM " . $this->table_name . " c 
              LEFT JOIN users u ON c.author_id = u.id 
              ORDER BY c.created_at DESC 
              LIMIT ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllComics()
    {
        $query = "SELECT c.*, u.username as author_name 
              FROM " . $this->table_name . " c 
              LEFT JOIN users u ON c.author_id = u.id 
              ORDER BY c.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function readAllWithFilters($from_record_num = 0, $records_per_page = 10, $search = '', $tag_id = '')
    {
        try {
            $query = "SELECT c.*, u.username as author_name, GROUP_CONCAT(t.name) as tag_names
                 FROM " . $this->table_name . " c 
                 LEFT JOIN users u ON c.author_id = u.id 
                 LEFT JOIN comic_tags ct ON c.id = ct.comic_id 
                 LEFT JOIN tags t ON ct.tag_id = t.id 
                 WHERE c.status = 'published' ";

            $params = [];
            $types = [];

            if (!empty($search)) {
                $query .= "AND (c.title LIKE ? OR c.description LIKE ?) ";
                $search_term = "%$search%";
                $params[] = $search_term;
                $params[] = $search_term;
                $types[] = 's';
                $types[] = 's';
            }

            if (!empty($tag_id)) {
                $query .= "AND ct.tag_id = ? ";
                $params[] = $tag_id;
                $types[] = 'i';
            }

            $query .= "GROUP BY c.id 
                  ORDER BY c.created_at DESC 
                  LIMIT ?, ?";

            $stmt = $this->conn->prepare($query);

            $param_index = 1;
            foreach ($params as $index => $param) {
                $type = $types[$index] ?? 's';
                if ($type === 'i') {
                    $stmt->bindValue($param_index, (int)$param, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($param_index, $param, PDO::PARAM_STR);
                }
                $param_index++;
            }

            $stmt->bindValue($param_index, (int)$from_record_num, PDO::PARAM_INT);
            $param_index++;
            $stmt->bindValue($param_index, (int)$records_per_page, PDO::PARAM_INT);

            $stmt->execute();

            return $stmt;
        } catch (Exception $e) {
            error_log("Comic readAllWithFilters error: " . $e->getMessage());
            return false;
        }
    }

    public function countAllWithFilters($search = '', $tag_id = '')
    {
        try {
            $query = "SELECT COUNT(DISTINCT c.id) as total_rows 
                 FROM " . $this->table_name . " c 
                 LEFT JOIN comic_tags ct ON c.id = ct.comic_id 
                 WHERE c.status = 'published' ";

            $params = [];
            $types = [];

            if (!empty($search)) {
                $query .= "AND (c.title LIKE ? OR c.description LIKE ?) ";
                $search_term = "%$search%";
                $params[] = $search_term;
                $params[] = $search_term;
                $types[] = 's';
                $types[] = 's';
            }

            if (!empty($tag_id)) {
                $query .= "AND ct.tag_id = ? ";
                $params[] = $tag_id;
                $types[] = 'i';
            }

            $stmt = $this->conn->prepare($query);

            foreach ($params as $index => $param) {
                $type = $types[$index] ?? 's';
                if ($type === 'i') {
                    $stmt->bindValue($index + 1, (int)$param, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($index + 1, $param, PDO::PARAM_STR);
                }
            }

            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row['total_rows'] ?? 0;
        } catch (Exception $e) {
            error_log("Comic countAllWithFilters error: " . $e->getMessage());
            return 0;
        }
    }

    public function updateStatus($status)
    {
        try {
            $query = "UPDATE " . $this->table_name . " 
                 SET status = :status, updated_at = NOW() 
                 WHERE id = :id";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":status", $status);
            $stmt->bindParam(":id", $this->id);

            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Comic updateStatus error: " . $e->getMessage());
            return false;
        }
    }

    public function update()
    {
        try {
            $query = "UPDATE " . $this->table_name . " 
                 SET title = :title, description = :description, 
                     cover_image = :cover_image, updated_at = NOW() 
                 WHERE id = :id";

            $stmt = $this->conn->prepare($query);

            $this->title = htmlspecialchars(strip_tags($this->title));
            $this->description = htmlspecialchars(strip_tags($this->description));

            $stmt->bindParam(":title", $this->title);
            $stmt->bindParam(":description", $this->description);
            $stmt->bindParam(":cover_image", $this->cover_image);
            $stmt->bindParam(":id", $this->id);

            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Comic update error: " . $e->getMessage());
            return false;
        }
    }

    public function readOneForAuthor()
    {
        $query = "SELECT c.*, u.username as author_name 
            FROM " . $this->table_name . " c 
            LEFT JOIN users u ON c.author_id = u.id 
            WHERE c.id = ? 
            LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->title = $row['title'];
            $this->description = $row['description'];
            $this->author_id = $row['author_id'];
            $this->author_name = $row['author_name'];
            $this->cover_image = $row['cover_image'];
            $this->status = $row['status'];
            $this->created_at = $row['created_at'];
        }

        return $row ? $row : false;
    }

    public function delete($comic_id = null)
    {
        try {
            $id_to_delete = $comic_id ?? $this->id;

            if (!$id_to_delete) {
                throw new Exception("ID комикса не указан");
            }

            $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id_to_delete);

            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Comic delete error: " . $e->getMessage());
            return false;
        }
    }
}
