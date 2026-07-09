<?php
require_once __DIR__ . '/includes/auth.php';

$selectedGov = trim($_GET['governorate'] ?? '');
$type = trim($_GET['type'] ?? '');

$governorates = $pdo->query('SELECT DISTINCT governorate FROM universities ORDER BY governorate')
    ->fetchAll(PDO::FETCH_COLUMN);

if ($selectedGov !== '') {
    $stmt = $pdo->prepare('SELECT * FROM universities WHERE governorate = ? ORDER BY name');
    $stmt->execute([$selectedGov]);
} else {
    $stmt = $pdo->query('SELECT * FROM universities ORDER BY name');
}
$universities = $stmt->fetchAll();

$pageTitle = 'كل الجامعات';
include __DIR__ . '/includes/header.php';
?>

<div class="p-10">
    <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
        <h2 class="text-2xl font-bold">كل الجامعات</h2>

        <form method="GET" class="flex gap-2">
            <select name="governorate" class="border p-2 rounded" onchange="this.form.submit()">
                <option value="">كل المحافظات</option>
                <?php foreach ($governorates as $g): ?>
                    <option value="<?= htmlspecialchars($g) ?>" <?= $g === $selectedGov ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($type): ?>
                <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($universities)): ?>
        <p class="text-gray-500">لسه مفيش جامعات في المحافظة دي.</p>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach ($universities as $u): ?>
            <a href="/ejar-php/university.php?id=<?= $u['id'] ?><?= $type ? '&type=' . urlencode($type) : '' ?>"
               class="border rounded p-6 hover:shadow block">
                <h3 class="text-xl font-bold"><?= htmlspecialchars($u['name']) ?></h3>
                <p class="text-gray-500 mt-2">
                    <?= htmlspecialchars($u['city']) ?> — <?= htmlspecialchars($u['governorate']) ?>
                    · <?= htmlspecialchars($u['type']) ?>
                </p>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
