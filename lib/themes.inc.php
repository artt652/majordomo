<?php
/**
 * Themes of the admin panel and of the home pages
 *
 * A theme is a folder css/themes/<area>/bs<generation>/<scheme>[-<name>]/ with custom.css,
 * loaded on top of the untouched Bootstrap original for its generation and scheme.
 * Areas are separate: admin themes are chosen per browser (cookie), home themes by SETTINGS_THEME.
 */

function getThemeFolders($area)
{
    static $cache = array();
    if (isset($cache[$area])) {
        return $cache[$area];
    }
    $originals = array(
        'bs3' => array(
            'light' => '3rdparty/bootstrap/css/bootstrap.css',
            'dark' => '3rdparty/bootstrap/css/darkly.css',
        ),
    );
    $themes = array();
    foreach ($originals as $generation => $schemes) {
        $dirs = glob(ROOT . 'css/themes/' . $area . '/' . $generation . '/*', GLOB_ONLYDIR);
        if (!$dirs) {
            continue;
        }
        sort($dirs);
        foreach ($dirs as $dir) {
            $name = basename($dir);
            if (!preg_match('/^(light|dark)(-[a-z0-9_]+)?$/', $name, $m) || !isset($schemes[$m[1]])) {
                continue;
            }
            $custom = 'css/themes/' . $area . '/' . $generation . '/' . $name . '/custom.css';
            if (!is_file(ROOT . $custom) || !is_file(ROOT . $schemes[$m[1]])) {
                continue;
            }
            $id = ($generation == 'bs3') ? $name : $generation . '/' . $name;
            $themes[$id] = array(
                'id' => $id,
                'bs' => (int)substr($generation, 2),
                'scheme' => $m[1],
                'base' => ROOTHTML . $schemes[$m[1]] . '?v=' . filemtime(ROOT . $schemes[$m[1]]),
                'custom' => ROOTHTML . $custom . '?v=' . filemtime(ROOT . $custom),
                'dir' => 'css/themes/admin/' . $generation . '/' . $name . '/',
            );
        }
    }
    $cache[$area] = $themes;
    return $themes;
}

function getAdminThemes()
{
    return getThemeFolders('admin');
}

function getAdminTheme($id = null)
{
    $themes = getAdminThemes();
    if ($id === null) {
        // chosen per browser; the system theme is only the default
        $id = isset($_COOKIE['theme']) ? (string)$_COOKIE['theme'] : '';
        if ($id === '' && defined('SETTINGS_THEME')) {
            $id = (string)SETTINGS_THEME;
        }
    }
    if (isset($themes[$id])) {
        return $themes[$id];
    }
    if (isset($themes['light'])) {
        return $themes['light'];
    }
    // Theme folders missing: fall back to the legacy light theme
    return array(
        'id' => 'light',
        'bs' => 3,
        'scheme' => 'light',
        'base' => ROOTHTML . '3rdparty/bootstrap/css/bootstrap.min.css',
        'custom' => '',
    );
}

function getAdminThemeLinks($theme = null)
{
    if (!is_array($theme)) {
        $theme = getAdminTheme();
    }
    $html = '<link rel="stylesheet" id="theme" href="' . htmlspecialchars($theme['base'], ENT_QUOTES) . '" type="text/css">';
    if ($theme['custom'] != '') {
        $html .= '<link rel="stylesheet" id="theme_custom" href="' . htmlspecialchars($theme['custom'], ENT_QUOTES) . '" type="text/css">';
    }
    return $html;
}

function setAdminThemeOut(&$out)
{
    $theme = getAdminTheme();
    $list = array();
    foreach (getAdminThemes() as $id => $item) {
        $list[$id] = array('base' => $item['base'], 'custom' => $item['custom']);
    }
    $out['PANEL_THEME'] = $theme['scheme'];
    $out['THEME_ID'] = $theme['id'];
    $out['THEME_BASE_CSS'] = $theme['base'];
    $out['THEME_CUSTOM_CSS'] = $theme['custom'];
    $out['ADMIN_THEMES_JSON'] = json_encode($list, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
}

function getHomeThemes()
{
    return getThemeFolders('home');
}

function getHomeTheme($id = null)
{
    $themes = getHomeThemes();
    if ($id === null) {
        $id = defined('SETTINGS_THEME') ? (string)SETTINGS_THEME : '';
    }
    if (isset($themes[$id])) {
        return $themes[$id];
    }
    $scheme = ($id == 'dark' || strpos($id, 'dark-') === 0) ? 'dark' : 'light';
    if (isset($themes[$scheme])) {
        return $themes[$scheme];
    }
    // Theme folders missing: fall back to the legacy home page files
    return array(
        'id' => $scheme,
        'bs' => 3,
        'scheme' => $scheme,
        'base' => ROOTHTML . '3rdparty/bootstrap/css/bootstrap' . ($scheme == 'dark' ? '_dark' : '') . '.min.css',
        'custom' => '',
    );
}

function setHomeThemeOut(&$out, $id = null)
{
    $theme = getHomeTheme($id);
    $out['HOME_THEME_SCHEME'] = $theme['scheme'];
    $out['HOME_THEME_BASE_CSS'] = $theme['base'];
    $out['HOME_THEME_CUSTOM_CSS'] = $theme['custom'];
    $list = array();
    foreach (getHomeThemes() as $id => $item) {
        $list[$id] = array('base' => $item['base'], 'custom' => $item['custom']);
    }
    $out['HOME_THEMES_JSON'] = json_encode($list, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
}

function getHomeThemeLinks($theme = null)
{
    if (!is_array($theme)) {
        $theme = getHomeTheme();
    }
    $html = '<link rel="stylesheet" id="home_theme" href="' . htmlspecialchars($theme['base'], ENT_QUOTES) . '" type="text/css">';
    if ($theme['custom'] != '') {
        $html .= '<link rel="stylesheet" id="home_theme_custom" href="' . htmlspecialchars($theme['custom'], ENT_QUOTES) . '" type="text/css">';
    }
    return $html;
}
