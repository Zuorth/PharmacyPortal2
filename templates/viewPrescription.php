<?php
$pageTitle = 'All Prescriptions';
include __DIR__ . '/partials/header.php';
?>
<?php /* WORKING EXAMPLE: the controller provides $prescriptions. */ ?>
<p class="toolbar"><a class="btn" href="index.php?action=addPrescription">+ Add prescription</a></p>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Patient ID</th>
                <th>Medication ID</th>
                <th>Medication</th>
                <th>Date</th>
                <th>Instructions</th>
                <th>Quantity</th>
                <th>Refills</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (($prescriptions ?? []) as $p): ?>
                <tr>
                    <?php foreach (['prescriptionId', 'userId', 'medicationId', 'medicationName', 'prescribedDate', 'dosageInstructions', 'quantity', 'refillCount'] as $field): ?>
                        <td><?= htmlspecialchars((string) ($p[$field] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <?php endforeach; ?>
                </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if (empty($prescriptions)): ?>
    <p>No prescriptions found.</p><?php endif; ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
