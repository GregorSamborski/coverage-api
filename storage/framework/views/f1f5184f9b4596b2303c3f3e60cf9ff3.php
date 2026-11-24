<?php $__env->startSection('title', 'Dashboard'); ?>

<?php $__env->startSection('content'); ?>
<div class="container">
    <header class="page-header">
        <div>
            <h1>Coverage API Admin</h1>
            <p class="subtitle">
                Logged in as <?php echo e(auth()->user()->email); ?>

            </p>
        </div>

        <form method="POST" action="<?php echo e(route('admin.logout')); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit">Logout</button>
        </form>
    </header>


    <main>
        <section class="card">
            <?php if(session('success')): ?>
                <p class="notice-success"><?php echo e(session('success')); ?></p>
            <?php endif; ?>

            <?php $__errorArgs = ['directory'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <p class="error"><?php echo e($message); ?></p>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            <h2>Available datasets</h2>

            <?php $__empty_1 = true; $__currentLoopData = $directories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $directory): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="dataset-row">
                    <div>
                        <strong><?php echo e($directory['name']); ?></strong>
                        <p class="subtitle">
                            <?php echo e($directory['files']); ?> CSV files
                        </p>
                    </div>

                    <span class="subtitle">Ready</span>
                </div>
                <form method="POST" action="<?php echo e(route('admin.imports.start')); ?>">
                    <?php echo csrf_field(); ?>

                    <input
                        type="hidden"
                        name="directory"
                        value="<?php echo e($directory['name']); ?>"
                    >

                    <button type="submit">
                        Start import
                    </button>
                </form>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="subtitle">
                    No dataset directories found.
                </p>
            <?php endif; ?>
        </section>


        <section class="card section-spacing">
            <h2>Import history</h2>

            <div
                id="import-history"
                data-status-url="<?php echo e(route('admin.imports.status')); ?>"
                data-active="<?php echo e($imports->contains(
                    fn ($import) => in_array(
                        $import->status,
                        ['pending', 'running'],
                        true
                    )
                ) ? '1' : '0'); ?>"
            >
                <?php echo $__env->make('admin.partials.import-history', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
        </section>

    </main>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /app/resources/views/admin/dashboard.blade.php ENDPATH**/ ?>