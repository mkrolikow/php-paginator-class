<?php
declare(strict_types=1);

require __DIR__ . '/Paginator.php';

$pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// 1) policz rekordy (dla danego filtra!)
$search = trim($_GET['q'] ?? '');

$countSql = "SELECT COUNT(*) FROM users WHERE (:q = '' OR name LIKE :likeq)";
$stmt = $pdo->prepare($countSql);
$stmt->execute([
    ':q'     => $search,
    ':likeq' => "%{$search}%",
]);
$total = (int)$stmt->fetchColumn();

// 2) paginator
$page = (int)($_GET['page'] ?? 1);
$perPage = 20;

$p = new Paginator(totalItems: $total, currentPage: $page, perPage: $perPage);

// 3) pobierz stronę danych
$listSql = "
    SELECT id, name, email
    FROM users
    WHERE (:q = '' OR name LIKE :likeq)
    ORDER BY id DESC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($listSql);
$stmt->bindValue(':q', $search, PDO::PARAM_STR);
$stmt->bindValue(':likeq', "%{$search}%", PDO::PARAM_STR);
$stmt->bindValue(':limit', $p->limit(), PDO::PARAM_INT);
$stmt->bindValue(':offset', $p->offset, PDO::PARAM_INT);
$stmt->execute();

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4) render
$baseUrl = '/users.php';
echo $p->render($baseUrl, $_GET, radius: 2);
