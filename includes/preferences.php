<?php

// This preference is cosmetic only
function themeAttribute(): string
{
    $theme = $_COOKIE['spa_theme'] ?? null;
    if (!is_string($theme) || !in_array($theme, ['dark', 'light'], true)) {
        return '';
    }

    return ' data-theme="' . $theme . '"';
}
