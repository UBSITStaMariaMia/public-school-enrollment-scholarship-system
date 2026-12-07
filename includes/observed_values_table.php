<div class="table-responsive">
    <table class="portal-row-table" aria-label="Observed Values ratings">
        <thead>
            <tr>
                <th scope="col">Core Value</th>
                <th scope="col">Behavior</th>
                <?php foreach ($gradingPeriods as $period): ?>
                    <th scope="col"><?= e($period) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <?php foreach (OBSERVED_VALUE_INDICATORS as $value => $indicators): ?>
            <tbody>
                <?php foreach ($indicators as $indicator => $description): ?>
                    <tr>
                        <?php if ($indicator === array_key_first($indicators)): ?>
                            <th scope="rowgroup" rowspan="<?= count($indicators) ?>"><?= e($value) ?></th>
                        <?php endif; ?>
                        <th scope="row"><?= e($description) ?></th>
                        <?php foreach ($gradingPeriods as $period): ?>
                            <?php $rating = $observedValues[$indicator][$period] ?? ''; ?>
                            <td>
                                <?php if ($printingGradeCard): ?>
                                    <?= e($rating ?: '—') ?>
                                <?php else: ?>
                                    <input type="hidden" name="previous_values[<?= e($indicator) ?>][<?= e($period) ?>]" value="<?= e($rating) ?>">
                                    <select name="values[<?= e($indicator) ?>][<?= e($period) ?>]"
                                            aria-label="<?= e($value . ': ' . $description . ' · ' . $period) ?>">
                                        <option value="">Not rated</option>
                                        <?php foreach (OBSERVED_VALUE_MARKS as $mark => $label): ?>
                                            <option value="<?= e($mark) ?>" <?= $rating === $mark ? 'selected' : '' ?>><?= e($mark) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        <?php endforeach; ?>
    </table>
</div>
<p class="observed-values-legend">
    <?php foreach (OBSERVED_VALUE_MARKS as $mark => $label): ?>
        <span><strong><?= e($mark) ?></strong> <?= e($label) ?></span>
    <?php endforeach; ?>
</p>
