<?php
// Eén gedeelde databaseverbinding (PDO) voor het hele project.
// Gebruik ENKEL in klassen, nooit rechtstreeks in een pagina:
//
//   $conn = Db::getConnection();
//   $stmt = $conn->prepare('SELECT * FROM customer WHERE id = :id');
//   $stmt->bindValue(':id', $id);
//   $stmt->execute();
//
// Altijd prepared statements met :placeholders → geen SQL-injectie.

class Db
{
    private static ?PDO $conn = null;

    public static function getConnection(): PDO
    {
        if (self::$conn === null) {
            self::$conn = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        }
        return self::$conn;
    }
}
