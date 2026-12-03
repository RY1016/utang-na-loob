<?php
// functions/debts.php

// Plain-text overdue label shared by the admin, manager and user pages.
function overdueLabel($due_date, $status) {
    if ($status === 'paid' || $due_date === null || $due_date === '') {
        return '-';
    }

    $today = strtotime(date('Y-m-d'));
    $due   = strtotime(date('Y-m-d', strtotime($due_date)));
    $days  = (int) round(($due - $today) / 86400);

    if ($days === 0) {
        return 'due today';
    }

    if ($days > 0) {
        return $days . ' day' . ($days === 1 ? '' : 's') . ' left';
    }

    $late = abs($days);

    return $late . ' day' . ($late === 1 ? '' : 's') . ' overdue';
}
