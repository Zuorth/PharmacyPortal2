<?php
$pageTitle = 'Patient History';
$pageIntro = 'One patient\'s prescriptions, newest first, with how much of each has been dispensed.';
include __DIR__ . '/partials/header.php';
?>
<form class="card form form-inline" method="get" action="index.php">
    <input type="hidden" name="action" value="patientHistory">
    <label>Patient ID
        <input type="number" name="patient_id" min="1" required value="<?= e($_GET['patient_id'] ?? '') ?>">
    </label>
    <button class="btn" type="submit">Search</button>
</form>
<p class="hint">Patients:
    <?php foreach (($patients ?? []) as $i => $pt): ?><?= $i ? ' · ' : '' ?><a href="index.php?action=patientHistory&amp;patient_id=<?= e($pt['userId']) ?>"><?= e($pt['userId']) ?> <?= e($pt['userName']) ?></a><?php endforeach; ?>
</p>

<?php if (!empty($patient)): ?>
    <h2>Patient #<?= e($patient['userId']) ?> · <?= e($patient['userName']) ?></h2>
    <p class="muted"><?= e($patient['contactInfo']) ?></p>
    <?php if (empty($history)): ?>
        <p>This patient has no prescriptions yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Rx ID</th><th>Date</th><th>Medication</th><th>Instructions</th><th class="num">Quantity</th><th class="num">Refills</th><th class="num">Dispensed</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td><?= e($h['prescriptionId']) ?></td>
                            <td><?= e($h['prescribedDate']) ?></td>
                            <td><?= e($h['medicationName']) ?> <span class="muted"><?= e($h['dosage']) ?></span></td>
                            <td><?= e($h['dosageInstructions']) ?></td>
                            <td class="num"><?= e($h['quantity']) ?></td>
                            <td class="num"><?= e($h['refillCount']) ?></td>
                            <td class="num"><?= e($h['quantityDispensed']) ?></td>
                            <td><a href="index.php?action=processSale&amp;prescription_id=<?= e($h['prescriptionId']) ?>">Sell</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/partials/footer.php'; ?>
