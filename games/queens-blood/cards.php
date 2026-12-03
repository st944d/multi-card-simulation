
<?php
require_once __DIR__ . "/../../includes/auth-check.php";
require_once __DIR__ . "/../../config/database.php";

$gameSlug = "queens-blood";

$stmt = $pdo->prepare("
    SELECT
        c.id,
        c.card_name,
        c.description,
        c.image_path,
        c.power,
        c.pawns_cost
    FROM cards c
    JOIN games g ON c.game_id = g.id
    WHERE g.game_slug = ?
    ORDER BY c.id ASC
");

$stmt->execute([$gameSlug]);
$cards = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Card Collection - Queen's Blood</title>

    <style>
    .card-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
        gap: 20px;
    }

    .card {
        border: 1px solid #ccc;
        border-radius: 8px;
        padding: 12px;
    }

    .card img {
        width: 100%;
        height: 180px;
        object-fit: contain;
    }

    .no-image {
        height: 180px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #eee;
        font-size: 12px;
    }
</style>
</head>
<body>

    <h1>Queen's Blood - Card Collection</h1>

    <p>
        <a href="index.php">Kembali ke Queen's Blood</a>
    </p>

    <p>Total kartu: <?= count($cards) ?></p>

    <div class="card-container">
        <?php foreach ($cards as $card): ?>
            <div class="card">
                <?php if (!empty($card["image_path"])): ?>
                    <img
                        src="../../<?= htmlspecialchars($card["image_path"]) ?>"
                        alt="<?= htmlspecialchars($card["card_name"]) ?>"
                        width="150"
                    >
                <?php else: ?>
                    <div class="no-image">Gambar belum tersedia</div>
                <?php endif; ?>

                <h3><?= htmlspecialchars($card["card_name"]) ?></h3>

                <p>
                    Power: <?= (int) $card["power"] ?>
                </p>

                <p>
                    Pawns Cost: <?= (int) $card["pawns_cost"] ?>
                </p>

                <p>
                    <?= htmlspecialchars($card["description"] ?? "Belum ada deskripsi.") ?>
                </p>
            </div>
        <?php endforeach; ?>
    </div>

</body>
</html>
