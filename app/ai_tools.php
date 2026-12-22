<?php
/**
 * The lookups Ask Seyal may use (see app/ai.php). Each one:
 *   - runs as the signed-in person, inside the same access rules as the screens
 *     (project_scope() for projects and tasks, team_member_ids() for people);
 *   - checks its arguments and uses prepared statements only;
 *   - returns small arrays (ids, names, numbers, links), never raw rows.
 * The my_* lookups read only the signed-in person's own leave, payslips, claims and loans: they take no
 * person argument, so nobody can reach anyone else's HR records through them. Employee records (ID, bank,
 * documents), other people's salaries and chat messages are never available.
 */
declare(strict_types=1);

const AI_ROW_LIMIT = 60;

/** Tool schemas (JSON Schema, kept to the subset all providers accept). */
function ai_tool_defs(): array
{
    $period = [
        'type' => 'string',
        'enum' => ['today', 'yesterday', 'this_week', 'last_week', 'this_month', 'last_month', 'last_3m', 'this_year', 'custom'],
        'description' => 'Date range. Use custom with from/to for anything else. Default this_month.',
    ];
    $date = fn(string $d) => ['type' => 'string', 'description' => $d . ' (YYYY-MM-DD)'];
    $person = ['type' => 'integer', 'description' => 'Person id from find_people.'];
    return [
        [
            'name' => 'find_people',
            'description' => 'Find people by (part of) their name, or list everyone the user may see. Returns ids to use in other lookups.',
            'parameters' => ['type' => 'object', 'properties' => [
                'name' => ['type' => 'string', 'description' => 'Part of the name. Leave out to list everyone.'],
                'department' => ['type' => 'string', 'description' => 'Part of a department name.'],
            ]],
        ],
        [
            'name' => 'list_projects',
            'description' => 'Projects with status, manager, target date, weighted progress %, overdue task count and health (green/amber/red/grey/done, forecast finish date, reason). Use for "which projects are behind / at risk / late".',
            'parameters' => ['type' => 'object', 'properties' => [
                'status' => ['type' => 'string', 'enum' => ['open', 'all', 'planning', 'active', 'on_hold', 'completed', 'cancelled'], 'description' => 'open = planning, active or on hold (default).'],
                'health' => ['type' => 'string', 'enum' => ['any', 'red', 'amber', 'green', 'grey', 'done', 'at_risk'], 'description' => 'at_risk = red or amber. Default any.'],
                'search' => ['type' => 'string', 'description' => 'Part of the project name or code.'],
                'manager_id' => $person,
                'department' => ['type' => 'string', 'description' => 'Part of a department name.'],
            ]],
        ],
        [
            'name' => 'find_tasks',
            'description' => 'Tasks with project, assignee, status, priority, due date and weightage. Use for open, overdue, blocked or upcoming work.',
            'parameters' => ['type' => 'object', 'properties' => [
                'assignee_id' => $person,
                'project_id' => ['type' => 'integer', 'description' => 'Project id from list_projects.'],
                'status' => ['type' => 'string', 'enum' => ['open', 'all', 'todo', 'in_progress', 'review', 'blocked', 'done'], 'description' => 'open = not done (default).'],
                'due' => ['type' => 'string', 'enum' => ['any', 'overdue', 'today', 'week', 'later', 'none'], 'description' => 'week = next 7 days. Default any.'],
                'priority' => ['type' => 'string', 'enum' => ['any', 'low', 'medium', 'high', 'urgent']],
                'search' => ['type' => 'string', 'description' => 'Words in the title or description.'],
                'completed_period' => array_merge($period, ['description' => 'Only tasks completed in this range (use with status done).']),
                'from' => $date('Start for custom'),
                'to' => $date('End for custom'),
            ]],
        ],
        [
            'name' => 'team_day',
            'description' => 'For one date: each person\'s work day status (open, closed, auto_closed, missed, leave, not_started), start and close time, hours, AI minutes and blockers logged.',
            'parameters' => ['type' => 'object', 'properties' => [
                'date' => $date('Day to show, default today'),
                'person_id' => $person,
            ]],
        ],
        [
            'name' => 'attendance_summary',
            'description' => 'Per person for a period: days worked, on leave, missed, auto-closed and late starts, with the dates of leave and missed days.',
            'parameters' => ['type' => 'object', 'properties' => [
                'period' => $period, 'from' => $date('Start for custom'), 'to' => $date('End for custom'),
                'person_id' => $person,
            ]],
        ],
        [
            'name' => 'work_hours',
            'description' => 'Hours logged in daily work for a period, grouped by person, project or task.',
            'parameters' => ['type' => 'object', 'properties' => [
                'period' => $period, 'from' => $date('Start for custom'), 'to' => $date('End for custom'),
                'group_by' => ['type' => 'string', 'enum' => ['person', 'project', 'task'], 'description' => 'Default person.'],
                'person_id' => $person,
                'project_id' => ['type' => 'integer', 'description' => 'Project id from list_projects.'],
            ]],
        ],
        [
            'name' => 'person_performance',
            'description' => 'One person\'s performance for a period: tasks done, on-time %, rated quality and score, hours, attendance, AI use and weekly review ratings.',
            'parameters' => ['type' => 'object', 'properties' => [
                'person_id' => $person,
                'period' => $period, 'from' => $date('Start for custom'), 'to' => $date('End for custom'),
            ], 'required' => ['person_id']],
        ],
        [
            'name' => 'ai_usage',
            'description' => 'How much AI tools were used in daily work for a period: entries using AI, AI minutes and time saved, grouped by person, department or AI tool.',
            'parameters' => ['type' => 'object', 'properties' => [
                'period' => $period, 'from' => $date('Start for custom'), 'to' => $date('End for custom'),
                'group_by' => ['type' => 'string', 'enum' => ['person', 'department', 'tool'], 'description' => 'Default person.'],
                'person_id' => $person,
            ]],
        ],
        [
            'name' => 'team_leave',
            'description' => 'Approved and waiting leave of the people the user may see (their team), for a period: who, type, dates, days and status. Use for "who is on leave next week".',
            'parameters' => ['type' => 'object', 'properties' => [
                'period' => array_merge($period, ['enum' => array_merge($period['enum'], ['next_week', 'next_month']), 'description' => 'Date range. Default this_month.']),
                'from' => $date('Start for custom'), 'to' => $date('End for custom'),
                'person_id' => $person,
            ]],
        ],
        [
            'name' => 'my_leave',
            'description' => 'The user\'s OWN leave: balance of each leave type this leave year (credited, taken, waiting, available) and their leave requests. Only ever the user\'s own.',
            'parameters' => ['type' => 'object', 'properties' => [
                'year' => ['type' => 'integer', 'description' => 'Leave year (the year it starts in). Default the current one.'],
            ]],
        ],
        [
            'name' => 'my_payslips',
            'description' => 'The user\'s OWN payslips (published months only): paid and unpaid days, gross pay, deductions and net pay, with links. Only ever the user\'s own.',
            'parameters' => ['type' => 'object', 'properties' => [
                'months' => ['type' => 'integer', 'description' => 'How many recent months, 1-24. Default 12.'],
            ]],
        ],
        [
            'name' => 'my_claims_and_loans',
            'description' => 'The user\'s OWN expense claims (date, category, amount, status) and loans or salary advances (amount, monthly repayment, repaid, left to repay, status). Only ever the user\'s own.',
            'parameters' => ['type' => 'object', 'properties' => [
                'period' => array_merge($period, ['description' => 'Claims dated in this range. Default this_year.']),
                'from' => $date('Start for custom'), 'to' => $date('End for custom'),
            ]],
        ],
    ];
}

