<?php
class Chapter
{
    private $conn;
    private $table_name = "chapters";

    public $id;
    public $comic_id;
    public $title;
    public $chapter_number;
    public $created_at;
    public $updated_at;
    public $comic_title;
    public $page_count;
    public $author_id;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function create()
    {
        $query = "INSERT INTO " . $this->table_name . " 
                SET comic_id=:comic_id, title=:title, chapter_number=:chapter_number";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));

        $stmt->bindParam(":comic_id", $this->comic_id);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":chapter_number", $this->chapter_number);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function getLastInsertId()
    {
        return $this->conn->lastInsertId();
    }

    public function readByComic($comic_id)
    {
        $query = "SELECT c.*, 
                 (SELECT COUNT(*) FROM comic_pages WHERE chapter_id = c.id) as page_count
                 FROM " . $this->table_name . " c 
                 WHERE c.comic_id = ? 
                 ORDER BY c.chapter_number ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $comic_id);
        $stmt->execute();

        return $stmt;
    }

    public function readOne()
    {
        $query = "SELECT c.*, com.title as comic_title, com.author_id,
                 (SELECT COUNT(*) FROM comic_pages WHERE chapter_id = c.id) as page_count
                 FROM " . $this->table_name . " c 
                 LEFT JOIN comics com ON c.comic_id = com.id
                 WHERE c.id = ? 
                 LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->title = $row['title'];
            $this->comic_id = $row['comic_id'];
            $this->chapter_number = $row['chapter_number'];
            $this->comic_title = $row['comic_title'];
            $this->author_id = $row['author_id'];
            $this->page_count = $row['page_count'];
        }

        return $row ? $row : false;
    }

    public function getNextChapterNumber($comic_id)
    {
        $query = "SELECT MAX(chapter_number) as max_chapter FROM " . $this->table_name . " 
                 WHERE comic_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $comic_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['max_chapter'] ? $row['max_chapter'] + 1 : 1;
    }
}
