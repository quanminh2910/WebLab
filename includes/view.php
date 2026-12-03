<?php
// View helpers (the "V" in MVC).
// A controller never prints HTML itself. It collects the data, then calls render():
//
//   render('specialists', ['specialists' => $specialists]);
//
// render() turns each array key into a variable ($specialists) and loads views/specialists.php.
require_once __DIR__ . '/preferences.php';

function render(string $view, array $data = []): void
{
    extract($data);
    require __DIR__ . '/../views/' . $view . '.php';
}

// Every value printed in a view goes through this, so user input can never become HTML or script (XSS).
function escapeHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
