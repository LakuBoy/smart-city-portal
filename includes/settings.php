<?php
if (!defined('SETTINGS_LOADED')) {
    define('SETTINGS_LOADED', true);

    global $db;
    $SETTINGS = [];

    $res = $db->query("SELECT setting_key, setting_value FROM system_settings");
    while ($row = $res->fetch_assoc()) {
        $SETTINGS[$row['setting_key']] = $row['setting_value'];
    }

    function setting($key, $default = null) {
        global $SETTINGS;
        return $SETTINGS[$key] ?? $default;
    }
}
