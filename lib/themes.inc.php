<?php
/**
 * Themes of the admin panel and of the home pages
 *
 * A theme is a folder css/themes/<area>/bs<generation>/<scheme>[-<name>]/ with custom.css,
 * loaded on top of the untouched Bootstrap original for its generation and scheme.
 * Areas are separate: admin themes are chosen per browser (cookie), home themes by SETTINGS_THEME.
 */

function getThemeFolders($area, $refresh = false)
{
    static $cache = array();
    if (!$refresh && isset($cache[$area])) {
        return $cache[$area];
    }
    $originals = array(
        'bs3' => array(
            'light' => '3rdparty/bootstrap/css/bootstrap.css',
            'dark' => '3rdparty/bootstrap/css/darkly.css',
        ),
        // one original for both schemes: the dark one is a Bootstrap colour mode (data-bs-theme)
        'bs5' => array(
            'light' => '3rdparty/bootstrap5/css/bootstrap.css',
            'dark' => '3rdparty/bootstrap5/css/bootstrap.css',
        ),
    );
    $extras = array(
        'bs5' => array(
            'compat' => '3rdparty/bootstrap5/css/bootstrap3-compat.css',
            'js' => array('3rdparty/bootstrap5/js/bootstrap.bundle.js', '3rdparty/bootstrap5/js/bootstrap3-compat.js'),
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
            $id = ($generation == 'bs3') ? $name : $generation . '-' . $name;
            $theme = array(
                'id' => $id,
                'bs' => (int)substr($generation, 2),
                'scheme' => $m[1],
                'base' => ROOTHTML . $schemes[$m[1]] . '?v=' . filemtime(ROOT . $schemes[$m[1]]),
                'custom' => ROOTHTML . $custom . '?v=' . filemtime(ROOT . $custom),
                'dir' => 'css/themes/admin/' . $generation . '/' . $name . '/',
                'compat' => '',
                'js' => array(),
            );
            if (isset($extras[$generation])) {
                $extra = $extras[$generation];
                if (!is_file(ROOT . $extra['compat'])) {
                    continue;
                }
                $theme['compat'] = ROOTHTML . $extra['compat'] . '?v=' . filemtime(ROOT . $extra['compat']);
                foreach ($extra['js'] as $js) {
                    if (!is_file(ROOT . $js)) {
                        continue 2;
                    }
                    $theme['js'][] = ROOTHTML . $js . '?v=' . filemtime(ROOT . $js);
                }
            }
            $themes[$id] = $theme;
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
    // unknown or removed theme: the base theme of the same scheme
    $scheme = preg_match('/(^|-)dark(-|$)/', $id) ? 'dark' : 'light';
    $generation = preg_match('/^(bs\d+-)/', $id, $m) ? $m[1] : '';
    if (isset($themes[$generation . $scheme])) {
        return $themes[$generation . $scheme];
    }
    if (isset($themes[$scheme])) {
        return $themes[$scheme];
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
        'compat' => '',
        'js' => array(),
    );
}

function getAdminThemeLinks($theme = null)
{
    if (!is_array($theme)) {
        $theme = getAdminTheme();
    }
    $html = '<link rel="stylesheet" id="theme" href="' . htmlspecialchars($theme['base'], ENT_QUOTES) . '" type="text/css">';
    if (!empty($theme['compat'])) {
        $html .= '<link rel="stylesheet" id="theme_compat" href="' . htmlspecialchars($theme['compat'], ENT_QUOTES) . '" type="text/css">';
    }
    if ($theme['custom'] != '') {
        $html .= '<link rel="stylesheet" id="theme_custom" href="' . htmlspecialchars($theme['custom'], ENT_QUOTES) . '" type="text/css">';
    }
    return $html . getThemeColorModeScript($theme);
}

/**
 * Bootstrap 5 colour mode of the page (empty for Bootstrap 3 themes)
 */
function getThemeColorMode($theme)
{
    return (isset($theme['bs']) && $theme['bs'] >= 5) ? $theme['scheme'] : '';
}

function getThemeColorModeScript($theme)
{
    $mode = getThemeColorMode($theme);
    if ($mode == '') {
        return '';
    }
    return '<script type="text/javascript">document.documentElement.setAttribute("data-bs-theme", "' . $mode . '");</script>';
}

/**
 * Bootstrap JS for the theme generation; empty for Bootstrap 3 (templates load it themselves)
 */
function getThemeScripts($theme)
{
    $html = '';
    if (!empty($theme['js'])) {
        foreach ($theme['js'] as $js) {
            $html .= '<script type="text/javascript" src="' . htmlspecialchars($js, ENT_QUOTES) . '"></script>';
        }
    }
    return $html;
}

function getThemeList($themes)
{
    $list = array();
    foreach ($themes as $id => $item) {
        $list[$id] = array('base' => $item['base'], 'custom' => $item['custom'], 'compat' => $item['compat'], 'bs' => $item['bs'], 'scheme' => $item['scheme']);
    }
    return json_encode($list, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
}

function setAdminThemeOut(&$out)
{
    $theme = getAdminTheme();
    $out['PANEL_THEME'] = $theme['scheme'];
    $out['THEME_ID'] = $theme['id'];
    $out['THEME_BS'] = $theme['bs'];
    $out['THEME_BASE_CSS'] = $theme['base'];
    $out['THEME_COMPAT_CSS'] = $theme['compat'];
    $out['THEME_CUSTOM_CSS'] = $theme['custom'];
    $out['THEME_COLOR_MODE'] = getThemeColorMode($theme);
    $out['THEME_SCRIPTS'] = getThemeScripts($theme);
    $out['ADMIN_THEMES_JSON'] = getThemeList(getAdminThemes());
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
        'compat' => '',
        'js' => array(),
    );
}

function setHomeThemeOut(&$out, $id = null)
{
    $theme = getHomeTheme($id);
    $out['HOME_THEME_SCHEME'] = $theme['scheme'];
    $out['HOME_THEME_BASE_CSS'] = $theme['base'];
    $out['HOME_THEME_COMPAT_CSS'] = $theme['compat'];
    $out['HOME_THEME_CUSTOM_CSS'] = $theme['custom'];
    $out['HOME_THEME_COLOR_MODE'] = getThemeColorMode($theme);
    $out['HOME_THEME_SCRIPTS'] = getThemeScripts($theme);
    $out['HOME_THEMES_JSON'] = getThemeList(getHomeThemes());
    // resolved home scheme as a constant for templates rendered outside the application
    // module (app_player widget, PDA command menus), where the hash variable is not passed
    if (!defined('HOME_SCHEME')) {
        Define('HOME_SCHEME', $theme['scheme']);
    }
}

function getHomeThemeLinks($theme = null)
{
    if (!is_array($theme)) {
        $theme = getHomeTheme();
    }
    $html = '<link rel="stylesheet" id="home_theme" href="' . htmlspecialchars($theme['base'], ENT_QUOTES) . '" type="text/css">';
    if (!empty($theme['compat'])) {
        $html .= '<link rel="stylesheet" id="home_theme_compat" href="' . htmlspecialchars($theme['compat'], ENT_QUOTES) . '" type="text/css">';
    }
    if ($theme['custom'] != '') {
        $html .= '<link rel="stylesheet" id="home_theme_custom" href="' . htmlspecialchars($theme['custom'], ENT_QUOTES) . '" type="text/css">';
    }
    return $html . getThemeColorModeScript($theme);
}
