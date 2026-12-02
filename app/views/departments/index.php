<?php
use Core\ServerDataTable;
$dt = $dt ?? [];
?>
<div class="content-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--color-text-main, #1E293B); margin: 0 0 0.25rem 0;">Departments Directory</h1>
        <p style="color: var(--color-text-muted, #64748B); margin: 0; font-size: 0.875rem;">Manage company divisions, organizational structures, and job position alignments.</p>
    </div>
    <div>
        <?php if (can('departments.manage')): ?>
            <a href="<?= url('/hr/departments/create') ?>" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 0.5rem;">
                <span>➕</span>
                <span>Add Department</span>
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="card" data-server-datatable="hr-departments" style="background: var(--color-bg-surface, #FFFFFF); border: 1px solid var(--color-border, #E2E8F0); border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden;">
    <?php $dtSearchPlaceholder = 'Search departments by name or description...'; require __DIR__ . '/../partials/datatable_toolbar.php'; ?>
    <div class="table-responsive">
        <table class="data-table" style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
            <thead>
                <tr style="background: var(--color-bg-subtle, #F8FAFC); border-bottom: 1px solid var(--color-border, #E2E8F0); color: var(--color-text-body, #475569); text-align: left;">
                    <th style="padding: 0.875rem 1.25rem; font-weight: 600;" aria-sort="<?= ServerDataTable::ariaSort($dt, 'id') ?>"><?= ServerDataTable::sortHeader($dt, 'id', 'ID') ?></th>
                    <th style="padding: 0.875rem 1.25rem; font-weight: 600;" aria-sort="<?= ServerDataTable::ariaSort($dt, 'department_name') ?>"><?= ServerDataTable::sortHeader($dt, 'department_name', 'Department Name') ?></th>
                    <th style="padding: 0.875rem 1.25rem; font-weight: 600;">Description</th>
                    <th style="padding: 0.875rem 1.25rem; font-weight: 600; text-align: center;" aria-sort="<?= ServerDataTable::ariaSort($dt, 'position_count') ?>"><?= ServerDataTable::sortHeader($dt, 'position_count', 'Positions', 'center') ?></th>
                    <th style="padding: 0.875rem 1.25rem; font-weight: 600; text-align: center;" aria-sort="<?= ServerDataTable::ariaSort($dt, 'active_employee_count') ?>"><?= ServerDataTable::sortHeader($dt, 'active_employee_count', 'Active Staff', 'center') ?></th>
                    <th style="padding: 0.875rem 1.25rem; font-weight: 600; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($departments)): ?>
                    <?php foreach ($departments as $dept): ?>
                        <tr style="border-bottom: 1px solid var(--color-border-subtle, #F1F5F9); transition: background 0.15s ease;">
                            <td style="padding: 0.875rem 1.25rem; color: var(--color-text-muted, #64748B);"><code>#<?= e($dept['id']) ?></code></td>
                            <td style="padding: 0.875rem 1.25rem;">
                                <strong style="color: var(--color-text-main, #1E293B); font-size: 0.9375rem;"><?= e($dept['department_name']) ?></strong>
                            </td>
                            <td style="padding: 0.875rem 1.25rem; color: var(--color-text-body, #475569); max-width: 320px;">
                                <?= e($dept['description'] ?: '—') ?>
                            </td>
                            <td style="padding: 0.875rem 1.25rem; text-align: center;">
                                <span class="badge badge-info"><?= e($dept['position_count']) ?> positions</span>
                            </td>
                            <td style="padding: 0.875rem 1.25rem; text-align: center;">
                                <span class="badge badge-success"><?= e($dept['active_employee_count']) ?> employees</span>
                            </td>
                            <td style="padding: 0.875rem 1.25rem; text-align: right;">
                                <div class="action-btns" style="justify-content: flex-end;">
                                    <?php if (can('departments.manage')): ?>
                                        <a href="<?= url('/hr/departments/' . $dept['id'] . '/edit') ?>" class="btn btn-secondary btn-sm" title="Edit Department">
                                            Edit
                                        </a>
                                        <?php $deptHasDeps = ((int)($dept['position_count'] ?? 0) > 0) || ((int)($dept['total_employee_count'] ?? 0) > 0); ?>
                                        <?php if ($deptHasDeps): ?>
                                            <button type="button" class="btn btn-secondary btn-sm" disabled title="Remove or reassign all positions and employees before deleting this department">
                                                Delete
                                            </button>
                                        <?php else: ?>
                                            <form method="POST" action="<?= url('/hr/departments/' . $dept['id'] . '/delete') ?>" style="display:inline;margin:0;" onsubmit="return confirm('Delete department <?= e($dept['department_name']) ?>? This action cannot be undone.');">
                                                <?= csrfField() ?>
                                                <button type="submit" class="btn btn-danger btn-sm" title="Delete Department">
                                                    Delete
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <a href="<?= url('/hr/employees?dept=' . $dept['id']) ?>" class="btn btn-secondary btn-sm" title="View Employees in Department">
                                        Staff
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="padding: 3rem 1rem; text-align: center; color: var(--color-text-muted, #94A3B8);">
                            <div style="font-size: 1rem; font-weight: 600; color: var(--color-text-body, #475569);">No Departments Configured</div>
                            <p style="margin: 0.25rem 0 1rem 0; font-size: 0.875rem;">Get started by registering an organizational department.</p>
                            <?php if (can('departments.manage')): ?>
                                <a href="<?= url('/hr/departments/create') ?>" class="btn btn-primary btn-sm">Add First Department</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php $dtLabel = 'departments'; require __DIR__ . '/../partials/datatable_pagination.php'; ?>
</div>
