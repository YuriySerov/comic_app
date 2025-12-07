<?php
class Bookmark
{
    private $conn;
    private $table_name = "bookmarks";

    public $id;
    public $user_id;
    public $comic_id;
    public $chapter_id;
    public $page_number;
    public $created_at;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function addBookmark()
    {
        $this->removeBookmark();

        $query = "INSERT INTO " . $this->table_name . " 
                SET user_id=:user_id, comic_id=:comic_id, 
                    chapter_id=:chapter_id, page_number=:page_number";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":comic_id", $this->comic_id);
        $stmt->bindParam(":chapter_id", $this->chapter_id);
        $stmt->bindParam(":page_number", $this->page_number);

        return $stmt->execute();
    }

    public function removeBookmark()
    {
        $query = "DELETE FROM " . $this->table_name . " 
                WHERE user_id=:user_id AND comic_id=:comic_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":comic_id", $this->comic_id);

        return $stmt->execute();
    }

    public function checkBookmark()
    {
        $query = "SELECT id FROM " . $this->table_name . " 
                WHERE user_id=:user_id AND comic_id=:comic_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":comic_id", $this->comic_id);

        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function getUserBookmarks($user_id)
    {
        $query = "SELECT b.*, c.title as comic_title, c.cover_image, 
                         ch.title as chapter_title, ch.chapter_number,
                         com.title as comic_title
                  FROM " . $this->table_name . " b
                  LEFT JOIN comics c ON b.comic_id = c.id
                  LEFT JOIN chapters ch ON b.chapter_id = ch.id
                  LEFT JOIN comics com ON b.comic_id = com.id
                  WHERE b.user_id = ? 
                  ORDER BY b.created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $user_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBookmarkPosition($user_id, $comic_id)
    {
        $query = "SELECT b.*, ch.title as chapter_title, ch.chapter_number,
                         c.title as comic_title
                  FROM " . $this->table_name . " b
                  LEFT JOIN chapters ch ON b.chapter_id = ch.id
                  LEFT JOIN comics c ON b.comic_id = c.id
                  WHERE b.user_id = ? AND b.comic_id = ? 
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $user_id);
        $stmt->bindParam(2, $comic_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
