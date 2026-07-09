<?php
require_once __DIR__ . '/includes/auth.php';

$id = (int) ($_GET['id'] ?? 0);
$type = trim($_GET['type'] ?? '');

$stmt = $pdo->prepare('SELECT * FROM universities WHERE id = ?');
$stmt->execute([$id]);
$university = $stmt->fetch();

if (!$university) {
    http_response_code(404);
    die('الجامعة مش موجودة');
}

$sql = 'SELECT h.*, u.name AS owner_name FROM housing h
        JOIN users u ON u.id = h.owner_id
        WHERE h.university_id = ? AND h.is_available = 1';
$params = [$id];

if ($type !== '') {
    $sql .= ' AND h.type = ?';
    $params[] = $type;
}
$sql .= ' ORDER BY h.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$housings = $stmt->fetchAll();

$pageTitle = $university['name'];
include __DIR__ . '/includes/header.php';
?>

<div class="p-10">
    <h2 class="text-3xl font-bold mb-2"><?= htmlspecialchars($university['name']) ?></h2>
    <p class="text-gray-500 mb-6"><?= htmlspecialchars($university['city']) ?> — <?= htmlspecialchars($university['governorate']) ?></p>

    <form method="GET" class="mb-6 flex gap-3">
        <input type="hidden" name="id" value="<?= $id ?>">
        <select name="type" class="border p-2 rounded" onchange="this.form.submit()">
            <option value="">كل الأنواع</option>
            <option value="ولاد" <?= $type === 'ولاد' ? 'selected' : '' ?>>ولاد</option>
            <option value="بنات" <?= $type === 'بنات' ? 'selected' : '' ?>>بنات</option>
            <option value="مشترك" <?= $type === 'مشترك' ? 'selected' : '' ?>>مشترك</option>
        </select>
    </form>

    <?php if (empty($housings)): ?>
        <p class="text-gray-500">لسه مفيش سكن مضاف قريب من الجامعة دي.</p>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach ($housings as $h): include __DIR__ . '/includes/housing-card.php'; endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
