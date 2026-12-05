<?php
session_start();
require_once __DIR__ . '/../config/authorization.php';
require_role(2);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/shoe_image_upload.php';

function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

$shoeVariantId = (int)($_POST['shoe_variant_id'] ?? $_GET['shoe_variant_id'] ?? 0);
$message = '';
$savedImagePath = null;

if ($shoeVariantId < 1) {
    header("Location: /two-step/staff/staff_inventory.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transactionStarted = false;

    try {
        $conn->begin_transaction();
        $transactionStarted = true;

        $oldStmt = $conn->prepare(
            "SELECT image_path
             FROM shoe_variant
             WHERE shoe_variant_id = ? AND shoe_id = ?"
        );
        $oldStmt->bind_param("ii", $shoeVariantId, $_POST['shoe_id']);
        $oldStmt->execute();
        $oldResult = $oldStmt->get_result()->fetch_assoc();
        $oldStmt->close();
        if (!$oldResult) {
            throw new RuntimeException('The selected shoe variant could not be found.');
        }
        $oldImagePath = $oldResult['image_path'];
        $imagePath = $oldImagePath;

        $shoeStmt = $conn->prepare(
            "UPDATE shoe
             SET brand_id = ?, shoe_name = ?, gender_target_id = ?
             WHERE shoe_id = ?"
        );
        $shoeStmt->bind_param(
            "isii",
            $_POST['brand_id'],
            $_POST['shoe_name'],
            $_POST['gender_target_id'],
            $_POST['shoe_id']
        );
        $shoeStmt->execute();

        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $nameStmt = $conn->prepare(
                'SELECT b.brand_name, s.shoe_name, c.color_name
                 FROM shoe AS s
                 JOIN brand AS b ON b.brand_id = s.brand_id
                 JOIN color AS c ON c.color_id = ?
                 WHERE s.shoe_id = ?'
            );
            $nameStmt->bind_param('ii', $_POST['color_id'], $_POST['shoe_id']);
            $nameStmt->execute();
            $imageNames = $nameStmt->get_result()->fetch_assoc();
            $nameStmt->close();
            if (!$imageNames) {
                throw new RuntimeException('Could not determine the shoe image filename.');
            }

            $imagePath = upload_shoe_image(
                $_FILES['image'],
                $imageNames['brand_name'],
                $imageNames['shoe_name'],
                $imageNames['color_name']
            );
            $savedImagePath = __DIR__ . '/../' . $imagePath;
        }

        $variantStmt = $conn->prepare(
            "UPDATE shoe_variant
             SET shoe_price = ?, size_id = ?, color_id = ?, quantity = ?, status_id = ?, image_path = ?
             WHERE shoe_variant_id = ? AND shoe_id = ?"
        );
        $variantStmt->bind_param(
            "diiiisii",
            $_POST['shoe_price'],
            $_POST['size_id'],
            $_POST['color_id'],
            $_POST['quantity'],
            $_POST['status_id'],
            $imagePath,
            $shoeVariantId,
            $_POST['shoe_id']
        );
        $variantStmt->execute();

        $deleteOldImage = false;
        if (
            $imagePath !== $oldImagePath &&
            $oldImagePath !== null &&
            $oldImagePath !== 'images/logo.png' &&
            str_starts_with($oldImagePath, 'images/')
        ) {
            $referenceStmt = $conn->prepare(
                'SELECT COUNT(*) AS image_references FROM shoe_variant WHERE image_path = ?'
            );
            $referenceStmt->bind_param('s', $oldImagePath);
            $referenceStmt->execute();
            $referenceCount = (int)$referenceStmt->get_result()->fetch_assoc()['image_references'];
            $referenceStmt->close();
            $deleteOldImage = $referenceCount === 0;
        }

        $conn->commit();

        if ($deleteOldImage) {
            $oldTarget = __DIR__ . '/../' . $oldImagePath;
            if (is_file($oldTarget)) {
                unlink($oldTarget);
            }
        }

        header("Location: /two-step/staff/staff_inventory.php?updated=1");
        exit;
    } catch (RuntimeException $ex) {
        if ($transactionStarted) {
            $conn->rollback();
        }
        if ($savedImagePath !== null && is_file($savedImagePath)) {
            unlink($savedImagePath);
        }
        $message = $ex->getMessage();
    } catch (mysqli_sql_exception $ex) {
        if ($transactionStarted) {
            $conn->rollback();
        }
        if ($savedImagePath !== null && is_file($savedImagePath)) {
            unlink($savedImagePath);
        }
        $message = 'Could not save the shoe details.';
    }
}

$sql = "SELECT
            sv.shoe_variant_id,
            sv.shoe_id,
            sv.size_id,
            sv.color_id,
            sv.quantity,
            sv.status_id,
            sv.shoe_price,
            sv.image_path,
            s.brand_id,
            s.shoe_name,
            s.gender_target_id
        FROM shoe_variant AS sv
        JOIN shoe AS s ON s.shoe_id = sv.shoe_id
        WHERE sv.shoe_variant_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $shoeVariantId);
$stmt->execute();
$shoe = $stmt->get_result()->fetch_assoc();

if (!$shoe) {
    header("Location: /two-step/staff/staff_inventory.php");
    exit;
}

