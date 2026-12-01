<?php
$pageTitle = 'Medication Inventory';
$pageIntro = 'Read from the MedicationInventoryView database view.';
include __DIR__ . '/partials/header.php';
?>
<p class="toolbar"><a class="btn btn-ghost" href="index.php?action=lowStock">Show low stock</a></p>
<div class="table-wrap">
    <table>
        <thead>
            <tr><th>ID</th><th>Medication</th><th>Dosage</th><th>Manufacturer</th><th class="num">Quantity available</th></tr>
        </thead>
        <tbody>
            <?php foreach (($inventory ?? []) as $row): ?>
                <tr>
                    <td><?= e($row['medicationId']) ?></td>
                    <td><?= e($row['medicationName']) ?></td>
                    <td><?= e($row['dosage']) ?></td>
                    <td><?= e($row['manufacturer']) ?></td>
                    <td class="num"><?= e($row['quantityAvailable']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if (empty($inventory)): ?><p>No medications found.</p><?php endif; ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
