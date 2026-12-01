<?php
$pageTitle = 'Process Sale';
$pageIntro = 'Calls the ProcessSale stored procedure. The sale is recorded and stock is reduced together in one transaction; if anything fails, neither happens.';
include __DIR__ . '/partials/header.php';
$old = $old ?? [];
?>
<form class="card form" method="post" action="index.php?action=processSale">
    <?= PharmacyPortal::csrfField() ?>
    <label>Prescription ID
        <input type="number" name="prescription_id" min="1" required value="<?= e($old['prescription_id'] ?? '') ?>">
    </label>
    <label>Quantity sold
        <input type="number" name="quantity_sold" min="1" required value="<?= e($old['quantity_sold'] ?? '') ?>">
    </label>
    <button class="btn" type="submit">Process Sale</button>
    <p class="hint">Sale amount = quantity sold × the medication's unit price.</p>
</form>

<h2>Recent sales</h2>
<?php if (empty($recentSales)): ?>
    <p>No sales yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Sale ID</th><th>Date</th><th>Rx ID</th><th>Patient</th><th>Medication</th><th class="num">Qty</th><th class="num">Amount</th></tr>
            </thead>
            <tbody>
                <?php foreach ($recentSales as $s): ?>
                    <tr>
                        <td><?= e($s['saleId']) ?></td>
                        <td><?= e($s['saleDate']) ?></td>
                        <td><?= e($s['prescriptionId']) ?></td>
                        <td><?= e($s['userName']) ?></td>
                        <td><?= e($s['medicationName']) ?></td>
                        <td class="num"><?= e($s['quantitySold']) ?></td>
                        <td class="num">$<?= e(number_format((float) $s['saleAmount'], 2)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
