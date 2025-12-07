<?php
class ComicPage
{
    private $conn;
    private $table_name = "comic_pages";

    public $id;
    public $chapter_id;
    public $page_number;
    public $image_url;
    public $content;
    public $elements;
    public $created_at;
    public $comic_id;
    public $chapter_title;
    public $comic_title;
    public $author_id;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function create()
    {
        $query = "INSERT INTO " . $this->table_name . " 
                SET chapter_id=:chapter_id, page_number=:page_number, 
                    image_url=:image_url, content=:content, elements=:elements";

        $stmt = $this->conn->prepare($query);

        $this->content = htmlspecialchars(strip_tags($this->content));

        $stmt->bindParam(":chapter_id", $this->chapter_id);
        $stmt->bindParam(":page_number", $this->page_number);
        $stmt->bindParam(":image_url", $this->image_url);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":elements", $this->elements);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function readByChapter($chapter_id)
    {
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE chapter_id = ? 
                 ORDER BY page_number ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $chapter_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function readOne()
    {
        $query = "SELECT cp.*, c.comic_id, c.title as chapter_title, 
                         com.title as comic_title, com.author_id
                  FROM " . $this->table_name . " cp
                  LEFT JOIN chapters c ON cp.chapter_id = c.id
                  LEFT JOIN comics com ON c.comic_id = com.id
                  WHERE cp.id = ? 
                  LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->chapter_id = $row['chapter_id'];
            $this->page_number = $row['page_number'];
            $this->image_url = $row['image_url'];
            $this->content = $row['content'];
            $this->elements = $row['elements'];
            $this->comic_id = $row['comic_id'];
            $this->comic_title = $row['comic_title'];
            $this->chapter_title = $row['chapter_title'];
            $this->author_id = $row['author_id'];
        }

        return $row ? $row : false;
    }

    public function getNextPageNumber($chapter_id)
    {
        $query = "SELECT MAX(page_number) as max_page FROM " . $this->table_name . " 
                 WHERE chapter_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $chapter_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['max_page'] ? $row['max_page'] + 1 : 1;
    }

    public function update()
    {
        $query = "UPDATE " . $this->table_name . " 
                 SET image_url=:image_url, content=:content, elements=:elements 
                 WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $this->content = htmlspecialchars(strip_tags($this->content));

        $stmt->bindParam(":image_url", $this->image_url);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":elements", $this->elements);
        $stmt->bindParam(":id", $this->id);

        return $stmt->execute();
    }

    public function updateElements()
    {
        $query = "UPDATE " . $this->table_name . " 
                 SET elements=:elements 
                 WHERE id=:id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":elements", $this->elements);
        $stmt->bindParam(":id", $this->id);

        return $stmt->execute();
    }

    public function delete()
    {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        return $stmt->execute();
    }

    public function getAdjacentPages($chapter_id, $current_page_number)
    {
        $query = "SELECT id, page_number FROM " . $this->table_name . " 
                 WHERE chapter_id = ? 
                 ORDER BY page_number ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $chapter_id);
        $stmt->execute();

        $pages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $prev_page = null;
        $next_page = null;
        $current_found = false;

        foreach ($pages as $page) {
            if ($current_found) {
                $next_page = $page;
                break;
            }
            if ($page['page_number'] == $current_page_number) {
                $current_found = true;
            } else {
                $prev_page = $page;
            }
        }

        return [
            'prev' => $prev_page,
            'next' => $next_page
        ];
    }

    public function getPageCount($chapter_id)
    {
        $query = "SELECT COUNT(*) as total_pages FROM " . $this->table_name . " 
                 WHERE chapter_id = ?";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $chapter_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total_pages'];
    }

    public function getLastInsertId()
    {
        return $this->conn->lastInsertId();
    }
}