function ai_run_tool(string $name, array $args): array
{
    return match ($name) {
        'find_people'        => ai_tool_find_people($args),
        'list_projects'      => ai_tool_list_projects($args),
        'find_tasks'         => ai_tool_find_tasks($args),
        'team_day'           => ai_tool_team_day($args),
        'attendance_summary' => ai_tool_attendance($args),
        'work_hours'         => ai_tool_work_hours($args),
        'person_performance' => ai_tool_person_performance($args),
        'ai_usage'           => ai_tool_ai_usage($args),
        'team_leave'         => ai_tool_team_leave($args),
        'my_leave'           => ai_tool_my_leave($args),
        'my_payslips'        => ai_tool_my_payslips($args),
        'my_claims_and_loans' => ai_tool_my_claims_loans($args),
        default              => ['error' => 'Unknown lookup.'],
    };
}

/* ---------- Argument helpers ---------- */

function ai_arg_str(array $a, string $k, int $max = 100): string
{
    return is_scalar($a[$k] ?? null) ? mb_substr(trim((string)$a[$k]), 0, $max) : '';
}

function ai_arg_int(array $a, string $k): ?int
{
    return isset($a[$k]) && is_numeric($a[$k]) && (int)$a[$k] > 0 ? (int)$a[$k] : null;
}

