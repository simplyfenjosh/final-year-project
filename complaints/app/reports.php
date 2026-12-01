<?php
/* Shared helpers for the admin pages: case filters, simple queries and the bar charts. */

/** Builds the WHERE part of a case search from the page's query string. Returns [sql, params]. */
function case_filter_sql(array $get): array
{
    $where = ['1 = 1'];
    $params = [];
    if (($q = trim((string)($get['q'] ?? ''))) !== '') {
        $where[] = '(c.reference LIKE ? OR c.title LIKE ?)';
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
    }
    if (in_array($get['status'] ?? '', ['Submitted', 'In Progress', 'Resolved', 'Closed', 'Reopened'], true)) {
        $where[] = 'c.status = ?';
        $params[] = $get['status'];
    } elseif (($get['status'] ?? '') === 'open') {
        $where[] = "c.status IN ('Submitted','In Progress','Reopened')";
    }
    if ((int)($get['category'] ?? 0) > 0) {
        $where[] = 'c.category_id = ?';
        $params[] = (int)$get['category'];
    }
    if (isset(PRIORITY_RANK[$get['priority'] ?? ''])) {
        $where[] = 'c.priority = ?';
        $params[] = $get['priority'];
    }
    if ((int)($get['level'] ?? 0) > 0) {
        $where[] = 'c.current_level = ?';
        $params[] = (int)$get['level'];
    }
    if (($get['escalated'] ?? '') === '1') {
        $where[] = 'c.escalation_count > 0';
    }
    return [implode(' AND ', $where), $params];
}

/** Runs a query that returns one value. */
function scalar(string $sql, array $params = [])
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchColumn();
}

/** Draws a list of horizontal bars. $items = [[label, value, optional css class], ...] */
function bars(array $items, ?float $max = null): string
{
    if (!$items) {
        return '<p class="muted">Nothing to show yet.</p>';
    }
    $max = $max ?: max(1, max(array_map(fn($i) => (float)$i[1], $items)));
    $html = '<div class="bars">';
    foreach ($items as $i) {
        $pct = $max > 0 ? round(((float)$i[1]) / $max * 100) : 0;
        $html .= '<div class="bar"><span>' . e($i[0]) . '</span><span class="track"><span class="fill ' . e($i[2] ?? '') . '" style="width:' . $pct . '%"></span></span><span class="val">' . e($i[1]) . '</span></div>';
    }
    return $html . '</div>';
}

/** Returns the shared case overview charts and office response metrics for admin dashboards. */
function case_dashboard_data(): array
{
    $pdo = db();
    $open = "status IN ('Submitted','In Progress','Reopened')";

    $submissions = [];
    $rows = $pdo->prepare(
        'SELECT DATE(created_at) d, COUNT(*) n FROM cases WHERE created_at >= ? GROUP BY DATE(created_at)'
    );
    $rows->execute([date('Y-m-d 00:00:00', strtotime('-13 days'))]);
    $countsByDay = $rows->fetchAll(PDO::FETCH_KEY_PAIR);
    for ($i = 13; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-$i days"));
        $submissions[] = [date('D j M', strtotime($day)), (int)($countsByDay[$day] ?? 0)];
    }

    $statuses = [];
    foreach ($pdo->query('SELECT status, COUNT(*) n FROM cases GROUP BY status ORDER BY n DESC') as $row) {
        $statuses[] = [
            $row['status'],
            (int)$row['n'],
            in_array($row['status'], ['Closed', 'Resolved'], true) ? 'good' : '',
        ];
    }

    $openByLevel = $pdo->query(
        "SELECT current_level, COUNT(*) n FROM cases WHERE $open GROUP BY current_level"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
    $levelsByCase = [];
    foreach (levels() as $number => $level) {
        $levelsByCase[] = [
            'Level ' . $number . ': ' . $level['title'],
            (int)($openByLevel[$number] ?? 0),
            $number >= 3 ? 'warn' : '',
        ];
    }

    $offices = $pdo->query(
        'SELECT cat.department, COUNT(*) cases, SUM(c.escalation_count) escalations, SUM(c.alert_count) alerts,
                AVG(TIMESTAMPDIFF(SECOND, c.created_at, c.first_response_at)) avg_first
         FROM cases c JOIN categories cat ON cat.id = c.category_id
         GROUP BY cat.department ORDER BY escalations DESC, avg_first DESC'
    )->fetchAll();

    return [
        'submissions' => $submissions,
        'statuses' => $statuses,
        'levels' => $levelsByCase,
        'offices' => $offices,
    ];
}

/** "3h 12m" for a number of seconds, or a dash when there is no data. */
function dur($seconds): string
{
    return $seconds === null || $seconds === false ? '-' : human_duration((int)round((float)$seconds));
}
