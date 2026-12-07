<?php
declare(strict_types=1);
require_once __DIR__ . "/../database/crud.php";
require_once __DIR__ . "/PhotoSanitizer.php";
require_once __DIR__ . "/../config/ContentModules.php";
final class Media
{
    public function __construct(private PDO $db) {}
    public static function directory(): string
    {
        $config = require __DIR__ . "/../paths.config.php";
        return rtrim($config["public_directory"], "/") . "/uploads";
    }
    public function decode(array $row): array
    {
        foreach (
            ["id", "size_bytes", "width", "height", "uploaded_by"]
            as $key
        ) {
            $row[$key] = (int) $row[$key];
        }
        $row["url"] = "/uploads/" . $row["filename"];
        $stmt = $this->db->prepare(
            "SELECT content_kind,content_id FROM content_media WHERE media_id=?",
        );
        $stmt->execute([$row["id"]]);
        $row["used_by"] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $row;
    }
    public function find(int $id): ?array
    {
        $row = readRecord(
            $this->db,
            "media",
            [
                "id",
                "filename",
                "original_name",
                "mime_type",
                "size_bytes",
                "width",
                "height",
                "title",
                "alt_text",
                "caption",
                "uploaded_by",
                "created_at",
            ],
            ["id" => $id],
        );
        return $row ? $this->decode($row) : null;
    }
    public function paginate(
        int $page,
        string $search,
        bool $unused = false,
    ): array {
        $where =
            "(title LIKE ? OR original_name LIKE ?)" .
            ($unused
                ? " AND NOT EXISTS (SELECT 1 FROM content_media WHERE content_media.media_id = media.id)"
                : "");
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM media WHERE {$where}");
        $stmt->execute(["%" . $search . "%", "%" . $search . "%"]);
        $total = (int) $stmt->fetchColumn();
        $pages = max(1, (int) ceil($total / 24));
        $page = min($page, $pages);
        $offset = ($page - 1) * 24;
        $stmt = $this->db->prepare(
            "SELECT * FROM media WHERE {$where} ORDER BY id DESC LIMIT 24 OFFSET {$offset}",
        );
        $stmt->execute(["%" . $search . "%", "%" . $search . "%"]);
        return [
            "data" => array_map(
                $this->decode(...),
                $stmt->fetchAll(PDO::FETCH_ASSOC),
            ),
            "pagination" => [
                "page" => $page,
                "pages" => $pages,
                "total" => $total,
                "perPage" => 24,
            ],
        ];
    }
    public function upload(array $file, array $info, int $actor): array
    {
        $filename = bin2hex(random_bytes(16)) . "." . $info["extension"];
        $bytes = PhotoSanitizer::clean($file["tmp_name"], $info);
        [$width, $height] = getimagesizefromstring($bytes);
        $this->db->beginTransaction();
        try {
            $name = substr(
                basename(str_replace("\\", "/", $file["name"])),
                0,
                250,
            );
            $name = preg_match("//u", $name)
                ? $name
                : "image." . $info["extension"];
            createRecord($this->db, "media", [
                "filename" => $filename,
                "original_name" => $name,
                "mime_type" => $info["mime"],
                "size_bytes" => strlen($bytes),
                "width" => $width,
                "height" => $height,
                "title" =>
                    substr(
                        preg_replace(
                            "/[^a-zA-Z0-9 ._-]/",
                            "",
                            pathinfo($name, PATHINFO_FILENAME),
                        ),
                        0,
                        180,
                    ) ?:
                    "Image",
                "alt_text" => "",
                "caption" => "",
                "uploaded_by" => $actor,
                "created_at" => gmdate("Y-m-d H:i:s"),
            ]);
            $stmt = $this->db->prepare("SELECT id FROM media WHERE filename=?");
            $stmt->execute([$filename]);
            $id = (int) $stmt->fetchColumn();
            $insert = $this->db->prepare('INSERT INTO media_chunks(media_id,part,data) VALUES (?,?,?)');
            foreach (str_split($bytes, 32768) as $part => $chunk) {
                $insert->execute([$id, $part, base64_encode($chunk)]);
            }
            $item = $this->find($id);
            $this->db->commit();
            return $item;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    public function isPublished(int $id): bool
    {
        $parts = [];
        $params = [];
        foreach (array_keys(ContentModules::all()) as $kind) {
            $table = crudIdentifier($this->db, $kind);
            $parts[] = "SELECT 1 FROM content_media m JOIN $table c ON c.id=m.content_id
                WHERE m.media_id=? AND m.content_kind=? AND c.status IN ('published','scheduled') AND c.publish_at<=?";
            array_push($params, $id, $kind, gmdate('Y-m-d H:i:s'));
        }
        $stmt = $this->db->prepare(implode(' UNION ALL ', $parts) . ' LIMIT 1');
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function serve(string $filename): void
    {
        header('Cache-Control: private, no-store');
        header('Vary: Cookie');
        header('X-Content-Type-Options: nosniff');
        if (!preg_match('#^[a-f0-9]{32}\.(jpg|png|gif|webp)$#D', $filename)) {
            http_response_code(404);
            return;
        }
        $stmt = $this->db->prepare('SELECT m.id,m.mime_type FROM media m JOIN media_chunks b ON b.media_id=m.id AND b.part=0 WHERE m.filename=?');
        $stmt->execute([$filename]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || (!$this->isPublished((int) $row['id']) &&
            !in_array(currentUser()['role'] ?? null, ['Admin','Manager'], true))) {
            http_response_code(404);
            return;
        }
        header('Content-Type: ' . $row['mime_type']);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') return;
        $chunks = $this->db->prepare('SELECT data FROM media_chunks WHERE media_id=? ORDER BY part');
        $chunks->execute([$row['id']]);
        while (($chunk = $chunks->fetchColumn()) !== false) echo base64_decode($chunk, true);
    }

    public function update(int $id, array $data): ?array
    {
        if (!$this->find($id)) {
            return null;
        }
        updateRecords($this->db, "media", $data, ["id" => $id]);
        return $this->find($id);
    }
    public function delete(array $ids): void
    {
        $moved = [];
        $this->db->beginTransaction();
        try {
            $this->db->exec("UPDATE content_lock SET id=id WHERE id=1");
            foreach ($ids as $id) {
                $media = $this->find($id);
                if (!$media) {
                    throw new OutOfBoundsException("Media not found.");
                }
                if ($media["used_by"]) {
                    throw new InvalidArgumentException(
                        "An image is in use. Remove it from its content before deleting.",
                    );
                }
            }
            foreach ($ids as $id) {
                $media = $this->find($id);
                $path = self::directory() . "/" . $media["filename"];
                $trash = __DIR__ . "/../storage/" . bin2hex(random_bytes(16));
                if (is_file($path)) {
                    if (!rename($path, $trash)) {
                        throw new RuntimeException(
                            "Could not remove image file.",
                        );
                    }
                    $moved[] = [$path, $trash];
                }
                deleteRecords($this->db, "media_chunks", ["media_id" => $id]);
                deleteRecords($this->db, "media", ["id" => $id]);
            }
            $this->db->commit();
            foreach ($moved as [$path, $trash]) {
                if (!unlink($trash)) {
                    error_log("Could not purge quarantined media file.");
                }
            }
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            foreach ($moved as [$path, $trash]) {
                if (is_file($trash)) {
                    rename($trash, $path);
                }
            }
            throw $e;
        }
    }
}
