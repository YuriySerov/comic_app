<?php
class Tag
{
    private $conn;
    private $table_name = "tags";

    public $id;
    public $name;
    public $slug;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function readAll()
    {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY name";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTagsByComic($comic_id)
    {
        $query = "SELECT t.* FROM tags t 
                 JOIN comic_tags ct ON t.id = ct.tag_id 
                 WHERE ct.comic_id = ? 
                 ORDER BY t.name";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $comic_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
