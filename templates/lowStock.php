<?php
$pageTitle = 'Low Stock';
$pageIntro = 'Medications whose quantity available is at or below the threshold.';
include __DIR__ . '/partials/header.php';
?>
<form class="card form form-inline" method="get" action="index.php">
    <input type="hidden" name="action" value="lowStock">
    <label>Threshold
        <input type="number" name="threshold" min="0" required value="<?= e($_GET['threshold'] ?? '10') ?>">
    </label>
    <button class="btn" type="submit">Show</button>
</form>

<?php if (isset($threshold) && $threshold !== null): ?>
    <h2><?= count($lowStock) ?> medication<?= count($lowStock) === 1 ? '' : 's' ?> at or below <?= e($threshold) ?></h2>
    <?php if (empty($lowStock)): ?>
        <p>Nothing is low on stock at this threshold.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>ID</th><th>Medication</th><th>Dosage</th><th>Manufacturer</th><th class="num">Quantity available</th><th>Last updated</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($lowStock as $row): ?>
                        <tr class="<?= (int) $row['quantityAvailable'] === 0 ? 'row-out' : 'row-low' ?>">
                            <td><?= e($row['medicationId']) ?></td>
                            <td><?= e($row['medicationName']) ?></td>
                            <td><?= e($row['dosage']) ?></td>
                            <td><?= e($row['manufacturer']) ?></td>
                            <td class="num"><?= e($row['quantityAvailable']) ?></td>
                            <td><?= e($row['lastUpdated']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
