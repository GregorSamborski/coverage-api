<?php $__empty_1 = true; $__currentLoopData = $imports; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $import): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <div class="import-row">
        <div class="import-details">
            <strong>
                <?php echo e($import->type); ?>

                #<?php echo e($import->id); ?>

            </strong>

            <p class="subtitle">
                <?php echo e(basename($import->directory)); ?>

            </p>

            <?php if($import->current_file): ?>
                <p class="import-current-file">
                    Processing: <?php echo e($import->current_file); ?>

                </p>
            <?php endif; ?>

            <?php if($import->status === 'failed' && $import->error_message): ?>
                <p class="error">
                    <?php echo e($import->error_message); ?>

                </p>
            <?php endif; ?>
        </div>

        <div class="import-progress">
            <span class="status status-<?php echo e($import->status); ?>">
                <?php echo e(ucfirst($import->status)); ?>

            </span>

            <div class="import-progress-info">
                <span>
                    <?php echo e(number_format($import->processed_records)); ?>

                    records
                </span>

                <span>
                    <?php echo e($import->processed_files); ?>

                    /
                    <?php echo e($import->total_files); ?>

                    files
                </span>
            </div>

            <?php if($import->total_files > 0): ?>
                <?php
                    $percentage = min(
                        100,
                        ($import->processed_files / $import->total_files) * 100
                    );
                ?>

                <div
                    class="progress-bar"
                    role="progressbar"
                    aria-valuenow="<?php echo e(round($percentage)); ?>"
                    aria-valuemin="0"
                    aria-valuemax="100"
                >
                    <div
                        class="progress-bar-fill"
                        style="width: <?php echo e($percentage); ?>%"
                    ></div>
                </div>

                <span class="progress-percentage">
                    <?php echo e(number_format($percentage, 1)); ?>%
                </span>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <p class="subtitle">
        No imports have been run yet.
    </p>
<?php endif; ?>
<?php /**PATH /app/resources/views/admin/partials/import-history.blade.php ENDPATH**/ ?>