function ai_arg_enum(array $a, string $k, array $allowed, string $default): string
{
    $v = ai_arg_str($a, $k, 30);
    return in_array($v, $allowed, true) ? $v : $default;
}

function ai_arg_date(array $a, string $k): ?string
{
    $v = ai_arg_str($a, $k, 10);
    $d = DateTime::createFromFormat('Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $v : null;
}

/** [from, to] from period / from / to arguments. */
function ai_arg_period(array $a, string $key = 'period'): array
{
    $p = ai_arg_str($a, $key, 20) ?: 'this_month';
    if ($p === 'next_week') {
        $mon = date('Y-m-d', strtotime('monday next week'));
        return [$mon, date('Y-m-d', strtotime($mon . ' +6 days'))];
    }
    if ($p === 'next_month') {
        $first = date('Y-m-01', strtotime('first day of next month'));
        return [$first, date('Y-m-t', strtotime($first))];
    }
    if ($p === 'today') {
        return [today(), today()];
    }
    if ($p === 'yesterday') {
        $y = date('Y-m-d', strtotime('-1 day'));
        return [$y, $y];
    }
    if (!isset(period_options()[$p])) {
        $p = 'this_month';
    }
    [$from, $to] = period_range($p, ai_arg_date($a, 'from'), ai_arg_date($a, 'to'));
    return $from > $to ? [$to, $from] : [$from, $to];
}

function ai_like(string $s): string
{
    return '%' . addcslashes($s, '%_\\') . '%';
}

/** People whose work the user may see: their team (by reporting line / department / view-all) plus themselves. */
function ai_visible_people(): array
{
    return array_values(array_unique(array_merge([uid()], team_member_ids())));
}

/** The person argument if the user may see them; [null, error] otherwise. */
function ai_arg_person(array $a, string $k = 'person_id'): array
{
    $id = ai_arg_int($a, $k);
    if ($id === null) {
        return [null, null];
    }
    if (!in_array($id, ai_visible_people(), true)) {
        return [null, ['error' => 'That person is not in the people this user can see.']];
    }
    return [$id, null];
}

/** Cap a list and say how many were left out. */
function ai_cap(array $list, string $key = 'rows'): array
{
    $out = [$key => array_slice($list, 0, AI_ROW_LIMIT), 'count' => count($list)];
    if (count($list) > AI_ROW_LIMIT) {
        $out['note'] = 'Only the first ' . AI_ROW_LIMIT . ' are listed. Ask a narrower question to see the rest.';
    }
    return $out;
}

function ai_person_url(int $id): ?string
{
    if ($id === uid()) {
        return url('performance', ['a' => 'mine']);
    }
    if (can_view_performance($id)) {
        return url('performance', ['a' => 'person', 'id' => $id]);
    }
    return can('users.view') ? url('users', ['a' => 'view', 'id' => $id]) : null;
}

/* ---------- Lookups ---------- */

function ai_tool_find_people(array $a): array
{
    $ids = ai_visible_people();
    $params = $ids;
    $where = ['u.is_active = 1', 'u.id IN (' . in_list($ids) . ')'];
    if (($name = ai_arg_str($a, 'name')) !== '') {
        $where[] = 'u.name LIKE ?';
        $params[] = ai_like($name);
    }
    if (($dept = ai_arg_str($a, 'department')) !== '') {
        $where[] = 'd.name LIKE ?';
        $params[] = ai_like($dept);
    }
    $list = [];
    foreach (rows('SELECT u.id, u.name, u.designation, d.name AS department, m.name AS reports_to
                   FROM users u LEFT JOIN departments d ON d.id = u.department_id LEFT JOIN users m ON m.id = u.reports_to
                   WHERE ' . implode(' AND ', $where) . ' ORDER BY u.name', $params) as $r) {
        $list[] = ['id' => (int)$r['id'], 'name' => $r['name'], 'designation' => $r['designation'], 'department' => $r['department'],
                   'reports_to' => $r['reports_to'], 'url' => ai_person_url((int)$r['id'])];
    }
    return ai_cap($list, 'people');
}

function ai_tool_list_projects(array $a): array
{
    [$scope, $params] = project_scope('p');
    $where = [$scope];
    $status = ai_arg_enum($a, 'status', ['open', 'all', 'planning', 'active', 'on_hold', 'completed', 'cancelled'], 'open');
    if ($status === 'open') {
        $where[] = "p.status IN ('planning','active','on_hold')";
    } elseif ($status !== 'all') {
        $where[] = 'p.status = ?';
        $params[] = $status;
    }
    if (($s = ai_arg_str($a, 'search')) !== '') {
        $where[] = '(p.name LIKE ? OR p.code LIKE ?)';
        array_push($params, ai_like($s), ai_like($s));
    }
    if ($m = ai_arg_int($a, 'manager_id')) {
        $where[] = 'p.manager_id = ?';
        $params[] = $m;
    }
    if (($dept = ai_arg_str($a, 'department')) !== '') {
        $where[] = 'd.name LIKE ?';
        $params[] = ai_like($dept);
    }
    $projects = rows('SELECT p.*, m.name AS manager_name, c.name AS client_name, d.name AS department_name
                      FROM projects p LEFT JOIN users m ON m.id = p.manager_id LEFT JOIN clients c ON c.id = p.client_id
                      LEFT JOIN departments d ON d.id = p.department_id
                      WHERE ' . implode(' AND ', $where) . ' ORDER BY p.name LIMIT 300', $params);
    $health = project_health($projects);
    $want = ai_arg_enum($a, 'health', ['any', 'red', 'amber', 'green', 'grey', 'done', 'at_risk'], 'any');
    $order = ['red' => 0, 'amber' => 1, 'grey' => 2, 'green' => 3, 'done' => 4];
    $list = [];
    foreach ($projects as $p) {
        $h = $health[(int)$p['id']];
        if ($want !== 'any' && ($want === 'at_risk' ? !in_array($h['rag'], ['red', 'amber'], true) : $h['rag'] !== $want)) {
            continue;
        }
        $list[] = [
            'id' => (int)$p['id'], 'code' => $p['code'], 'name' => $p['name'], 'status' => $p['status'],
            'manager' => $p['manager_name'], 'client' => $p['client_name'], 'department' => $p['department_name'],
            'start_date' => $p['start_date'], 'target_date' => $p['target_date'],
            'progress_pct' => $h['pct'], 'tasks' => $h['total'], 'tasks_done' => $h['done'], 'overdue_tasks' => $h['overdue'],
            'health' => $h['rag'], 'health_reason' => $h['reason'], 'forecast_finish' => $h['forecast'],
            'url' => url('projects', ['a' => 'view', 'id' => $p['id']]),
        ];
    }
    usort($list, fn($x, $y) => [$order[$x['health']] ?? 9, $x['name']] <=> [$order[$y['health']] ?? 9, $y['name']]);
    return ai_cap($list, 'projects');
}

function ai_tool_find_tasks(array $a): array
{
    [$scope, $params] = project_scope('p');
    $where = [$scope];
    if ($pid = ai_arg_int($a, 'project_id')) {
        $where[] = 't.project_id = ?';
        $params[] = $pid;
    }
    if ($aid = ai_arg_int($a, 'assignee_id')) {
        $where[] = 't.assignee_id = ?';
        $params[] = $aid;
    }
    $status = ai_arg_enum($a, 'status', ['open', 'all', 'todo', 'in_progress', 'review', 'blocked', 'done'], 'open');
    if ($status === 'open') {
        $where[] = "t.status <> 'done'";
    } elseif ($status !== 'all') {
        $where[] = 't.status = ?';
        $params[] = $status;
    }
    $due = ai_arg_enum($a, 'due', ['any', 'overdue', 'today', 'week', 'later', 'none'], 'any');
    if ($due !== 'any' && ($cond = due_filter_sql([$due], $params, 't'))) {
        $where[] = $cond;
    }
    $prio = ai_arg_enum($a, 'priority', ['any', 'low', 'medium', 'high', 'urgent'], 'any');
    if ($prio !== 'any') {
        $where[] = 't.priority = ?';
        $params[] = $prio;
    }
    if (($cond = search_filter_sql(ai_arg_str($a, 'search'), $params, 't'))) {
        $where[] = $cond;
    }
    if (ai_arg_str($a, 'completed_period') !== '') {
        [$from, $to] = ai_arg_period($a, 'completed_period');
        $where[] = 't.completed_at BETWEEN ? AND ?';
        array_push($params, $from . ' 00:00:00', $to . ' 23:59:59');
    }
    $list = [];
    foreach (rows('SELECT t.id, t.title, t.status, t.priority, t.due_date, t.weightage, t.completed_at, t.parent_id,
                          p.id AS project_id, p.name AS project_name, u.name AS assignee
                   FROM tasks t JOIN projects p ON p.id = t.project_id LEFT JOIN users u ON u.id = t.assignee_id
                   WHERE ' . implode(' AND ', $where) . '
                   ORDER BY t.due_date IS NULL, t.due_date, FIELD(t.priority, \'urgent\', \'high\', \'medium\', \'low\'), t.id
                   LIMIT 500', $params) as $t) {
        $list[] = [
            'id' => (int)$t['id'], 'title' => $t['title'], 'project' => $t['project_name'], 'project_id' => (int)$t['project_id'],
            'assignee' => $t['assignee'], 'status' => $t['status'], 'priority' => $t['priority'], 'due_date' => $t['due_date'],
            'weightage' => (int)$t['weightage'], 'completed_at' => $t['completed_at'], 'is_subtask' => (bool)$t['parent_id'],
            'url' => url('tasks', ['a' => 'view', 'id' => $t['id']]),
        ];
    }
    return ai_cap($list, 'tasks') + ['today' => today()];
}

/** People expected to log their day, among those the user may see. */
function ai_daylog_people(?int $only = null): array
{
    $visible = ai_visible_people();
    $out = [];
    foreach (daylog_required_users() as $u) {
        $id = (int)$u['id'];
        if (in_array($id, $visible, true) && ($only === null || $only === $id)) {
            $out[$id] = $u['name'];
        }
    }
    return $out;
}

function ai_tool_team_day(array $a): array
{
    [$only, $err] = ai_arg_person($a);
    if ($err) {
        return $err;
    }
    $date = ai_arg_date($a, 'date') ?? today();
    $people = ai_daylog_people($only);
    $list = [];
    foreach (team_day_rows(array_keys($people), $date) as $r) {
        $list[] = [
            'person' => $r['name'], 'person_id' => (int)$r['user_id'],
            'status' => $r['status'] ?: 'not_started',
            'started' => $r['started_at'] ? substr($r['started_at'], 11, 5) : null,
            'closed' => $r['closed_at'] ? substr($r['closed_at'], 11, 5) : null,
            'hours' => round((float)$r['hours'], 2), 'ai_minutes' => (int)$r['ai_minutes'],
            'entries' => (int)$r['entries'], 'blockers' => (int)$r['blockers'],
            'url' => $r['day_id'] ? url('team', ['a' => 'day', 'id' => $r['day_id']]) : null,
        ];
    }
    $holiday = holidays()[$date] ?? null;
    return ai_cap($list, 'people') + ['date' => $date, 'holiday' => $holiday, 'late_after' => time_setting('remind_start_time', '11:00')];
}

function ai_tool_attendance(array $a): array
{
    [$only, $err] = ai_arg_person($a);
    if ($err) {
        return $err;
    }
    [$from, $to] = ai_arg_period($a);
    $people = ai_daylog_people($only);
    if (!$people) {
        return ['people' => [], 'from' => $from, 'to' => $to];
    }
    $late = time_setting('remind_start_time', '11:00') . ':00';
    $stats = [];
    foreach (rows("SELECT user_id, work_date, status, started_at FROM work_days
                   WHERE user_id IN (" . in_list(array_keys($people)) . ") AND work_date BETWEEN ? AND ? ORDER BY work_date",
                  array_merge(array_keys($people), [$from, $to])) as $d) {
        $s = &$stats[(int)$d['user_id']];
        $s ??= ['worked' => 0, 'leave' => 0, 'missed' => 0, 'auto_closed' => 0, 'late' => 0, 'leave_dates' => [], 'missed_dates' => []];
        if (in_array($d['status'], ['open', 'closed', 'auto_closed'], true)) {
            $s['worked']++;
        }
        if ($d['status'] === 'auto_closed') {
            $s['auto_closed']++;
        }
        if ($d['status'] === 'leave') {
            $s['leave']++;
            $s['leave_dates'][] = $d['work_date'];
        }
        if ($d['status'] === 'missed') {
            $s['missed']++;
            $s['missed_dates'][] = $d['work_date'];
        }
        if ($d['started_at'] && substr($d['started_at'], 11) > $late) {
            $s['late']++;
        }
        unset($s);
    }
    $list = [];
    foreach ($people as $id => $name) {
        $s = $stats[$id] ?? ['worked' => 0, 'leave' => 0, 'missed' => 0, 'auto_closed' => 0, 'late' => 0, 'leave_dates' => [], 'missed_dates' => []];
        $list[] = ['person' => $name, 'person_id' => $id, 'days_worked' => $s['worked'], 'days_leave' => $s['leave'],
                   'days_missed' => $s['missed'], 'days_auto_closed' => $s['auto_closed'], 'late_starts' => $s['late'],
                   'leave_dates' => $s['leave_dates'], 'missed_dates' => $s['missed_dates']];
    }
    return ai_cap($list, 'people') + ['from' => $from, 'to' => $to, 'working_days' => working_days_between($from, min($to, today())), 'late_after' => substr($late, 0, 5)];
}

function ai_tool_work_hours(array $a): array
{
    [$only, $err] = ai_arg_person($a);
    if ($err) {
        return $err;
    }
    [$from, $to] = ai_arg_period($a);
    $group = ai_arg_enum($a, 'group_by', ['person', 'project', 'task'], 'person');
    $ids = $only ? [$only] : ai_visible_people();
    $params = array_merge($ids, [$from, $to]);
    $where = ['wl.user_id IN (' . in_list($ids) . ')', 'wd.work_date BETWEEN ? AND ?'];
    // Project and task names only for projects the user may see.
    [$scope, $sp] = project_scope('p');
    if ($pid = ai_arg_int($a, 'project_id')) {
        $where[] = 't.project_id = ? AND ' . $scope;
        $params = array_merge($params, [$pid], $sp);
    }
    $join = 'FROM work_logs wl JOIN work_days wd ON wd.id = wl.work_day_id JOIN users u ON u.id = wl.user_id
             LEFT JOIN tasks t ON t.id = wl.task_id LEFT JOIN projects p ON p.id = t.project_id';
    $sel = match ($group) {
        'project' => "CASE WHEN p.id IS NULL THEN NULL WHEN $scope THEN p.id END AS gid, CASE WHEN p.id IS NULL THEN '(no task)' WHEN $scope THEN p.name ELSE '(other project)' END AS label",
        'task'    => "CASE WHEN $scope THEN t.id END AS gid, CASE WHEN t.id IS NULL THEN '(no task)' WHEN $scope THEN t.title ELSE '(other project)' END AS label",
        default   => 'u.id AS gid, u.name AS label',
    };
    $selParams = match ($group) {
        'project', 'task' => array_merge($sp, $sp),
        default => [],
    };
    $list = [];
    foreach (rows("SELECT $sel, SUM(wl.hours) AS hours, COUNT(*) AS entries $join WHERE " . implode(' AND ', $where) .
                  ' GROUP BY gid, label ORDER BY hours DESC', array_merge($selParams, $params)) as $r) {
        $item = ['name' => $r['label'], 'hours' => round((float)$r['hours'], 2), 'entries' => (int)$r['entries']];
        if ($r['gid']) {
            $item['url'] = match ($group) {
                'project' => url('projects', ['a' => 'view', 'id' => $r['gid']]),
                'task' => url('tasks', ['a' => 'view', 'id' => $r['gid']]),
                default => ai_person_url((int)$r['gid']),
            };
        }
        $list[] = $item;
    }
    return ai_cap($list, 'rows') + ['from' => $from, 'to' => $to, 'group_by' => $group, 'total_hours' => round(array_sum(array_column($list, 'hours')), 2)];
}

function ai_tool_person_performance(array $a): array
{
    $id = ai_arg_int($a, 'person_id');
    if ($id === null || ($id !== uid() && !can_view_performance($id))) {
        return ['error' => 'That person is not in the people this user can see.'];
    }
    [$from, $to] = ai_arg_period($a);
    $name = (string)val('SELECT name FROM users WHERE id = ?', [$id]);
    return ['person' => $name, 'person_id' => $id, 'url' => ai_person_url($id)] + person_metrics($id, $from, $to)
        + ['note' => 'score and avg_quality come from manager task ratings (quality 1-5); on_time_pct counts tasks finished by their due date; minutes are AI time.'];
}

function ai_tool_ai_usage(array $a): array
{
    [$only, $err] = ai_arg_person($a);
    if ($err) {
        return $err;
    }
    [$from, $to] = ai_arg_period($a);
    $group = ai_arg_enum($a, 'group_by', ['person', 'department', 'tool'], 'person');
    $ids = $only ? [$only] : ai_visible_people();
    $params = array_merge($ids, [$from, $to]);
    $base = 'FROM work_logs wl JOIN work_days wd ON wd.id = wl.work_day_id JOIN users u ON u.id = wl.user_id
             LEFT JOIN departments d ON d.id = u.department_id
             WHERE wl.user_id IN (' . in_list($ids) . ') AND wd.work_date BETWEEN ? AND ?';
    if ($group === 'tool') {
        $sql = 'SELECT a.name AS label, COUNT(*) AS ai_entries, SUM(wl.ai_minutes) AS ai_minutes, SUM(wl.time_saved_minutes) AS saved_minutes
                FROM work_log_ai_tools x JOIN ai_tools a ON a.id = x.ai_tool_id JOIN work_logs wl ON wl.id = x.work_log_id
                JOIN work_days wd ON wd.id = wl.work_day_id
                WHERE wl.ai_used = 1 AND wl.user_id IN (' . in_list($ids) . ') AND wd.work_date BETWEEN ? AND ?
                GROUP BY a.name ORDER BY ai_entries DESC';
    } else {
        $key = $group === 'department' ? "COALESCE(d.name, '(no department)')" : 'u.name';
        $sql = "SELECT $key AS label, COUNT(*) AS entries, COALESCE(SUM(wl.ai_used), 0) AS ai_entries,
                       COALESCE(SUM(CASE WHEN wl.ai_used = 1 THEN wl.ai_minutes ELSE 0 END), 0) AS ai_minutes,
                       COALESCE(SUM(CASE WHEN wl.ai_used = 1 THEN wl.time_saved_minutes ELSE 0 END), 0) AS saved_minutes
                $base GROUP BY label ORDER BY saved_minutes DESC";
    }
    $list = [];
    foreach (rows($sql, $params) as $r) {
        $item = ['name' => $r['label'], 'ai_entries' => (int)$r['ai_entries'], 'ai_minutes' => (int)$r['ai_minutes'], 'saved_minutes' => (int)$r['saved_minutes']];
        if (isset($r['entries'])) {
            $item['entries'] = (int)$r['entries'];
            $item['ai_share_pct'] = $r['entries'] ? round($r['ai_entries'] * 100 / $r['entries'], 1) : null;
        }
        $list[] = $item;
    }
    return ai_cap($list, 'rows') + ['from' => $from, 'to' => $to, 'group_by' => $group];
}

/* ---------- Leave of the team ---------- */

function ai_tool_team_leave(array $a): array
{
    [$only, $err] = ai_arg_person($a);
    if ($err) {
        return $err;
    }
    [$from, $to] = ai_arg_period($a);
    $ids = $only ? [$only] : ai_visible_people();
    $list = [];
    // Dates, type and status only: the reason someone gave stays on the leave page.
    foreach (rows("SELECT lr.user_id, u.name, lt.name AS type, lt.is_paid, lr.from_date, lr.to_date, lr.half_day, lr.days, lr.status
                   FROM leave_requests lr JOIN users u ON u.id = lr.user_id JOIN leave_types lt ON lt.id = lr.leave_type_id
                   WHERE lr.user_id IN (" . in_list($ids) . ") AND lr.status IN ('approved', 'pending')
                     AND lr.from_date <= ? AND lr.to_date >= ? ORDER BY lr.from_date, u.name",
                  array_merge($ids, [$to, $from])) as $r) {
        $list[] = ['person' => $r['name'], 'person_id' => (int)$r['user_id'], 'type' => $r['type'], 'paid' => (bool)$r['is_paid'],
                   'from' => $r['from_date'], 'to' => $r['to_date'], 'half_day' => $r['half_day'] !== 'none' ? $r['half_day'] : null,
                   'days' => (float)$r['days'], 'status' => $r['status'] === 'pending' ? 'waiting for approval' : 'approved'];
    }
    return ai_cap($list, 'leave') + ['from' => $from, 'to' => $to];
}

/* ---------- The person's own HR records (never anyone else's) ---------- */

function ai_tool_my_leave(array $a): array
{
    $me = (int)uid();
    $year = ai_arg_int($a, 'year') ?? leave_year(today());
    if ($year < 2000 || $year > (int)date('Y') + 1) {
        $year = leave_year(today());
    }
    [$yFrom, $yTo] = leave_year_range($year);
    $balances = [];
    foreach (leave_balances($me, $year) as $b) {
        $balances[] = ['type' => $b['type']['name'], 'code' => $b['type']['code'], 'paid' => (bool)$b['type']['is_paid'],
                       'has_balance' => $b['has_balance'], 'credited' => round($b['credited'], 2), 'taken' => round($b['taken'], 2),
                       'waiting_approval' => round($b['pending'], 2), 'available' => $b['has_balance'] ? round($b['available'], 2) : null];
    }
    $requests = [];
    foreach (rows("SELECT lt.name AS type, lr.from_date, lr.to_date, lr.half_day, lr.days, lr.status
                   FROM leave_requests lr JOIN leave_types lt ON lt.id = lr.leave_type_id
                   WHERE lr.user_id = ? AND lr.from_date <= ? AND lr.to_date >= ? ORDER BY lr.from_date DESC LIMIT 100", [$me, $yTo, $yFrom]) as $r) {
        $requests[] = ['type' => $r['type'], 'from' => $r['from_date'], 'to' => $r['to_date'],
                       'half_day' => $r['half_day'] !== 'none' ? $r['half_day'] : null, 'days' => (float)$r['days'], 'status' => $r['status']];
    }
    return ['leave_year' => leave_year_label($year), 'from' => $yFrom, 'to' => $yTo, 'balances' => $balances, 'requests' => $requests,
            'note' => 'available = credited - taken - waiting approval; types without a balance (for example unpaid leave) only count days taken.',
            'url' => url('leave')];
}

function ai_tool_my_payslips(array $a): array
{
    $me = (int)uid();
    $n = max(1, min(24, ai_arg_int($a, 'months') ?? 12));
    $list = [];
    foreach (rows("SELECT i.id, i.data, r.month FROM payroll_items i JOIN payroll_runs r ON r.id = i.run_id
                   WHERE i.user_id = ? AND r.status = 'locked' ORDER BY r.month DESC LIMIT " . $n, [$me]) as $r) {
        $d = payroll_item_decode($r)['d'];
        $list[] = ['month' => $r['month'], 'paid_days' => $d['paid_days'] ?? null, 'unpaid_days' => $d['unpaid_days'] ?? null,
                   'gross_pay' => round((float)($d['calc']['gross'] ?? 0), 2), 'deductions' => round((float)($d['calc']['total_deductions'] ?? 0), 2),
                   'net_pay' => round((float)($d['calc']['net'] ?? 0), 2), 'url' => url('salary', ['a' => 'payslip', 'id' => $r['id']])];
    }
    if ($list) {
        audit('payroll', null, user()['name'], 'view', 'Own payslips in Ask Seyal');
    }
    return ['payslips' => $list, 'currency' => currency_code(), 'all_payslips_url' => url('salary', ['a' => 'mine']),
            'note' => $list ? 'Months with a published payslip only, newest first.' : 'No payslip has been published yet.'];
}

function ai_tool_my_claims_loans(array $a): array
{
    $me = (int)uid();
    [$from, $to] = ai_arg_period(['period' => ai_arg_str($a, 'period') ?: 'this_year'] + $a);
    $label = fn(array $map, string $k) => $map[$k]['label'] ?? $k;
    $claims = [];
    foreach (rows('SELECT id, expense_date, category, description, amount, currency, status FROM expense_claims
                   WHERE user_id = ? AND expense_date BETWEEN ? AND ? ORDER BY expense_date DESC LIMIT 100', [$me, $from, $to]) as $c) {
        $claims[] = ['date' => $c['expense_date'], 'category' => $c['category'], 'description' => mb_strimwidth((string)$c['description'], 0, 80, '…'),
                     'amount' => (float)$c['amount'], 'currency' => $c['currency'], 'status' => $label(expense_statuses(), $c['status']),
                     'url' => url('expenses', ['a' => 'view', 'id' => $c['id']])];
    }
    $loans = [];
    foreach (rows('SELECT id, kind, amount, currency, installment, installments, start_month, status FROM loans
                   WHERE user_id = ? ORDER BY created_at DESC LIMIT 30', [$me]) as $l) {
        $repaid = loan_repaid((int)$l['id']);
        $loans[] = ['kind' => loan_kinds()[$l['kind']] ?? $l['kind'], 'amount' => (float)$l['amount'], 'currency' => $l['currency'],
                    'monthly_repayment' => (float)$l['installment'], 'installments' => (int)$l['installments'], 'first_repayment_month' => $l['start_month'],
                    'repaid' => round($repaid, 2), 'left_to_repay' => round(max(0, (float)$l['amount'] - $repaid), 2),
                    'status' => $label(loan_statuses(), $l['status']), 'url' => url('loans', ['a' => 'view', 'id' => $l['id']])];
    }
    return ['claims_from' => $from, 'claims_to' => $to, 'claims' => $claims, 'claims_total' => round(array_sum(array_column($claims, 'amount')), 2),
            'loans' => $loans];
}
