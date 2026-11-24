<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?php echo $__env->yieldContent('title', 'Admin'); ?> | Coverage API</title>

    <link rel="stylesheet" href="<?php echo e(asset('css/admin.css')); ?>">
    <script src="<?php echo e(asset('js/admin-imports.js')); ?>" defer></script>
</head>
<body>
    <?php echo $__env->yieldContent('content'); ?>
</body>
</html>
<?php /**PATH /app/resources/views/layouts/admin.blade.php ENDPATH**/ ?>