<?php

/** @var string $action */

$icons = [
    'login' => 'fas fa-sign-in-alt',
    'logout' => 'fas fa-sign-out-alt',
    'create' => 'fas fa-plus',
    'update' => 'fas fa-edit',
    'delete' => 'fas fa-trash',
    'view' => 'fas fa-eye',
    'upload' => 'fas fa-upload',
    'download' => 'fas fa-download',
    'role_change' => 'fas fa-user-tag',
    'status_change' => 'fas fa-toggle-on',
    'error' => 'fas fa-exclamation-triangle',
    'fail' => 'fas fa-times-circle',
];

$icon = 'fas fa-circle';
foreach ($icons as $key => $actionIcon) {
    if (strpos(strtolower($action), $key) !== false) {
        $icon = $actionIcon;
        break;
    }
}

echo '<i class="' . $icon . '"></i>';