<?php
declare(strict_types=1);

require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/layout.php';

if (!isset($module, $role, $active, $title)) {
    http_response_code(500);
    exit('Missing module configuration.');
}

require_role([$role]);

function write_data(array $data): void
{
    save_data($data);
}

function find_record(array $records, string $id): ?array
{
    foreach ($records as $record) {
        if (($record['id'] ?? '') === $id) {
            return $record;
        }
    }
    return null;
}

function is_related(array $rooster, array $hen): bool
{
    $roosterParents = array_filter([$rooster['sire'] ?? '', $rooster['dam'] ?? '']);
    $henParents = array_filter([$hen['sire'] ?? '', $hen['dam'] ?? '']);
    return (bool) array_intersect($roosterParents, $henParents);
}

function is_valid_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function handle_module_post(string $module, string $role): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $data = load_data();
    $action = (string) ($_POST['action'] ?? '');

    if (!role_can_write_module($role, $module)) {
        flash('Your role cannot make changes in this module.', 'error');
        return;
    }

    if ($module === 'care' && $action === 'save') {
        $data['care_records'] = $data['care_records'] ?? [];
        $chickenId = (string) ($_POST['chicken_id'] ?? '');
        $chicken = find_record($data['chickens'], $chickenId);
        $careDate = (string) ($_POST['care_date'] ?? '');
        $task = trim((string) ($_POST['task'] ?? ''));
        if (!$chicken || ($chicken['status'] ?? '') === 'Archived' || !is_valid_date($careDate) || $task === '') {
            flash('Select an active chicken and enter a valid care date and task.', 'error');
            return;
        }

        $record = [
            'id' => next_id('CAR', $data['care_records']),
            'chicken_id' => $chickenId,
            'care_date' => $careDate,
            'task' => $task,
            'notes' => trim((string) ($_POST['notes'] ?? '')),
            'issue_reported' => isset($_POST['issue_reported']),
            'recorded_by' => current_user()['id'] ?? null,
        ];
        $data['care_records'][] = $record;
        write_data($data);
        audit('add daily care record', $record['id']);
        flash('Daily care record saved.');
    } elseif ($module === 'banding' && $action === 'save') {
        $data['banding_records'] = $data['banding_records'] ?? [];
        $chickenId = (string) ($_POST['chicken_id'] ?? '');
        $chicken = find_record($data['chickens'], $chickenId);
        $bandType = (string) ($_POST['band_type'] ?? '');
        $bandAction = (string) ($_POST['band_action'] ?? '');
        $bandNumber = trim((string) ($_POST['band_number'] ?? ''));
        $actionDate = (string) ($_POST['action_date'] ?? '');
        if (
            !$chicken
            || ($chicken['status'] ?? '') === 'Archived'
            || !in_array($bandType, ['Wingband', 'Legband'], true)
            || !in_array($bandAction, ['Installed', 'Replaced', 'Inspected'], true)
            || $bandNumber === ''
            || !is_valid_date($actionDate)
        ) {
            flash('Enter a valid active chicken, band type, action, band number, and date.', 'error');
            return;
        }

        $field = $bandType === 'Wingband' ? 'wingband' : 'legband';
        if ($bandAction !== 'Inspected') {
            foreach ($data['chickens'] as $otherChicken) {
                if (($otherChicken['id'] ?? '') !== $chickenId && ($otherChicken[$field] ?? '') === $bandNumber) {
                    flash('That band number is already assigned to another chicken.', 'error');
                    return;
                }
            }
            foreach ($data['chickens'] as &$existingChicken) {
                if (($existingChicken['id'] ?? '') === $chickenId) {
                    $existingChicken[$field] = $bandNumber;
                    break;
                }
            }
            unset($existingChicken);
        }

        $record = [
            'id' => next_id('BND', $data['banding_records']),
            'chicken_id' => $chickenId,
            'band_type' => $bandType,
            'band_action' => $bandAction,
            'band_number' => $bandNumber,
            'action_date' => $actionDate,
            'notes' => trim((string) ($_POST['notes'] ?? '')),
            'recorded_by' => current_user()['id'] ?? null,
        ];
        $data['banding_records'][] = $record;
        write_data($data);
        audit('record band maintenance', $record['id']);
        flash('Band maintenance record saved.');
    } elseif ($module === 'health' && $action === 'save') {
        $data['health_records'] = $data['health_records'] ?? [];
        $chickenId = (string) ($_POST['chicken_id'] ?? '');
        $chicken = find_record($data['chickens'], $chickenId);
        $recordType = (string) ($_POST['record_type'] ?? '');
        $observedDate = (string) ($_POST['observed_date'] ?? '');
        $followUpDate = (string) ($_POST['follow_up_date'] ?? '');
        $status = (string) ($_POST['status'] ?? '');
        if (
            !$chicken
            || ($chicken['status'] ?? '') === 'Archived'
            || !in_array($recordType, ['Checkup', 'Illness', 'Injury', 'Treatment'], true)
            || !in_array($status, ['Monitoring', 'Recovered', 'Follow-up needed'], true)
            || !is_valid_date($observedDate)
            || ($followUpDate !== '' && !is_valid_date($followUpDate))
            || ($followUpDate !== '' && $followUpDate < $observedDate)
            || trim((string) ($_POST['diagnosis'] ?? '')) === ''
        ) {
            flash('Enter a valid chicken, health type, date, diagnosis, and status.', 'error');
            return;
        }

        $record = [
            'id' => next_id('HLT', $data['health_records']),
            'chicken_id' => $chickenId,
            'record_type' => $recordType,
            'observed_date' => $observedDate,
            'diagnosis' => trim((string) $_POST['diagnosis']),
            'treatment' => trim((string) ($_POST['treatment'] ?? '')),
            'medication' => trim((string) ($_POST['medication'] ?? '')),
            'follow_up_date' => $followUpDate,
            'status' => $status,
            'notes' => trim((string) ($_POST['notes'] ?? '')),
            'recorded_by' => current_user()['id'] ?? null,
        ];
        $data['health_records'][] = $record;
        write_data($data);
        audit('add health record', $record['id']);
        flash('Health record saved.');
    } elseif ($module === 'vaccinations' && $action === 'save') {
        $data['vaccinations'] = $data['vaccinations'] ?? [];
        $chickenId = (string) ($_POST['chicken_id'] ?? '');
        $chicken = find_record($data['chickens'], $chickenId);
        $vaccineName = trim((string) ($_POST['vaccine_name'] ?? ''));
        $administeredDate = (string) ($_POST['administered_date'] ?? '');
        $nextDueDate = (string) ($_POST['next_due_date'] ?? '');
        if (
            !$chicken
            || ($chicken['status'] ?? '') === 'Archived'
            || $vaccineName === ''
            || !is_valid_date($administeredDate)
            || ($nextDueDate !== '' && (!is_valid_date($nextDueDate) || $nextDueDate < $administeredDate))
        ) {
            flash('Enter a valid chicken, vaccine name, and vaccination date. The next due date cannot be earlier than the vaccination date.', 'error');
            return;
        }

        $record = [
            'id' => next_id('VAC', $data['vaccinations']),
            'chicken_id' => $chickenId,
            'vaccine_name' => $vaccineName,
            'administered_date' => $administeredDate,
            'next_due_date' => $nextDueDate,
            'batch_number' => trim((string) ($_POST['batch_number'] ?? '')),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
            'recorded_by' => current_user()['id'] ?? null,
        ];
        $data['vaccinations'][] = $record;
        write_data($data);
        audit('add vaccination record', $record['id']);
        flash('Vaccination record saved.');
    } elseif ($module === 'chickens' && $action === 'save') {
        $id = trim((string) ($_POST['id'] ?? ''));
        $record = [
            'id' => $id ?: next_id('CHK', $data['chickens']),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'breed' => trim((string) ($_POST['breed'] ?? '')),
            'bloodline' => trim((string) ($_POST['bloodline'] ?? '')),
            'sex' => trim((string) ($_POST['sex'] ?? '')),
            'wingband' => trim((string) ($_POST['wingband'] ?? '')),
            'legband' => trim((string) ($_POST['legband'] ?? '')),
            'status' => trim((string) ($_POST['status'] ?? 'Available')),
            'sire' => trim((string) ($_POST['sire'] ?? '')),
            'dam' => trim((string) ($_POST['dam'] ?? '')),
            'birth_date' => trim((string) ($_POST['birth_date'] ?? '')),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
        ];
        foreach ($data['chickens'] as $existing) {
            if ($existing['id'] !== $record['id'] && ($existing['wingband'] === $record['wingband'] || $existing['legband'] === $record['legband'])) {
                flash('Wingband or legband already exists.', 'error');
                return;
            }
        }
        $found = false;
        foreach ($data['chickens'] as &$existing) {
            if ($existing['id'] === $record['id']) {
                $existing = $record;
                $found = true;
                break;
            }
        }
        unset($existing);
        if (!$found) {
            $data['chickens'][] = $record;
        }
        write_data($data);
        audit($found ? 'edit chicken' : 'add chicken', $record['id']);
        flash('Chicken profile saved.');
    } elseif ($module === 'chickens' && $action === 'delete') {
        $id = (string) ($_POST['id'] ?? '');
        $data['chickens'] = array_values(array_filter($data['chickens'], fn(array $r): bool => ($r['id'] ?? '') !== $id));
        write_data($data);
        audit('delete chicken', $id);
        flash('Chicken profile deleted.');
    } elseif ($module === 'breeding' && $action === 'save') {
        $rooster = find_record($data['chickens'], (string) ($_POST['rooster_id'] ?? ''));
        $hen = find_record($data['chickens'], (string) ($_POST['hen_id'] ?? ''));
        $record = [
            'id' => 'BRD-' . time() . '-' . random_int(10, 99),
            'rooster_id' => (string) ($_POST['rooster_id'] ?? ''),
            'hen_id' => (string) ($_POST['hen_id'] ?? ''),
            'breeding_date' => (string) ($_POST['breeding_date'] ?? ''),
            'expected_hatch' => (string) ($_POST['expected_hatch'] ?? ''),
            'result' => (string) ($_POST['result'] ?? 'Pending'),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
        ];
        if ($rooster && $hen && is_related($rooster, $hen)) {
            flash('Warning: the selected birds share a direct parent. Review the pairing before breeding.', 'error');
        } else {
            $data['breeding'][] = $record;
            write_data($data);
            audit('add breeding pair', $record['id']);
            flash('Breeding record saved.');
        }
    } elseif ($module === 'chicks' && $action === 'save') {
        $record = [
            'id' => 'HAT-' . time() . '-' . random_int(10, 99),
            'breeding_id' => (string) ($_POST['breeding_id'] ?? ''),
            'hatch_date' => (string) ($_POST['hatch_date'] ?? ''),
            'chick_count' => (int) ($_POST['chick_count'] ?? 0),
            'survived_count' => (int) ($_POST['survived_count'] ?? 0),
            'status' => (string) ($_POST['status'] ?? 'Monitoring'),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
        ];
        $data['hatches'][] = $record;
        write_data($data);
        audit('add hatch record', $record['id']);
        flash('Hatch record saved.');
    } elseif ($module === 'inventory' && $action === 'save') {
        $record = [
            'id' => 'INV-' . time() . '-' . random_int(10, 99),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'category' => trim((string) ($_POST['category'] ?? '')),
            'quantity' => (int) ($_POST['quantity'] ?? 0),
            'unit' => trim((string) ($_POST['unit'] ?? '')),
            'reorder_level' => (int) ($_POST['reorder_level'] ?? 0),
        ];
        $data['inventory'][] = $record;
        write_data($data);
        audit('add inventory item', $record['id']);
        flash('Inventory item saved.');
    } elseif ($module === 'inventory' && $action === 'adjust') {
        $id = (string) ($_POST['id'] ?? '');
        $delta = (int) ($_POST['delta'] ?? 0);
        foreach ($data['inventory'] as &$item) {
            if (($item['id'] ?? '') === $id) {
                $item['quantity'] = max(0, (int) $item['quantity'] + $delta);
                break;
            }
        }
        unset($item);
        write_data($data);
        audit('adjust inventory', $id);
        flash('Stock adjusted.');
    } elseif ($module === 'sales' && $action === 'save') {
        $record = [
            'id' => 'SAL-' . time() . '-' . random_int(10, 99),
            'customer_id' => (string) ($_POST['customer_id'] ?? ''),
            'chicken_id' => (string) ($_POST['chicken_id'] ?? ''),
            'sale_date' => (string) ($_POST['sale_date'] ?? ''),
            'price' => (float) ($_POST['price'] ?? 0),
            'payment_method' => (string) ($_POST['payment_method'] ?? ''),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
        ];
        $data['sales'][] = $record;
        foreach ($data['chickens'] as &$chicken) {
            if (($chicken['id'] ?? '') === $record['chicken_id']) {
                $chicken['status'] = 'Sold';
            }
        }
        unset($chicken);
        write_data($data);
        audit('record sale', $record['id']);
        flash('Sale recorded and chicken stock updated.');
    } elseif ($module === 'customers' && $action === 'save') {
        $record = [
            'id' => 'CUS-' . time() . '-' . random_int(10, 99),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
        ];
        $data['customers'][] = $record;
        write_data($data);
        audit('add customer', $record['id']);
        flash('Customer saved.');
    } elseif ($module === 'users' && $action === 'save') {
        $record = [
            'id' => 'USR-' . time() . '-' . random_int(10, 99),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'username' => trim((string) ($_POST['username'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'role' => (string) ($_POST['role'] ?? 'staff'),
            'password_hash' => password_hash((string) ($_POST['password'] ?? 'password'), PASSWORD_DEFAULT),
        ];
        $allowedRoles = $role === 'employee_manager'
            ? ['staff', 'caretaker', 'veterinarian', 'hatchery_technician', 'inventory_feed_clerk', 'customer_support', 'wingband_maintenance']
            : ['admin', 'staff', 'employee_manager', 'caretaker', 'veterinarian', 'hatchery_technician', 'inventory_feed_clerk', 'customer_support', 'wingband_maintenance', 'guest'];
        if (!in_array($record['role'], $allowedRoles, true)) {
            flash('Select a valid user role.', 'error');
            return;
        }
        $data['users'][] = $record;
        write_data($data);
        audit('add user', $record['id']);
        flash('User account created.');
    } elseif ($module === 'users' && $action === 'delete') {
        $id = (string) ($_POST['id'] ?? '');
        $target = find_record($data['users'], $id);
        if ($role === 'employee_manager' && (
            !$target
            || ($target['role'] ?? '') === 'admin'
            || ($target['id'] ?? '') === (current_user()['id'] ?? '')
            || !in_array($target['role'] ?? '', ['staff', 'caretaker', 'veterinarian', 'hatchery_technician', 'inventory_feed_clerk', 'customer_support', 'wingband_maintenance'], true)
        )) {
            flash('You cannot remove this account.', 'error');
            return;
        }
        $data['users'] = array_values(array_filter($data['users'], fn(array $r): bool => ($r['id'] ?? '') !== $id));
        write_data($data);
        audit('delete user', $id);
        flash('User account deleted.');
    } elseif ($module === 'settings' && $action === 'save') {
        $data['settings'] = [
            'farm_name' => trim((string) ($_POST['farm_name'] ?? '')),
            'currency' => trim((string) ($_POST['currency'] ?? 'PHP')),
            'low_stock_alert' => isset($_POST['low_stock_alert']),
            'notifications' => isset($_POST['notifications']),
        ];
        write_data($data);
        audit('update settings');
        flash('Settings saved.');
    } elseif ($module === 'archive' && $action === 'archive') {
        $id = (string) ($_POST['id'] ?? '');
        foreach ($data['chickens'] as &$chicken) {
            if (($chicken['id'] ?? '') === $id) {
                $chicken['status'] = 'Archived';
                $chicken['archived_at'] = date('Y-m-d H:i:s');
            }
        }
        unset($chicken);
        write_data($data);
        audit('archive chicken', $id);
        flash('Chicken archived.');
    } elseif ($module === 'archive' && $action === 'restore') {
        $id = (string) ($_POST['id'] ?? '');
        foreach ($data['chickens'] as &$chicken) {
            if (($chicken['id'] ?? '') === $id) {
                $chicken['status'] = 'Available';
                unset($chicken['archived_at']);
            }
        }
        unset($chicken);
        write_data($data);
        audit('restore chicken', $id);
        flash('Chicken restored.');
    } elseif ($module === 'backup' && $action === 'create') {
        $backupDir = BASE_PATH . '/data/backups';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0777, true);
        }
        $fileName = 'backup-' . date('Ymd-His') . '.json';
        if (!copy(DATA_FILE, $backupDir . '/' . $fileName)) {
            flash('Unable to create the backup file.', 'error');
            return;
        }
        $data['backups'][] = [
            'id' => 'BKP-' . time(),
            'file' => $fileName,
            'created_at' => date('Y-m-d H:i:s'),
            'created_by' => current_user()['name'] ?? 'System',
        ];
        write_data($data);
        audit('create backup', $fileName);
        flash('Backup created.');
    }
}

