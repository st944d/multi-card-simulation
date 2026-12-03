
<?php
require_once __DIR__ . "/../../../includes/auth-check.php";
require_once __DIR__ . "/../../../config/database.php";

$userId = (int) $_SESSION["user_id"];

// Validasi ID deck
$deckId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$deckId || $deckId <= 0) {
    die("ID deck tidak valid.");
}

// Ambil game Queen's Blood
$stmt = $pdo->prepare("
    SELECT id
    FROM games
    WHERE game_slug = ?
");
$stmt->execute(["queens-blood"]);
$game = $stmt->fetch(PDO::FETCH_ASSOC);

// Ambil pola lokasi pawn setiap kartu
$stmt = $pdo->prepare("
    SELECT
        card_id,
        row_offset,
        column_offset
    FROM card_pawn_positions
    ORDER BY position_order ASC
");

$stmt->execute();
$pawnRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pawnPositions = [];

foreach ($pawnRows as $pawn) {
    $cardId = (int) $pawn["card_id"];

    $pawnPositions[$cardId][] = [
        "row" => (int) $pawn["row_offset"],
        "column" => (int) $pawn["column_offset"]
    ];
}

if (!$game) {
    die("Game Queen's Blood tidak ditemukan.");
}

$gameId = (int) $game["id"];

// Ambil deck milik pengguna
$stmt = $pdo->prepare("
    SELECT id, deck_name, deck_description
    FROM decks
    WHERE id = ? AND user_id = ? AND game_id = ?
");
$stmt->execute([$deckId, $userId, $gameId]);
$deck = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$deck) {
    die("Deck tidak ditemukan atau kamu tidak memiliki akses.");
}

// CSRF Token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Normalisasi lokasi gambar
function getCardImageUrl($path)
{
    $path = str_replace("\\", "/", trim($path ?? ""));

    $position = strpos($path, "assets/");

    if ($position !== false) {
        $path = substr($path, $position);
    }

    return "/multi-card-simulation/" . ltrim($path, "/");
}

// Ambil semua kartu Queen's Blood
$stmt = $pdo->prepare("
    SELECT
        id,
        card_name,
        description,
        image_path,
        power,
        pawns_cost
    FROM cards
    WHERE game_id = ?
    ORDER BY card_name ASC
");
$stmt->execute([$gameId]);
$cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil kartu yang sudah ada dalam deck
$stmt = $pdo->prepare("
    SELECT card_id, COUNT(*) AS quantity
    FROM deck_cards
    WHERE deck_id = ?
    GROUP BY card_id
");
$stmt->execute([$deckId]);

$existingQuantities = [];

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $existingQuantities[(int) $row["card_id"]] = (int) $row["quantity"];
}

$deckName = $deck["deck_name"];
$deckDescription = $deck["deck_description"] ?? "";

$quantities = $existingQuantities;
$errors = [];

// Proses update deck
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $deckName = trim($_POST["deck_name"] ?? "");
    $deckDescription = trim($_POST["deck_description"] ?? "");
    $quantities = $_POST["quantities"] ?? [];

    if (!is_array($quantities)) {
        $quantities = [];
        $errors[] = "Data kartu tidak valid.";
    }

    // Validasi CSRF
    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {
        $errors[] = "Permintaan tidak valid. Silakan coba lagi.";
    }

    // Validasi nama deck
    if ($deckName === "") {
        $errors[] = "Nama deck wajib diisi.";
    } elseif (mb_strlen($deckName) > 100) {
        $errors[] = "Nama deck maksimal 100 karakter.";
    }

    $selectedCards = [];
    $totalCards = 0;

    foreach ($cards as $card) {

        $cardId = (int) $card["id"];
        $quantity = $quantities[$cardId] ?? "0";

        if (
            !is_scalar($quantity) ||
            !ctype_digit((string) $quantity)
        ) {
            $errors[] = "Jumlah kartu tidak valid.";
            break;
        }

        $quantity = (int) $quantity;

        if ($quantity < 0 || $quantity > 2) {
            $errors[] = "Maksimal 2 salinan untuk setiap kartu.";
            break;
        }

        if ($quantity > 0) {
            $selectedCards[] = [
                "id" => $cardId,
                "quantity" => $quantity
            ];

            $totalCards += $quantity;
        }
    }

    if ($totalCards > 15) {
        $errors[] = "Jumlah kartu dalam deck maksimal 15.";
    }

    // Simpan perubahan
    if (empty($errors)) {

        try {
            $pdo->beginTransaction();

            // Update informasi deck
            $stmt = $pdo->prepare("
                UPDATE decks
                SET deck_name = ?,
                    deck_description = ?,
                    updated_at = NOW()
                WHERE id = ? AND user_id = ? AND game_id = ?
            ");

            $stmt->execute([
                $deckName,
                $deckDescription !== "" ? $deckDescription : null,
                $deckId,
                $userId,
                $gameId
            ]);

            // Hapus susunan kartu sebelumnya
            $stmt = $pdo->prepare("
                DELETE FROM deck_cards
                WHERE deck_id = ?
            ");
            $stmt->execute([$deckId]);

            // Masukkan susunan kartu terbaru
            $stmt = $pdo->prepare("
                INSERT INTO deck_cards
                    (deck_id, card_id, card_position)
                VALUES (?, ?, ?)
            ");

            $position = 1;

            foreach ($selectedCards as $selected) {

                for ($i = 0; $i < $selected["quantity"]; $i++) {

                    $stmt->execute([
                        $deckId,
                        $selected["id"],
                        $position
                    ]);

                    $position++;
                }
            }

            $pdo->commit();

            header("Location: index.php?status=updated");
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = "Gagal memperbarui deck. Silakan coba lagi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Deck - Queen's Blood</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            background: #10141c;
            color: #f1f3f5;
            font-family: Arial, sans-serif;
        }

        main {
            max-width: 1200px;
            margin: auto;
        }

        header {
            max-width: 1200px;
            margin: 0 auto 30px;
        }

        a {
            color: #78b7ff;
            text-decoration: none;
        }

        h1, h2 {
            margin-top: 0;
        }

        .section {
            margin-bottom: 30px;
            padding: 22px;
            background: #1b2230;
            border: 1px solid #303a4d;
            border-radius: 12px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input[type="text"],
        textarea {
            width: 100%;
            padding: 12px;
            background: #10141c;
            color: white;
            border: 1px solid #46536a;
            border-radius: 7px;
            font: inherit;
        }

        textarea {
            resize: vertical;
        }

        .deck-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .deck-counter {
            font-size: 18px;
            font-weight: bold;
            color: #75c7ff;
        }

        .card-container {
            display: grid;
            grid-template-columns: repeat(
                auto-fill,
                minmax(155px, 1fr)
            );
            gap: 16px;
        }

        .card-item {
            min-width: 0;
            padding: 10px;
            background: #252e3e;
            border: 1px solid #3a465b;
            border-radius: 10px;
            text-align: center;
        }

        .card-image {
            width: 100%;
            aspect-ratio: 3 / 4;
            object-fit: contain;
            background: #111722;
            border-radius: 6px;
        }

        .card-name {
            margin: 10px 0 6px;
            font-size: 14px;
            font-weight: bold;
        }

        .card-stats {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin: 8px 0;
            font-size: 12px;
            color: #c4d0df;
        }

        .pawn-pattern {
            display: grid;
            grid-template-columns: repeat(5, 16px);
            grid-template-rows: repeat(5, 16px);
            gap: 3px;
            justify-content: center;
            margin: 10px auto;
        }

        .pawn-cell {
            width: 16px;
            height: 16px;
            background: #111722;
            border: 1px solid #46536a;
            border-radius: 3px;
        }

        .pawn-cell.active {
            background: #75baff;
            border-color: #75baff;
        }

        .pawn-cell.origin {
            background: #e5b94b;
            border-color: #e5b94b;
        }

        .card-description {
            min-height: 34px;
            margin: 8px 0;
            font-size: 11px;
            color: #aebbd0;
        }

        .card-choice {
            width: 100%;
            padding: 0;
            color: inherit;
            font: inherit;
            text-align: center;
            cursor: pointer;
            border: 2px solid transparent;
            border-radius: 10px;
            background: transparent;
            position: relative;
        }

        .card-choice:hover {
            border-color: #75baff;
            background: #303e53;
        }

        .card-choice:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .card-count-badge {
            position: absolute;
            top: 8px;
            right: 8px;
            padding: 5px 9px;
            background: #2376c9;
            color: white;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .empty-deck {
            padding: 30px 15px;
            color: #9eacc0;
            text-align: center;
            border: 2px dashed #46536a;
            border-radius: 10px;
        }

        .selected-card {
            position: relative;
        }

        .quantity-controls {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 12px;
            margin-top: 12px;
        }

        .quantity-controls button {
            width: 30px;
            height: 30px;
            border: 0;
            border-radius: 6px;
            background: #3b4a60;
            color: white;
            font-size: 18px;
            cursor: pointer;
        }

        .quantity-controls button:hover {
            background: #52749e;
        }

        .quantity-controls button:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        .quantity-value {
            min-width: 20px;
            font-weight: bold;
        }

        .submit-button {
            width: 100%;
            padding: 14px;
            background: #2376c9;
            color: white;
            border: 0;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .submit-button:hover {
            background: #328be3;
        }

        .error-message {
            padding: 12px;
            margin-bottom: 12px;
            background: #51272d;
            color: #ffb9b9;
            border-radius: 7px;
        }

        .section-description {
            color: #aebbd0;
            font-size: 13px;
            margin-top: -8px;
            margin-bottom: 20px;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .cancel-button {
            padding: 14px 20px;
            border: 1px solid #46536a;
            border-radius: 8px;
            color: white;
        }

        @media (max-width: 600px) {
            body {
                padding: 14px;
            }

            .section {
                padding: 15px;
            }

            .card-container {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .form-actions {
                flex-direction: column;
            }

            .form-actions > * {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>Edit Deck</h1>
    <a href="index.php">← Kembali ke Deck Management</a>
</header>

<main>

    <?php foreach ($errors as $error): ?>
        <div class="error-message">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endforeach; ?>

    <form method="POST" id="deckForm">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
        >

        <!-- INFORMASI DECK -->
        <section class="section">

            <h2>Deck Information</h2>

            <div class="form-group">
                <label for="deck_name">Nama Deck</label>

                <input
                    type="text"
                    id="deck_name"
                    name="deck_name"
                    maxlength="100"
                    value="<?= htmlspecialchars($deckName) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="deck_description">
                    Deskripsi Deck (Opsional)
                </label>

                <textarea
                    id="deck_description"
                    name="deck_description"
                    rows="3"
                    placeholder="Tuliskan deskripsi deck..."
                ><?= htmlspecialchars($deckDescription) ?></textarea>
            </div>

        </section>

        <!-- KARTU YANG DIPILIH -->
        <section class="section">

            <div class="deck-info">

                <h2>My Deck</h2>

                <div class="deck-counter">
                    <span id="totalCards">0</span> / 15 Cards
                </div>

            </div>

            <p class="section-description">
                Kartu yang sudah tersimpan akan muncul di sini.
                Klik minus untuk mengurangi kartu.
            </p>

            <div
                id="selectedCards"
                class="card-container"
            >
                <div class="empty-deck">
                    Belum ada kartu yang dipilih.
                </div>
            </div>

        </section>

        <!-- KOLEKSI KARTU -->
        <section class="section">

            <h2>Card Collection</h2>

            <p class="section-description">
                Klik kartu untuk menambahkannya ke deck.
                Setiap kartu maksimal 2 salinan.
            </p>

            <div class="card-container">

                <?php foreach ($cards as $card): ?>

                    <?php
                        $cardId = (int) $card["id"];
                        $quantity = (int) (
                            $quantities[$cardId] ?? 0
                        );

                        $imageUrl = getCardImageUrl(
                            $card["image_path"]
                        );
                    ?>

                    <div class="card-item">

                        <button
                            type="button"
                            class="card-choice"
                            data-card-id="<?= $cardId ?>"
                        >

                            <?php if (!empty($card["image_path"])): ?>

                                <img
                                    src="<?= htmlspecialchars($imageUrl) ?>"
                                    alt="<?= htmlspecialchars($card["card_name"]) ?>"
                                    class="card-image"
                                    onerror="this.style.display='none';"
                                >

                            <?php else: ?>

                                <div
                                    class="card-image"
                                    style="display:flex;align-items:center;justify-content:center;"
                                >
                                    No Image
                                </div>

                            <?php endif; ?>

                            <span class="card-count-badge">
                                <?= $quantity ?>/2
                            </span>

                            <h3 class="card-name">
                                <?= htmlspecialchars($card["card_name"]) ?>
                            </h3>

                            <div class="card-stats">
                                <span>
                                    Power: <?= (int) $card["power"] ?>
                                </span>

                                <span>
                                    Pawn: <?= (int) $card["pawns_cost"] ?>
                                </span>
                            </div>

                            <?php
                            $cardPawnPositions = $pawnPositions[$cardId] ?? [];
                            ?>

                            <div class="pawn-pattern">
                                <?php for ($row = -2; $row <= 2; $row++): ?>
                                    <?php for ($column = -2; $column <= 2; $column++): ?>

                                        <?php
                                        $isActive = false;

                                        foreach ($cardPawnPositions as $position) {
                                            if (
                                                $position["row"] === $row &&
                                                $position["column"] === $column
                                            ) {
                                                $isActive = true;
                                                break;
                                            }
                                        }

                                        $class = "pawn-cell";

                                        if ($row === 0 && $column === 0) {
                                            $class .= " origin";
                                        } elseif ($isActive) {
                                            $class .= " active";
                                        }
                                        ?>

                                        <span class="<?= $class ?>"></span>

                                    <?php endfor; ?>
                                <?php endfor; ?>
                            </div>

                            <p class="card-description">
                                <?= htmlspecialchars(
                                    $card["description"] ?? ""
                                ) ?>
                            </p>

                        </button>

                    </div>

                    <input
                        type="hidden"
                        class="quantity-input"
                        name="quantities[<?= $cardId ?>]"
                        id="quantity_<?= $cardId ?>"
                        value="<?= $quantity ?>"
                    >

                <?php endforeach; ?>

            </div>

        </section>

        <div class="form-actions">

            <a href="index.php" class="cancel-button">
                Cancel
            </a>

            <button type="submit" class="submit-button">
                Save Changes
            </button>

        </div>

    </form>

</main>

<script>
const MAX_CARDS = 15;
const MAX_COPIES = 2;

const quantityInputs = document.querySelectorAll(".quantity-input");
const cardChoices = document.querySelectorAll(".card-choice");

const selectedContainer = document.getElementById("selectedCards");
const totalDisplay = document.getElementById("totalCards");

const cards = {};

// Simpan informasi kartu
cardChoices.forEach(button => {

    const cardId = button.dataset.cardId;
    const cardItem = button.closest(".card-item");

    const image = cardItem.querySelector(".card-image");
    const name = cardItem.querySelector(".card-name");
    const stats = cardItem.querySelector(".card-stats");

    cards[cardId] = {
        id: cardId,
        name: name.textContent.trim(),
        image: image?.tagName === "IMG" ? image.getAttribute("src") : "",
        power: stats.children[0].textContent.trim(),
        pawn: stats.children[1].textContent.trim(),
        pawnPattern: cardItem.querySelector(".pawn-pattern")?.cloneNode(true)
    };

});

// Ambil jumlah kartu
function getQuantity(cardId) {

    const input = document.getElementById(
        "quantity_" + cardId
    );

    return Number(input.value);
}

// Hitung total kartu
function getTotalCards() {

    let total = 0;

    quantityInputs.forEach(input => {
        total += Number(input.value);
    });

    return total;
}

// Ubah jumlah kartu
function changeQuantity(cardId, amount) {

    const input = document.getElementById(
        "quantity_" + cardId
    );

    const current = Number(input.value);
    const total = getTotalCards();

    const next = current + amount;

    if (next < 0 || next > MAX_COPIES) {
        return;
    }

    if (amount > 0 && total >= MAX_CARDS) {
        alert("Deck sudah mencapai batas 15 kartu.");
        return;
    }

    input.value = next;

    renderDeck();
}

// Tampilkan kartu yang dipilih
function renderDeck() {

    selectedContainer.innerHTML = "";

    const total = getTotalCards();

    totalDisplay.textContent = total;

    const selected = [];

    quantityInputs.forEach(input => {

        const quantity = Number(input.value);

        if (quantity > 0) {

            const cardId = input.id.replace("quantity_", "");

            selected.push({
                id: cardId,
                quantity: quantity
            });

        }

    });

    if (selected.length === 0) {

        const empty = document.createElement("div");

        empty.className = "empty-deck";
        empty.textContent = "Belum ada kartu yang dipilih.";

        selectedContainer.appendChild(empty);

    }

    selected.forEach(selectedCard => {

        const card = cards[selectedCard.id];

        const item = document.createElement("div");
        item.className = "card-item selected-card";

        if (card.image) {

            const image = document.createElement("img");

            image.src = card.image;
            image.alt = card.name;
            image.className = "card-image";

            item.appendChild(image);

        } else {

            const placeholder = document.createElement("div");

            placeholder.className = "card-image";
            placeholder.textContent = "No Image";

            placeholder.style.display = "flex";
            placeholder.style.alignItems = "center";
            placeholder.style.justifyContent = "center";

            item.appendChild(placeholder);

        }

        const name = document.createElement("h3");

        name.className = "card-name";
        name.textContent = card.name;

        item.appendChild(name);

        const stats = document.createElement("div");

        stats.className = "card-stats";
        stats.textContent = card.power + " | " + card.pawn;

        item.appendChild(stats);
        if (card.pawnPattern) {
            item.appendChild(card.pawnPattern.cloneNode(true));
        }

        const controls = document.createElement("div");

        controls.className = "quantity-controls";

        const minus = document.createElement("button");

        minus.type = "button";
        minus.textContent = "−";
        minus.setAttribute("aria-label", "Kurangi " + card.name);

        minus.addEventListener("click", () => {
            changeQuantity(selectedCard.id, -1);
        });

        const quantity = document.createElement("span");

        quantity.className = "quantity-value";
        quantity.textContent = "× " + selectedCard.quantity;

        const plus = document.createElement("button");

        plus.type = "button";
        plus.textContent = "+";
        plus.setAttribute("aria-label", "Tambah " + card.name);

        plus.disabled = (
            selectedCard.quantity >= MAX_COPIES ||
            total >= MAX_CARDS
        );

        plus.addEventListener("click", () => {
            changeQuantity(selectedCard.id, 1);
        });

        controls.appendChild(minus);
        controls.appendChild(quantity);
        controls.appendChild(plus);

        item.appendChild(controls);

        selectedContainer.appendChild(item);

    });

    // Perbarui jumlah di Card Collection
    cardChoices.forEach(button => {

        const cardId = button.dataset.cardId;
        const quantity = getQuantity(cardId);

        const badge = button.querySelector(".card-count-badge");

        badge.textContent = quantity + "/2";

        button.disabled = (
            quantity >= MAX_COPIES ||
            total >= MAX_CARDS
        );

    });

}

// Klik kartu di Card Collection
cardChoices.forEach(button => {

    button.addEventListener("click", () => {

        const cardId = button.dataset.cardId;

        changeQuantity(cardId, 1);

    });

});

// Tampilkan kondisi awal dari database
renderDeck();
</script>

</body>
</html>
