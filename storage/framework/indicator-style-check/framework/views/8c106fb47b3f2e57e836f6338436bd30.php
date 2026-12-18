<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($detail): ?>
    <h1><?php echo e($item['title']); ?></h1>
    <p class="stat-meta">Kabupaten Blitar, <?php echo e($item['period']); ?></p>
<?php else: ?>
    <h3><?php echo e($item['title']); ?></h3>
    <p class="stat-meta"><?php echo e($item['period']); ?></p>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($item['latest']['year'] < 2026): ?>
    <p>Data 2026 belum tersedia</p>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<p class="stat-label"><?php echo e($item['metrics'][0]['name']); ?></p>
<strong class="stat-value"><?php echo e($item['latest']['label']); ?></strong>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($item['latest']['delta'] !== null): ?>
    <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['stat-change', 'improving' => $item['positive']]); ?>">
        <?php echo e($item['latest']['change']); ?> dibanding <?php echo e($item['latest']['year'] - 1); ?>

    </span>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php /**PATH D:\Nunut\bu lely\Oklikstat New\oklikstat-bpsblitarkab-main\resources\views/indicator-summary.blade.php ENDPATH**/ ?>