function render_dashboard(string $role): void
{
    $data = load_data();
    $roosters = array_filter($data['chickens'], fn(array $r): bool => ($r['sex'] ?? '') === 'Rooster' && ($r['status'] ?? '') !== 'Archived');
    $hens = array_filter($data['chickens'], fn(array $r): bool => ($r['sex'] ?? '') === 'Hen' && ($r['status'] ?? '') !== 'Archived');
    $available = array_filter($data['chickens'], fn(array $r): bool => ($r['status'] ?? '') === 'Available');
    $chicks = array_sum(array_column($data['hatches'], 'chick_count'));
    $revenue = array_sum(array_column($data['sales'], 'price'));
    ?>
    <section class="metrics">
        <div class="metric"><span>Roosters</span><strong><?= count($roosters) ?></strong></div>
        <div class="metric"><span>Hens</span><strong><?= count($hens) ?></strong></div>
        <div class="metric"><span>Chicks hatched</span><strong><?= $chicks ?></strong></div>
        <div class="metric"><span>Breeding pairs</span><strong><?= count($data['breeding']) ?></strong></div>
        <div class="metric"><span>Available chickens</span><strong><?= count($available) ?></strong></div>
        <div class="metric"><span>Inventory items</span><strong><?= count($data['inventory']) ?></strong></div>
        <div class="metric"><span>Sales</span><strong><?= count($data['sales']) ?></strong></div>
        <div class="metric"><span>Revenue</span><strong><?= e($data['settings']['currency'] ?? 'PHP') ?> <?= number_format($revenue, 2) ?></strong></div>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Recent activity</h2></div>
        <?php $audit = array_reverse(array_slice($data['audit'], -8)); ?>
        <?php if (!$audit): ?><p class="empty">No activity has been recorded yet.</p><?php endif; ?>
        <div class="table-wrap"><table><thead><tr><th>User</th><th>Action</th><th>Details</th><th>Date</th></tr></thead><tbody>
        <?php foreach ($audit as $row): ?><tr><td><?= e($row['user']) ?></td><td><?= e($row['action']) ?></td><td><?= e($row['details']) ?></td><td><?= e($row['created_at']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </section>
    <?php
}

function render_veterinarian_dashboard(): void
{
    $data = load_data();
    $today = date('Y-m-d');
    $dueHorizon = date('Y-m-d', strtotime('+30 days'));
    $followUps = array_filter($data['health_records'], fn(array $record): bool => in_array($record['status'] ?? '', ['Monitoring', 'Follow-up needed'], true));
    $careIssues = array_filter($data['care_records'], fn(array $record): bool => !empty($record['issue_reported']));
    $upcomingVaccinations = array_filter($data['vaccinations'], fn(array $record): bool => !empty($record['next_due_date']) && $record['next_due_date'] >= $today && $record['next_due_date'] <= $dueHorizon);
    $dueVaccinations = array_filter($data['vaccinations'], fn(array $record): bool => !empty($record['next_due_date']) && $record['next_due_date'] <= $dueHorizon);
    ?>
    <section class="metrics">
        <div class="metric"><span>Health records</span><strong><?= count($data['health_records']) ?></strong></div>
        <div class="metric"><span>Active follow-ups</span><strong><?= count($followUps) ?></strong></div>
        <div class="metric"><span>Caretaker issue reports</span><strong><?= count($careIssues) ?></strong></div>
        <div class="metric"><span>Vaccinations due / overdue</span><strong><?= count($dueVaccinations) ?></strong></div>
        <div class="metric"><span>Vaccinations due in 30 days</span><strong><?= count($upcomingVaccinations) ?></strong></div>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Upcoming and overdue vaccinations</h2></div>
        <?php if (!$dueVaccinations): ?><p class="empty">No vaccinations are due in the next 30 days.</p><?php endif; ?>
        <div class="table-wrap"><table><thead><tr><th>Chicken</th><th>Vaccine</th><th>Next due</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($dueVaccinations as $record): $chicken = find_record($data['chickens'], (string) $record['chicken_id']); ?>
            <tr><td><?= e($chicken['name'] ?? 'Unknown') ?></td><td><?= e($record['vaccine_name']) ?></td><td><?= e($record['next_due_date']) ?></td><td><span class="status <?= $record['next_due_date'] < $today ? 'warning' : '' ?>"><?= $record['next_due_date'] < $today ? 'Overdue' : 'Due soon' ?></span></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Caretaker issue reports</h2></div>
        <?php if (!$careIssues): ?><p class="empty">No care issues have been reported.</p><?php endif; ?>
        <div class="table-wrap"><table><thead><tr><th>Date</th><th>Chicken</th><th>Care task</th><th>Notes</th></tr></thead><tbody>
        <?php foreach (array_reverse($careIssues) as $record): $chicken = find_record($data['chickens'], (string) $record['chicken_id']); ?>
            <tr><td><?= e($record['care_date']) ?></td><td><?= e($chicken['name'] ?? 'Unknown') ?></td><td><?= e($record['task']) ?></td><td><?= e($record['notes'] ?? '') ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>
    <?php
}

function render_role_dashboard(string $role): void
{
    $data = load_data();
    $chickens = array_values(array_filter($data['chickens'], fn(array $chicken): bool => ($chicken['status'] ?? '') !== 'Archived'));
    $metrics = [];

    switch ($role) {
        case 'employee_manager':
            $employeeCount = count(array_filter($data['users'], fn(array $user): bool => !in_array($user['role'] ?? '', ['admin', 'guest'], true)));
            $metrics = ['Employee accounts' => $employeeCount];
            break;
        case 'caretaker':
            $openIssues = count(array_filter($data['care_records'], fn(array $record): bool => !empty($record['issue_reported'])));
            $metrics = ['Active chickens' => count($chickens), 'Care records' => count($data['care_records']), 'Reported issues' => $openIssues];
            break;
        case 'hatchery_technician':
            $metrics = ['Breeding pairs' => count($data['breeding']), 'Hatch records' => count($data['hatches']), 'Chicks hatched' => array_sum(array_column($data['hatches'], 'chick_count'))];
            break;
        case 'inventory_feed_clerk':
            $lowStock = count(array_filter($data['inventory'], fn(array $item): bool => (int) $item['quantity'] <= (int) $item['reorder_level']));
            $metrics = ['Inventory items' => count($data['inventory']), 'Low-stock items' => $lowStock];
            break;
        case 'customer_support':
            $available = count(array_filter($chickens, fn(array $chicken): bool => ($chicken['status'] ?? '') === 'Available'));
            $metrics = ['Customers' => count($data['customers']), 'Available chickens' => $available];
            break;
        case 'wingband_maintenance':
            $metrics = ['Active chickens' => count($chickens), 'Band maintenance records' => count($data['banding_records'])];
            break;
        case 'guest':
            $available = count(array_filter($chickens, fn(array $chicken): bool => ($chicken['status'] ?? '') === 'Available'));
            $metrics = ['Chicken profiles' => count($chickens), 'Available chickens' => $available];
            break;
        default:
            $metrics = ['Chicken profiles' => count($chickens), 'Hatch records' => count($data['hatches'])];
            break;
    }
    ?>
    <section class="metrics">
        <?php foreach ($metrics as $label => $value): ?>
            <div class="metric"><span><?= e($label) ?></span><strong><?= e($value) ?></strong></div>
        <?php endforeach; ?>
    </section>
    <section class="panel">
        <div class="panel-head"><h2><?= e(role_label($role)) ?> workspace</h2></div>
        <p>Use the role-specific navigation to view or update the records assigned to your responsibilities.</p>
    </section>
    <?php
}

function render_chickens(string $role): void
{
    $data = load_data();
    $can_write = role_can_write_module($role, 'chickens');
    $edit = $can_write ? find_record($data['chickens'], (string) ($_GET['edit'] ?? '')) : null;
    $visibleChickens = $data['chickens'];
    if (in_array($role, ['customer_support', 'guest'], true)) {
        $visibleChickens = array_values(array_filter($visibleChickens, fn(array $chicken): bool => ($chicken['status'] ?? '') === 'Available'));
    }
    ?>
    <?php if ($can_write): ?>
    <section class="panel">
        <div class="panel-head"><h2><?= $edit ? 'Edit chicken profile' : 'Add chicken profile' ?></h2></div>
        <form method="post" class="form-grid">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
            <label>Name<input name="name" value="<?= e($edit['name'] ?? '') ?>" required></label>
            <label>Breed<input name="breed" value="<?= e($edit['breed'] ?? '') ?>" required></label>
            <label>Bloodline<input name="bloodline" value="<?= e($edit['bloodline'] ?? '') ?>" required></label>
            <label>Sex<select name="sex" required><option>Rooster</option><option <?= ($edit['sex'] ?? '') === 'Hen' ? 'selected' : '' ?>>Hen</option><option <?= ($edit['sex'] ?? '') === 'Chick' ? 'selected' : '' ?>>Chick</option></select></label>
            <label>Wingband<input name="wingband" value="<?= e($edit['wingband'] ?? '') ?>" required></label>
            <label>Legband<input name="legband" value="<?= e($edit['legband'] ?? '') ?>" required></label>
            <label>Status<select name="status"><option>Available</option><option <?= ($edit['status'] ?? '') === 'Sold' ? 'selected' : '' ?>>Sold</option><option <?= ($edit['status'] ?? '') === 'Deceased' ? 'selected' : '' ?>>Deceased</option></select></label>
            <label>Birth date<input type="date" name="birth_date" value="<?= e($edit['birth_date'] ?? '') ?>"></label>
            <label>Sire<select name="sire"><option value="">None</option><?php foreach ($data['chickens'] as $c): if (($c['sex'] ?? '') === 'Rooster'): ?><option value="<?= e($c['id']) ?>" <?= ($edit['sire'] ?? '') === $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> (<?= e($c['wingband']) ?>)</option><?php endif; endforeach; ?></select></label>
            <label>Dam<select name="dam"><option value="">None</option><?php foreach ($data['chickens'] as $c): if (($c['sex'] ?? '') === 'Hen'): ?><option value="<?= e($c['id']) ?>" <?= ($edit['dam'] ?? '') === $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> (<?= e($c['wingband']) ?>)</option><?php endif; endforeach; ?></select></label>
            <label class="full">Notes<textarea name="notes"><?= e($edit['notes'] ?? '') ?></textarea></label>
            <div class="full"><button class="btn primary">Save chicken</button></div>
        </form>
    </section>
    <?php endif; ?>
    <section class="panel">
        <div class="panel-head"><h2>Chicken records</h2></div>
        <div class="toolbar"><input data-filter-table="#chicken-table" placeholder="Search wingband, legband, breed or bloodline"></div>
        <div class="table-wrap"><table id="chicken-table"><thead><tr><th>ID</th><th>Name</th><th>Breed</th><th>Bloodline</th><th>Sex</th><th>Wingband</th><th>Legband</th><th>Status</th><?php if ($can_write): ?><th>Actions</th><?php endif; ?></tr></thead><tbody>
        <?php foreach ($visibleChickens as $c): if (($c['status'] ?? '') === 'Archived') continue; ?>
        <tr><td><?= e($c['id']) ?></td><td><?= e($c['name']) ?></td><td><?= e($c['breed']) ?></td><td><?= e($c['bloodline']) ?></td><td><?= e($c['sex']) ?></td><td><?= e($c['wingband']) ?></td><td><?= e($c['legband']) ?></td><td><span class="status"><?= e($c['status']) ?></span></td><?php if ($can_write): ?><td class="actions"><a class="btn secondary" href="?edit=<?= e($c['id']) ?>">Edit</a><form method="post"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($c['id']) ?>"><button class="btn danger" data-confirm="Delete this chicken profile?">Delete</button></form></td><?php endif; ?></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>
    <?php
}

function render_pedigree(string $role): void
{
    $data = load_data();
    $selected = find_record($data['chickens'], (string) ($_GET['chicken'] ?? ''));
    $selected ??= $data['chickens'][0] ?? null;
    ?>
    <section class="panel">
        <div class="panel-head"><h2>Pedigree tree</h2></div>
        <form method="get" class="toolbar"><select name="chicken"><?php foreach ($data['chickens'] as $c): ?><option value="<?= e($c['id']) ?>" <?= ($selected['id'] ?? '') === $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> — <?= e($c['wingband']) ?></option><?php endforeach; ?></select><button class="btn secondary">View pedigree</button></form>
        <?php if (!$selected): ?><p class="empty">Add a chicken profile to begin tracing pedigree.</p><?php else:
            $sire = find_record($data['chickens'], (string) ($selected['sire'] ?? ''));
            $dam = find_record($data['chickens'], (string) ($selected['dam'] ?? ''));
            $offspring = array_values(array_filter($data['chickens'], fn(array $c): bool => ($c['sire'] ?? '') === $selected['id'] || ($c['dam'] ?? '') === $selected['id']));
        ?>
        <div class="pedigree">
            <div class="pedigree-card"><h3>Sire</h3><?php if ($sire): ?><strong><?= e($sire['name']) ?></strong><br><?= e($sire['bloodline']) ?><br><?= e($sire['wingband']) ?><?php else: ?><span class="empty">Not recorded</span><?php endif; ?></div>
            <div class="pedigree-card"><h3>Selected chicken</h3><strong><?= e($selected['name']) ?></strong><br><?= e($selected['breed']) ?> · <?= e($selected['bloodline']) ?><br><?= e($selected['wingband']) ?></div>
            <div class="pedigree-card"><h3>Dam</h3><?php if ($dam): ?><strong><?= e($dam['name']) ?></strong><br><?= e($dam['bloodline']) ?><br><?= e($dam['wingband']) ?><?php else: ?><span class="empty">Not recorded</span><?php endif; ?></div>
        </div>
        <div class="panel"><h2>Offspring</h2><?php if (!$offspring): ?><p class="empty">No offspring are linked yet.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Name</th><th>Sex</th><th>Wingband</th><th>Bloodline</th></tr></thead><tbody><?php foreach ($offspring as $c): ?><tr><td><?= e($c['name']) ?></td><td><?= e($c['sex']) ?></td><td><?= e($c['wingband']) ?></td><td><?= e($c['bloodline']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
        <?php endif; ?>
    </section>
    <?php
}

function render_breeding(string $role): void
{
    $data = load_data();
    $roosters = array_values(array_filter($data['chickens'], fn(array $c): bool => ($c['sex'] ?? '') === 'Rooster'));
    $hens = array_values(array_filter($data['chickens'], fn(array $c): bool => ($c['sex'] ?? '') === 'Hen'));
    ?>
    <?php if (role_can_write_module($role, 'breeding')): ?>
    <section class="panel"><div class="panel-head"><h2>Record breeding pair</h2></div><form method="post" class="form-grid"><input type="hidden" name="action" value="save"><label>Rooster<select name="rooster_id" required><?php foreach ($roosters as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['name']) ?> — <?= e($c['wingband']) ?></option><?php endforeach; ?></select></label><label>Hen<select name="hen_id" required><?php foreach ($hens as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['name']) ?> — <?= e($c['wingband']) ?></option><?php endforeach; ?></select></label><label>Breeding date<input type="date" name="breeding_date" required></label><label>Expected hatch<input type="date" name="expected_hatch"></label><label>Result<select name="result"><option>Pending</option><option>Successful</option><option>Unsuccessful</option></select></label><label class="full">Notes<textarea name="notes"></textarea></label><div class="full"><button class="btn primary">Save breeding pair</button></div></form></section>
    <?php endif; ?>
    <section class="panel"><div class="panel-head"><h2>Breeding history</h2></div><div class="table-wrap"><table><thead><tr><th>Rooster</th><th>Hen</th><th>Breeding date</th><th>Expected hatch</th><th>Result</th><th>Notes</th></tr></thead><tbody><?php foreach ($data['breeding'] as $r): $rooster = find_record($data['chickens'], (string) $r['rooster_id']); $hen = find_record($data['chickens'], (string) $r['hen_id']); ?><tr><td><?= e($rooster['name'] ?? 'Unknown') ?></td><td><?= e($hen['name'] ?? 'Unknown') ?></td><td><?= e($r['breeding_date']) ?></td><td><?= e($r['expected_hatch']) ?></td><td><span class="status"><?= e($r['result']) ?></span></td><td><?= e($r['notes']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <?php
}

function render_chicks(string $role): void
{
    $data = load_data();
    ?>
    <?php if (role_can_write_module($role, 'chicks')): ?><section class="panel"><div class="panel-head"><h2>Record hatch</h2></div><form method="post" class="form-grid"><input type="hidden" name="action" value="save"><label>Breeding pair<select name="breeding_id" required><?php foreach ($data['breeding'] as $b): $r = find_record($data['chickens'], (string) $b['rooster_id']); $h = find_record($data['chickens'], (string) $b['hen_id']); ?><option value="<?= e($b['id']) ?>"><?= e($r['name'] ?? 'Rooster') ?> × <?= e($h['name'] ?? 'Hen') ?> (<?= e($b['breeding_date']) ?>)</option><?php endforeach; ?></select></label><label>Hatch date<input type="date" name="hatch_date" required></label><label>Chicks hatched<input type="number" min="0" name="chick_count" required></label><label>Survived<input type="number" min="0" name="survived_count" required></label><label>Status<select name="status"><option>Monitoring</option><option>Healthy</option><option>Needs attention</option></select></label><label class="full">Notes<textarea name="notes"></textarea></label><div class="full"><button class="btn primary">Save hatch</button></div></form></section><?php endif; ?>
    <section class="panel"><div class="panel-head"><h2>Hatch & chick monitoring</h2></div><div class="table-wrap"><table><thead><tr><th>Hatch date</th><th>Pair</th><th>Hatched</th><th>Survived</th><th>Status</th><th>Notes</th></tr></thead><tbody><?php foreach ($data['hatches'] as $h): $b = find_record($data['breeding'], (string) $h['breeding_id']); $r = find_record($data['chickens'], (string) ($b['rooster_id'] ?? '')); $hen = find_record($data['chickens'], (string) ($b['hen_id'] ?? '')); ?><tr><td><?= e($h['hatch_date']) ?></td><td><?= e($r['name'] ?? 'Unknown') ?> × <?= e($hen['name'] ?? 'Unknown') ?></td><td><?= e($h['chick_count']) ?></td><td><?= e($h['survived_count']) ?></td><td><span class="status"><?= e($h['status']) ?></span></td><td><?= e($h['notes']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <?php
}

function render_inventory(string $role): void
{
    $data = load_data();
    $can_write = role_can_write_module($role, 'inventory');
    ?>
    <?php if ($can_write): ?><section class="panel"><div class="panel-head"><h2>Add inventory item</h2></div><form method="post" class="form-grid"><input type="hidden" name="action" value="save"><label>Item name<input name="name" required></label><label>Category<input name="category" required></label><label>Quantity<input type="number" min="0" name="quantity" required></label><label>Unit<input name="unit" required></label><label>Reorder level<input type="number" min="0" name="reorder_level" required></label><div class="full"><button class="btn primary">Save item</button></div></form></section><?php endif; ?>
    <section class="panel"><div class="panel-head"><h2>Farm supplies</h2></div><div class="table-wrap"><table><thead><tr><th>Item</th><th>Category</th><th>Quantity</th><th>Unit</th><th>Reorder level</th><th>Status</th><?php if ($can_write): ?><th>Adjust</th><?php endif; ?></tr></thead><tbody><?php foreach ($data['inventory'] as $i): $low = (int) $i['quantity'] <= (int) $i['reorder_level']; ?><tr><td><?= e($i['name']) ?></td><td><?= e($i['category']) ?></td><td><?= e($i['quantity']) ?></td><td><?= e($i['unit']) ?></td><td><?= e($i['reorder_level']) ?></td><td><span class="status <?= $low ? 'warning' : '' ?>"><?= $low ? 'Low stock' : 'In stock' ?></span></td><?php if ($can_write): ?><td><form method="post" class="actions"><input type="hidden" name="action" value="adjust"><input type="hidden" name="id" value="<?= e($i['id']) ?>"><input type="number" name="delta" value="1" style="width:72px"><button class="btn secondary">Adjust</button></form></td><?php endif; ?></tr><?php endforeach; ?></tbody></table></div></section>
    <?php
}

function render_health_records(): void
{
    $data = load_data();
    $chickens = array_values(array_filter($data['chickens'], fn(array $chicken): bool => ($chicken['status'] ?? '') !== 'Archived'));
    ?>
    <section class="panel">
        <div class="panel-head"><h2>Record health assessment</h2></div>
        <?php if (!$chickens): ?><p class="empty">Add a chicken profile before recording health information.</p><?php else: ?>
        <form method="post" class="form-grid">
            <input type="hidden" name="action" value="save">
            <label>Chicken<select name="chicken_id" required><?php foreach ($chickens as $chicken): ?><option value="<?= e($chicken['id']) ?>"><?= e($chicken['name']) ?> — <?= e($chicken['wingband']) ?></option><?php endforeach; ?></select></label>
            <label>Record type<select name="record_type" required><option>Checkup</option><option>Illness</option><option>Injury</option><option>Treatment</option></select></label>
            <label>Observed date<input type="date" name="observed_date" required></label>
            <label>Status<select name="status" required><option>Monitoring</option><option>Recovered</option><option>Follow-up needed</option></select></label>
            <label class="full">Diagnosis / assessment<input name="diagnosis" required></label>
            <label>Treatment<input name="treatment"></label>
            <label>Medication<input name="medication"></label>
            <label>Follow-up date<input type="date" name="follow_up_date"></label>
            <label class="full">Notes<textarea name="notes"></textarea></label>
            <div class="full"><button class="btn primary">Save health record</button></div>
        </form>
        <?php endif; ?>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Health history</h2></div>
        <?php if (!$data['health_records']): ?><p class="empty">No health records have been entered.</p><?php endif; ?>
        <div class="table-wrap"><table><thead><tr><th>Date</th><th>Chicken</th><th>Type</th><th>Diagnosis</th><th>Treatment / medication</th><th>Follow-up</th><th>Status</th></tr></thead><tbody>
        <?php foreach (array_reverse($data['health_records']) as $record): $chicken = find_record($data['chickens'], (string) $record['chicken_id']); ?>
            <tr><td><?= e($record['observed_date']) ?></td><td><?= e($chicken['name'] ?? 'Unknown') ?> (<?= e($chicken['wingband'] ?? '') ?>)</td><td><?= e($record['record_type']) ?></td><td><?= e($record['diagnosis']) ?></td><td><?= e(trim(($record['treatment'] ?? '') . ' / ' . ($record['medication'] ?? ''), ' /')) ?></td><td><?= e($record['follow_up_date'] ?? '') ?></td><td><span class="status"><?= e($record['status']) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>
    <?php
}

function render_vaccinations(): void
{
    $data = load_data();
    $chickens = array_values(array_filter($data['chickens'], fn(array $chicken): bool => ($chicken['status'] ?? '') !== 'Archived'));
    ?>
    <section class="panel">
        <div class="panel-head"><h2>Record vaccination</h2></div>
        <?php if (!$chickens): ?><p class="empty">Add a chicken profile before recording vaccinations.</p><?php else: ?>
        <form method="post" class="form-grid">
            <input type="hidden" name="action" value="save">
            <label>Chicken<select name="chicken_id" required><?php foreach ($chickens as $chicken): ?><option value="<?= e($chicken['id']) ?>"><?= e($chicken['name']) ?> — <?= e($chicken['wingband']) ?></option><?php endforeach; ?></select></label>
            <label>Vaccine name<input name="vaccine_name" required></label>
            <label>Administered date<input type="date" name="administered_date" required></label>
            <label>Next due date<input type="date" name="next_due_date"></label>
            <label>Batch / lot number<input name="batch_number"></label>
            <label class="full">Notes<textarea name="notes"></textarea></label>
            <div class="full"><button class="btn primary">Save vaccination</button></div>
        </form>
        <?php endif; ?>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Vaccination history</h2></div>
        <?php if (!$data['vaccinations']): ?><p class="empty">No vaccination records have been entered.</p><?php endif; ?>
        <div class="table-wrap"><table><thead><tr><th>Chicken</th><th>Vaccine</th><th>Administered</th><th>Next due</th><th>Batch / lot</th><th>Notes</th></tr></thead><tbody>
        <?php foreach (array_reverse($data['vaccinations']) as $record): $chicken = find_record($data['chickens'], (string) $record['chicken_id']); ?>
            <tr><td><?= e($chicken['name'] ?? 'Unknown') ?> (<?= e($chicken['wingband'] ?? '') ?>)</td><td><?= e($record['vaccine_name']) ?></td><td><?= e($record['administered_date']) ?></td><td><?= e($record['next_due_date'] ?? '') ?></td><td><?= e($record['batch_number'] ?? '') ?></td><td><?= e($record['notes'] ?? '') ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>
    <?php
}

function render_care_records(): void
{
    $data = load_data();
    $chickens = array_values(array_filter($data['chickens'], fn(array $chicken): bool => ($chicken['status'] ?? '') !== 'Archived'));
    ?>
    <section class="panel">
        <div class="panel-head"><h2>Record daily care</h2></div>
        <?php if (!$chickens): ?><p class="empty">Add a chicken profile before recording care.</p><?php else: ?>
        <form method="post" class="form-grid">
            <input type="hidden" name="action" value="save">
            <label>Chicken<select name="chicken_id" required><?php foreach ($chickens as $chicken): ?><option value="<?= e($chicken['id']) ?>"><?= e($chicken['name']) ?> — <?= e($chicken['wingband']) ?></option><?php endforeach; ?></select></label>
            <label>Care date<input type="date" name="care_date" required></label>
            <label class="full">Care task<input name="task" placeholder="Feeding, cleaning, inspection..." required></label>
            <label class="full">Notes<textarea name="notes"></textarea></label>
            <label><span>Report an issue for follow-up</span><input type="checkbox" name="issue_reported"></label>
            <div class="full"><button class="btn primary">Save care record</button></div>
        </form>
        <?php endif; ?>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Daily care history</h2></div>
        <?php if (!$data['care_records']): ?><p class="empty">No care records have been entered.</p><?php endif; ?>
        <div class="table-wrap"><table><thead><tr><th>Date</th><th>Chicken</th><th>Task</th><th>Notes</th><th>Issue</th></tr></thead><tbody>
        <?php foreach (array_reverse($data['care_records']) as $record): $chicken = find_record($data['chickens'], (string) $record['chicken_id']); ?>
            <tr><td><?= e($record['care_date']) ?></td><td><?= e($chicken['name'] ?? 'Unknown') ?></td><td><?= e($record['task']) ?></td><td><?= e($record['notes'] ?? '') ?></td><td><?= !empty($record['issue_reported']) ? 'Follow-up needed' : 'None' ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>
    <?php
}

function render_banding_records(): void
{
    $data = load_data();
    $chickens = array_values(array_filter($data['chickens'], fn(array $chicken): bool => ($chicken['status'] ?? '') !== 'Archived'));
    ?>
    <section class="panel">
        <div class="panel-head"><h2>Record band installation or maintenance</h2></div>
        <?php if (!$chickens): ?><p class="empty">Add a chicken profile before recording band maintenance.</p><?php else: ?>
        <form method="post" class="form-grid">
            <input type="hidden" name="action" value="save">
            <label>Chicken<select name="chicken_id" required><?php foreach ($chickens as $chicken): ?><option value="<?= e($chicken['id']) ?>"><?= e($chicken['name']) ?> — <?= e($chicken['wingband']) ?> / <?= e($chicken['legband']) ?></option><?php endforeach; ?></select></label>
            <label>Band type<select name="band_type" required><option>Wingband</option><option>Legband</option></select></label>
            <label>Action<select name="band_action" required><option>Installed</option><option>Replaced</option><option>Inspected</option></select></label>
            <label>Band number<input name="band_number" required></label>
            <label>Date<input type="date" name="action_date" required></label>
            <label class="full">Notes<textarea name="notes"></textarea></label>
            <div class="full"><button class="btn primary">Save maintenance record</button></div>
        </form>
        <?php endif; ?>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Current bands and maintenance history</h2></div>
        <div class="table-wrap"><table><thead><tr><th>Chicken</th><th>Wingband</th><th>Legband</th><th>Last action</th><th>Date</th><th>Notes</th></tr></thead><tbody>
        <?php foreach ($data['banding_records'] as $record): $chicken = find_record($data['chickens'], (string) $record['chicken_id']); ?>
            <tr><td><?= e($chicken['name'] ?? 'Unknown') ?></td><td><?= e($chicken['wingband'] ?? '') ?></td><td><?= e($chicken['legband'] ?? '') ?></td><td><?= e($record['band_type'] . ' ' . $record['band_action'] . ': ' . $record['band_number']) ?></td><td><?= e($record['action_date']) ?></td><td><?= e($record['notes'] ?? '') ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php if (!$data['banding_records']): ?><p class="empty">No banding records have been entered.</p><?php endif; ?>
    </section>
    <?php
}

function render_sales(string $role): void
{
    $data = load_data();
    $available = array_values(array_filter($data['chickens'], fn(array $c): bool => ($c['status'] ?? '') === 'Available'));
    ?>
    <section class="panel"><div class="panel-head"><h2>Record sale</h2></div><form method="post" class="form-grid"><input type="hidden" name="action" value="save"><label>Customer<select name="customer_id" required><?php foreach ($data['customers'] as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></label><label>Chicken<select name="chicken_id" required><?php foreach ($available as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['name']) ?> — <?= e($c['wingband']) ?></option><?php endforeach; ?></select></label><label>Sale date<input type="date" name="sale_date" required></label><label>Price<input type="number" step=".01" min="0" name="price" required></label><label>Payment method<select name="payment_method"><option>Cash</option><option>Bank transfer</option><option>GCash</option></select></label><label class="full">Notes<textarea name="notes"></textarea></label><div class="full"><button class="btn primary">Save sale</button></div></form></section>
    <section class="panel"><div class="panel-head"><h2>Sales history</h2></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Customer</th><th>Chicken</th><th>Price</th><th>Payment</th></tr></thead><tbody><?php foreach ($data['sales'] as $s): $c = find_record($data['customers'], (string) $s['customer_id']); $ch = find_record($data['chickens'], (string) $s['chicken_id']); ?><tr><td><?= e($s['sale_date']) ?></td><td><?= e($c['name'] ?? 'Unknown') ?></td><td><?= e($ch['name'] ?? 'Unknown') ?></td><td><?= e($data['settings']['currency'] ?? 'PHP') ?> <?= number_format((float) $s['price'], 2) ?></td><td><?= e($s['payment_method']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <?php
}

function render_customers(string $role): void
{
    $data = load_data();
    ?>
    <?php if (role_can_write_module($role, 'customers')): ?><section class="panel"><div class="panel-head"><h2>Add customer</h2></div><form method="post" class="form-grid"><input type="hidden" name="action" value="save"><label>Name<input name="name" required></label><label>Phone<input name="phone"></label><label>Email<input type="email" name="email"></label><label class="full">Address<textarea name="address"></textarea></label><div class="full"><button class="btn primary">Save customer</button></div></form></section><?php endif; ?>
    <section class="panel"><div class="panel-head"><h2>Customers</h2></div><div class="table-wrap"><table><thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Address</th></tr></thead><tbody><?php foreach ($data['customers'] as $c): ?><tr><td><?= e($c['name']) ?></td><td><?= e($c['phone']) ?></td><td><?= e($c['email']) ?></td><td><?= e($c['address']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <?php
}

function render_reports(string $role): void
{
    $data = load_data();
    ?>
    <section class="report-grid">
        <article class="report-card"><h3>Chicken list</h3><p><?= count($data['chickens']) ?> profiles</p><button class="btn secondary" onclick="window.print()">Print / PDF</button></article>
        <article class="report-card"><h3>Breeding history</h3><p><?= count($data['breeding']) ?> records</p><button class="btn secondary" onclick="window.print()">Print / PDF</button></article>
        <article class="report-card"><h3>Chick report</h3><p><?= array_sum(array_column($data['hatches'], 'chick_count')) ?> chicks hatched</p><button class="btn secondary" onclick="window.print()">Print / PDF</button></article>
        <article class="report-card"><h3>Inventory report</h3><p><?= count($data['inventory']) ?> items</p><button class="btn secondary" onclick="window.print()">Print / PDF</button></article>
        <article class="report-card"><h3>Sales report</h3><p><?= count($data['sales']) ?> sales</p><button class="btn secondary" onclick="window.print()">Print / PDF</button></article>
    </section>
    <section class="panel print-only"><h2>Farm report summary</h2><p><?= e($data['settings']['farm_name'] ?? 'Farm') ?> — <?= date('Y-m-d') ?></p></section>
    <?php
}

function render_users(string $role): void
{
    $data = load_data();
    $managerRoles = ['staff', 'caretaker', 'veterinarian', 'hatchery_technician', 'inventory_feed_clerk', 'customer_support', 'wingband_maintenance'];
    $users = $role === 'employee_manager'
        ? array_values(array_filter($data['users'], fn(array $user): bool => in_array($user['role'] ?? '', $managerRoles, true) || ($user['id'] ?? '') === (current_user()['id'] ?? '')))
        : $data['users'];
    $isManager = $role === 'employee_manager';
    ?>
    <section class="panel"><div class="panel-head"><h2><?= $isManager ? 'Create employee account' : 'Create user account' ?></h2></div><form method="post" class="form-grid"><input type="hidden" name="action" value="save"><label>Name<input name="name" required></label><label>Username<input name="username" required></label><label>Email<input type="email" name="email" required></label><label>Role<select name="role"><?php if ($isManager): ?><?php foreach ($managerRoles as $managedRole): ?><option value="<?= e($managedRole) ?>"><?= e(role_label($managedRole)) ?></option><?php endforeach; ?><?php else: ?><?php foreach (['admin', 'staff', 'employee_manager', 'caretaker', 'veterinarian', 'hatchery_technician', 'inventory_feed_clerk', 'customer_support', 'wingband_maintenance', 'guest'] as $availableRole): ?><option value="<?= e($availableRole) ?>"><?= e(role_label($availableRole)) ?></option><?php endforeach; ?><?php endif; ?></select></label><label>Password<input type="password" name="password" minlength="8" required></label><div class="full"><button class="btn primary">Create account</button></div></form></section>
    <section class="panel"><div class="panel-head"><h2><?= $isManager ? 'Employee accounts' : 'User accounts' ?></h2></div><div class="table-wrap"><table><thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Actions</th></tr></thead><tbody><?php foreach ($users as $u): $canDelete = $role === 'admin' || ($isManager && in_array($u['role'] ?? '', $managerRoles, true) && ($u['id'] ?? '') !== (current_user()['id'] ?? '')); ?><tr><td><?= e($u['name']) ?></td><td><?= e($u['username']) ?></td><td><?= e($u['email']) ?></td><td><?= e(role_label((string) $u['role'])) ?></td><td><?php if ($canDelete): ?><form method="post"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($u['id']) ?>"><button class="btn danger" data-confirm="Delete this account?">Delete</button></form><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <?php
}

function render_settings(string $role): void
{
    $data = load_data();
    $s = $data['settings'];
    ?>
    <section class="panel"><div class="panel-head"><h2>System settings</h2></div><form method="post" class="form-grid"><input type="hidden" name="action" value="save"><label>Farm name<input name="farm_name" value="<?= e($s['farm_name'] ?? '') ?>"></label><label>Currency<input name="currency" value="<?= e($s['currency'] ?? 'PHP') ?>"></label><label><span>Low-stock alerts</span><input type="checkbox" name="low_stock_alert" <?= !empty($s['low_stock_alert']) ? 'checked' : '' ?>></label><label><span>Notifications</span><input type="checkbox" name="notifications" <?= !empty($s['notifications']) ? 'checked' : '' ?>></label><div class="full"><button class="btn primary">Save settings</button></div></form></section>
    <?php
}

function render_archive(string $role): void
{
    $data = load_data();
    $active = array_filter($data['chickens'], fn(array $c): bool => in_array($c['status'] ?? '', ['Sold', 'Deceased'], true));
    $archived = array_filter($data['chickens'], fn(array $c): bool => ($c['status'] ?? '') === 'Archived');
    ?>
    <section class="panel"><div class="panel-head"><h2>Ready to archive</h2></div><div class="table-wrap"><table><thead><tr><th>Chicken</th><th>Wingband</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach ($active as $c): ?><tr><td><?= e($c['name']) ?></td><td><?= e($c['wingband']) ?></td><td><?= e($c['status']) ?></td><td><form method="post"><input type="hidden" name="action" value="archive"><input type="hidden" name="id" value="<?= e($c['id']) ?>"><button class="btn secondary">Archive</button></form></td></tr><?php endforeach; ?></tbody></table></div></section>
    <section class="panel"><div class="panel-head"><h2>Archived records</h2></div><div class="table-wrap"><table><thead><tr><th>Chicken</th><th>Wingband</th><th>Archived at</th><th>Action</th></tr></thead><tbody><?php foreach ($archived as $c): ?><tr><td><?= e($c['name']) ?></td><td><?= e($c['wingband']) ?></td><td><?= e($c['archived_at'] ?? '') ?></td><td><form method="post"><input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="<?= e($c['id']) ?>"><button class="btn secondary">Restore</button></form></td></tr><?php endforeach; ?></tbody></table></div></section>
    <?php
}

function render_notifications(string $role): void
{
    $data = load_data();
    $today = date('Y-m-d');
    $low = array_filter($data['inventory'], fn(array $i): bool => (int) $i['quantity'] <= (int) $i['reorder_level']);
    $hatches = array_filter($data['breeding'], fn(array $b): bool => !empty($b['expected_hatch']) && $b['expected_hatch'] <= $today);
    ?>
    <section class="panel"><div class="panel-head"><h2>Alerts</h2></div><?php if (!$low && !$hatches): ?><p class="empty">No current alerts.</p><?php endif; ?><?php foreach ($low as $i): ?><div class="alert error">Low stock: <?= e($i['name']) ?> has <?= e($i['quantity']) ?> <?= e($i['unit']) ?> remaining.</div><?php endforeach; ?><?php foreach ($hatches as $b): ?><div class="alert success">Expected hatch date reached for breeding pair <?= e($b['id']) ?>.</div><?php endforeach; ?></section>
    <?php
}

function render_backup(string $role): void
{
    $data = load_data();
    ?>
    <section class="panel">
        <div class="panel-head"><h2>Create backup</h2></div>
        <p>Save a complete JSON snapshot of farm records for recovery.</p>
        <form method="post"><input type="hidden" name="action" value="create"><button class="btn primary">Create backup now</button></form>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Backup history</h2></div>
        <div class="table-wrap"><table><thead><tr><th>File</th><th>Created by</th><th>Created at</th></tr></thead><tbody>
        <?php foreach (array_reverse($data['backups'] ?? []) as $backup): ?><tr><td><?= e($backup['file']) ?></td><td><?= e($backup['created_by']) ?></td><td><?= e($backup['created_at']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </section>
    <?php
}

handle_module_post($module, $role);
render_header($title, $role, $active);

match ($module) {
    'dashboard' => match ($role) {
        'admin' => render_dashboard($role),
        'veterinarian' => render_veterinarian_dashboard(),
        default => render_role_dashboard($role),
    },
    'chickens' => render_chickens($role),
    'pedigree' => render_pedigree($role),
    'breeding' => render_breeding($role),
    'chicks' => render_chicks($role),
    'inventory' => render_inventory($role),
    'health' => render_health_records(),
    'vaccinations' => render_vaccinations(),
    'care' => render_care_records(),
    'banding' => render_banding_records(),
    'sales' => render_sales($role),
    'customers' => render_customers($role),
    'reports' => render_reports($role),
    'users' => render_users($role),
    'settings' => render_settings($role),
    'archive' => render_archive($role),
    'notifications' => render_notifications($role),
    'backup' => render_backup($role),
    default => print('<p>Module not found.</p>'),
};

render_footer();
