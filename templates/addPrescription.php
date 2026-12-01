<?php
$pageTitle = 'Add Prescription';
$pageIntro = 'The patient must already exist. Writing a prescription does not change inventory; stock is reduced only when a sale is processed.';
include __DIR__ . '/partials/header.php';
$old = $old ?? [];
?>
<form class="card form" method="post" action="index.php?action=addPrescription">
    <?= PharmacyPortal::csrfField() ?>
    <label>Patient username
        <input name="patient_username" required maxlength="45" list="patient-list"
               value="<?= e($old['patient_username'] ?? '') ?>" placeholder="e.g. jdoe">
    </label>
    <datalist id="patient-list">
        <?php foreach (($patients ?? []) as $pt): ?><option value="<?= e($pt['userName']) ?>"></option><?php endforeach; ?>
    </datalist>
    <label>Medication ID
        <input type="number" name="medication_id" min="1" required value="<?= e($old['medication_id'] ?? '') ?>">
    </label>
    <p class="hint">Available medications:
        <?php foreach (($medications ?? []) as $i => $m): ?><?= $i ? ' · ' : '' ?><strong><?= e($m['medicationId']) ?></strong> <?= e($m['medicationName']) ?> <?= e($m['dosage']) ?><?php endforeach; ?>
    </p>
    <label>Dosage instructions
        <textarea name="dosage_instructions" maxlength="200" rows="3"><?= e($old['dosage_instructions'] ?? '') ?></textarea>
    </label>
    <label>Quantity
        <input type="number" name="quantity" min="1" required value="<?= e($old['quantity'] ?? '') ?>">
    </label>
    <button class="btn" type="submit">Add Prescription</button>
</form>
<?php include __DIR__ . '/partials/footer.php'; ?>
