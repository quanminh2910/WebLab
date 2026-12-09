<?php

require_once __DIR__ . '/database.php';

// Returns every specialist with the services they offer and their weekly hours.
function fetchSpecialists(): array
{
    $db = databaseConnection();

    $specialists = [];
    // Basic profile info (id, name, specialization, biography, photo)
    foreach ($db->query('SELECT id, name, specialization, biography, photo FROM staff ORDER BY name') as $row) {
        $row['services'] = [];
        $row['hours'] = [];
        $specialists[$row['id']] = $row;
    } 

    // Services each specialist offers 
    $services = $db->query(
        'SELECT ss.staff_id, s.name, s.slug
         FROM staff_services ss JOIN services s ON s.id = ss.service_id
         ORDER BY s.name'
    );
    foreach ($services as $row) {
        $specialists[$row['staff_id']]['services'][] = $row;
    }

    // Weekly working hours weekday_number: Monday = 1 ... Sunday = 7
    $hours = $db->query(
        'SELECT staff_id, weekday_number, opens_at, closes_at FROM staff_hours ORDER BY weekday_number'
    );
    foreach ($hours as $row) {
        $specialists[$row['staff_id']]['hours'][] = $row;
    }

    return array_values($specialists);
}

// Groups days that share the same hours "Mon, Tue, Wed: 09:00–17:00".
function formatWorkingHours(array $hours): array
{
    $dayNames = [1 => 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']; // Map weekday numbers to names
    $groups = [];
    foreach ($hours as $row) {
        $range = substr($row['opens_at'], 0, 5) . '–' . substr($row['closes_at'], 0, 5); // "09:00–17:00"
        $groups[$range][] = $dayNames[(int) $row['weekday_number']]; 
    }

    $lines = [];
    foreach ($groups as $range => $days) { // ["Mon", "Tue", "Wed"] => "09:00–17:00"
        $lines[] = implode(', ', $days) . ': ' . $range;
    }
    return $lines;
}
