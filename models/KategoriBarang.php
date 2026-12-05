<?php
class KategoriBarang {
    private $conn;
    private $table_name = "kategori_barang";

    public $id;
    public $nama_kategori;
    public $kode_prefix;
    public $deskripsi;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $has_prefix = $this->hasKodePrefixColumn();

        if ($has_prefix) {
            $query = "INSERT INTO " . $this->table_name . "
                      SET nama_kategori=:nama_kategori, kode_prefix=:kode_prefix, deskripsi=:deskripsi";
        } else {
            $query = "INSERT INTO " . $this->table_name . "
                      SET nama_kategori=:nama_kategori, deskripsi=:deskripsi";
        }

        $stmt = $this->conn->prepare($query);

        $this->nama_kategori = htmlspecialchars(strip_tags($this->nama_kategori));
        $this->deskripsi = htmlspecialchars(strip_tags($this->deskripsi));

        $stmt->bindParam(':nama_kategori', $this->nama_kategori);
        $stmt->bindParam(':deskripsi', $this->deskripsi);

        if ($has_prefix) {
            $this->kode_prefix = !empty($this->kode_prefix) ? strtoupper(htmlspecialchars(strip_tags($this->kode_prefix))) : null;
            $stmt->bindParam(':kode_prefix', $this->kode_prefix);
        }

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function readAll() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY nama_kategori";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt;
    }

    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->nama_kategori = $row['nama_kategori'];
            $this->kode_prefix = $row['kode_prefix'] ?? null;
            $this->deskripsi = $row['deskripsi'];
            return true;
        }
        return false;
    }

    public function update() {
        $has_prefix = $this->hasKodePrefixColumn();

        if ($has_prefix) {
            $query = "UPDATE " . $this->table_name . "
                      SET nama_kategori=:nama_kategori, kode_prefix=:kode_prefix, deskripsi=:deskripsi
                      WHERE id=:id";
        } else {
            $query = "UPDATE " . $this->table_name . "
                      SET nama_kategori=:nama_kategori, deskripsi=:deskripsi
                      WHERE id=:id";
        }

        $stmt = $this->conn->prepare($query);

        $this->nama_kategori = htmlspecialchars(strip_tags($this->nama_kategori));
        $this->deskripsi = htmlspecialchars(strip_tags($this->deskripsi));
        $this->id = htmlspecialchars(strip_tags($this->id));

        $stmt->bindParam(':nama_kategori', $this->nama_kategori);
        $stmt->bindParam(':deskripsi', $this->deskripsi);
        $stmt->bindParam(':id', $this->id);

        if ($has_prefix) {
            $this->kode_prefix = !empty($this->kode_prefix) ? strtoupper(htmlspecialchars(strip_tags($this->kode_prefix))) : null;
            $stmt->bindParam(':kode_prefix', $this->kode_prefix);
        }

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    private function hasKodePrefixColumn() {
        $stmt = $this->conn->query("SHOW COLUMNS FROM " . $this->table_name . " LIKE 'kode_prefix'");
        return $stmt->rowCount() > 0;
    }

    public static function derivePrefix($nama_kategori) {
        $nama = strtoupper(trim($nama_kategori));

        $words = preg_split('/[^A-Z0-9]+/', $nama, -1, PREG_SPLIT_NO_EMPTY);

        if (count($words) >= 2) {
            $prefix = '';
            foreach ($words as $word) {
                $prefix .= $word[0];
                if (strlen($prefix) >= 3) {
                    break;
                }
            }
            return $prefix;
        }

        $single = $words[0] ?? '';
        return substr($single, 0, 2);
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $this->id = htmlspecialchars(strip_tags($this->id));
        $stmt->bindParam(':id', $this->id);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>
