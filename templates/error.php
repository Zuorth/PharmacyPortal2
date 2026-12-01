<?php $pageTitle = $pageTitle ?? 'Something went wrong';
include __DIR__ . '/partials/header.php'; ?>
<div class="alert alert-error" role="alert"><?= e($errorMessage ?? 'Unable to complete the request.') ?></div>
<p><a class="btn" href="index.php">Back to home</a></p>
<?php include __DIR__ . '/partials/footer.php'; ?>