function options($conn, $table, $idColumn, $labelColumn) {
    $allowedTables = [
        'brand' => ['id' => 'brand_id', 'label' => 'brand_name'],
        'gender_target' => ['id' => 'gender_target_id', 'label' => 'gender'],
        'size' => ['id' => 'size_id', 'label' => 'size_uk'],
        'color' => ['id' => 'color_id', 'label' => 'color_name'],
        'status' => ['id' => 'status_id', 'label' => 'status'],
    ];

    if (!isset($allowedTables[$table]) || $allowedTables[$table]['id'] !== $idColumn || $allowedTables[$table]['label'] !== $labelColumn) {
        return [];
    }

    $result = $conn->query("SELECT `$idColumn`, `$labelColumn` FROM `$table` ORDER BY `$labelColumn` ASC");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

$brands = options($conn, 'brand', 'brand_id', 'brand_name');
$genders = options($conn, 'gender_target', 'gender_target_id', 'gender');
$sizes = options($conn, 'size', 'size_id', 'size_uk');
$colors = options($conn, 'color', 'color_id', 'color_name');
$statuses = array_values(array_filter(
    options($conn, 'status', 'status_id', 'status'),
    static fn(array $status): bool => in_array(
        $status['status'],
        ['In Stock', 'Out of Stock', 'Discontinued'],
        true
    )
));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Shoe Inventory</title>
    <base href="/two-step/">
    <link rel="icon" type="image/png" href="images/logo.png">
    <link rel="stylesheet" href="staff/staff_inventory.css?v=2">
    <link rel="stylesheet" href="site-nav.css">
</head>
<body>
    <header>
        <div class="logo-container">
            <img src="images/logo.png" alt="2 Step Sneakers" class="logo">
        </div>
        <nav>
            <a href="customer/account.php"><strong>My Account</strong></a> |
            <a href="staff/staff_dashboard.php"><strong>Dashboard</strong></a> |
            <a href="staff/staff_orders.php"><strong>Orders</strong></a> |
            <a href="staff/staff_inventory.php"><strong>Inventory</strong></a> |
            <a href="auth/logout.php"><strong>Log Out</strong></a>
        </nav>
    </header>
    <main>
        <div class="panel inventory-panel manage-panel">
            <h2>Manage Shoe</h2>

            <?php if ($message): ?>
                <div class="notice"><?= e($message) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="manage-form">
                <input type="hidden" name="shoe_variant_id" value="<?= (int)$shoeVariantId ?>">
                <input type="hidden" name="shoe_id" value="<?= (int)$shoe['shoe_id'] ?>">

                <label for="brand_id">Brand</label>
                <select id="brand_id" name="brand_id" required>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?= (int)$brand['brand_id'] ?>" <?= (int)$brand['brand_id'] === (int)$shoe['brand_id'] ? 'selected' : '' ?>>
                            <?= e($brand['brand_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="shoe_name">Shoe Name</label>
                <input id="shoe_name" type="text" name="shoe_name" value="<?= e($shoe['shoe_name']) ?>" required>

                <label for="gender_target_id">Gender Target</label>
                <select id="gender_target_id" name="gender_target_id" required>
                    <?php foreach ($genders as $gender): ?>
                        <option value="<?= (int)$gender['gender_target_id'] ?>" <?= (int)$gender['gender_target_id'] === (int)$shoe['gender_target_id'] ? 'selected' : '' ?>>
                            <?= e($gender['gender']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="size_id">Size (UK)</label>
                <select id="size_id" name="size_id" required>
                    <?php foreach ($sizes as $size): ?>
                        <option value="<?= (int)$size['size_id'] ?>" <?= (int)$size['size_id'] === (int)$shoe['size_id'] ? 'selected' : '' ?>>
                            UK <?= e($size['size_uk']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="color_id">Color</label>
                <select id="color_id" name="color_id" required>
                    <?php foreach ($colors as $color): ?>
                        <option value="<?= (int)$color['color_id'] ?>" <?= (int)$color['color_id'] === (int)$shoe['color_id'] ? 'selected' : '' ?>>
                            <?= e($color['color_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="shoe_price">Variant Price (RM)</label>
                <input id="shoe_price" type="number" name="shoe_price" value="<?= e($shoe['shoe_price']) ?>" step="0.01" min="0" required>

                <label for="quantity">Quantity</label>
                <input id="quantity" type="number" name="quantity" value="<?= (int)$shoe['quantity'] ?>" min="0" required>

                <label for="status_id">Status</label>
                <select id="status_id" name="status_id" required>
                    <?php foreach ($statuses as $status): ?>
                        <option value="<?= (int)$status['status_id'] ?>" <?= (int)$status['status_id'] === (int)$shoe['status_id'] ? 'selected' : '' ?>>
                            <?= e($status['status']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="image">Replace Variant Image</label>
                <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
                <?php if (!empty($shoe['image_path'])): ?>
                    <img class="current-shoe-image" src="<?= e($shoe['image_path']) ?>" alt="<?= e($shoe['shoe_name']) ?>">
                <?php endif; ?>

                <div class="form-actions">
                    <button type="submit" class="save-btn">Save Changes</button>
                    <a href="staff/staff_inventory.php" class="cancel-btn">Cancel</a>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
