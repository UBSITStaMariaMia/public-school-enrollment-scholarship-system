<?php foreach (MAPEH_COMPONENTS as $component => $componentName): ?>
    <tr class="mapeh-component-row">
        <th scope="row"><?= e($componentName) ?></th>
        <?php foreach ($gradingPeriods as $period): ?>
            <?php $savedGrade = (string) ($mapehGrades[$subjectId][$period][$component] ?? ''); ?>
            <td>
                <?php if ($printingGradeCard): ?>
                    <?= $savedGrade === '' ? '—' : e(rtrim(rtrim(number_format((float) $savedGrade, 2, '.', ''), '0'), '.')) ?>
                <?php else: ?>
                    <input type="hidden" name="previous_mapeh[<?= $subjectId ?>][<?= e($component) ?>][<?= e($period) ?>]" value="<?= e($savedGrade) ?>">
                    <input class="grade-card-input" type="number" min="0" max="100" step="0.01" inputmode="decimal"
                           name="mapeh[<?= $subjectId ?>][<?= e($component) ?>][<?= e($period) ?>]" value="<?= e($savedGrade) ?>"
                           data-mapeh-component="<?= e($subjectId . ':' . $period) ?>"
                           aria-label="<?= e($componentName . ' · ' . $period) ?>">
                <?php endif; ?>
            </td>
        <?php endforeach; ?>
        <td>—</td>
        <?php if ($printingGradeCard): ?><td></td><?php endif; ?>
    </tr>
<?php endforeach; ?>
