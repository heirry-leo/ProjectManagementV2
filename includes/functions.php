<?php
// includes/functions.php

/**
 * Calculates a date offset by a given number of days, ensuring it falls on a weekday.
 * Negative days will count backwards.
 * 
 * @param string $anchorDate (YYYY-MM-DD)
 * @param int $dayOffset
 * @return string (YYYY-MM-DD)
 */
function calculateBusinessDayOffset($anchorDate, $dayOffset) {
    $date = new DateTime($anchorDate);
    $direction = $dayOffset >= 0 ? 1 : -1;
    $daysRemaining = abs($dayOffset);

    // If offset is 0, just make sure we are on a weekday
    if ($daysRemaining == 0) {
        $dayOfWeek = (int)$date->format('N');
        if ($dayOfWeek == 6) $date->modify('-1 day'); // Saturday -> Friday
        if ($dayOfWeek == 7) $date->modify('+1 day'); // Sunday -> Monday
        return $date->format('Y-m-d');
    }

    while ($daysRemaining > 0) {
        $date->modify(($direction > 0 ? '+1' : '-1') . ' day');
        $dayOfWeek = (int)$date->format('N');
        // 1=Mon, ..., 5=Fri, 6=Sat, 7=Sun
        if ($dayOfWeek < 6) { 
            // It's a business day
            $daysRemaining--;
        }
    }
    
    return $date->format('Y-m-d');
}

/**
 * Generates a secure token for one-click approval links
 */
function generateApprovalToken() {
    return bin2hex(random_bytes(32));
}

/**
 * Sanitizes output for HTML display
 */
function escape($html) {
    return htmlspecialchars($html ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

