<?php

function renderAdminNavigation($active)
{
    $items = [
        'index' => ['index.php', 'Dashibodi'],
        'users' => ['users.php', 'Watumiaji'],
        'articles' => ['articles.php', 'Makala'],
        'announcements' => ['announcements.php', 'Matangazo'],
        'reports' => ['reports.php', 'Ripoti'],
        'logs' => ['logs.php', 'Kumbukumbu za mfumo'],
        'settings' => ['settings.php', 'Mipangilio'],
        'profile' => ['profile.php', 'Wasifu']
    ];

    echo '<nav class="admin-navigation" aria-label="Urambazaji wa msimamizi">';
    foreach ($items as $key => $item) {
        $current = $key === $active ? ' aria-current="page"' : '';
        echo '<a href="' . clean($item[0]) . '"' . $current . '>' . clean($item[1]) . '</a>';
    }
    echo logoutForm('../logout.php', 'Toka', 'admin-logout');
    echo '</nav>';
}
