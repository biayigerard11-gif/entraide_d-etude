<?php
$host     = 'localhost';
$dbname   = 'entraide_lmd';
$username = 'root';
$password = '';

$dsn = 'mysql:host=' . $host . ';dbname=' . $dbname . ';charset=utf8';

$options = array(
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
);

try {
    $pdo = new PDO($dsn, $username, $password, $options);
    // Décommenter la ligne ci-dessous uniquement pour tester connexion.php seul :
    // echo 'connexion réussie';
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données : ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
?>

