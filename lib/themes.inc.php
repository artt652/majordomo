<?php
/**
 * Bootstrap themes of the control panel (area "admin") and of the home pages (area "home").
 *
 * A theme is a folder css/themes/<area>/bs<generation>/<scheme>[-<name>]/ with custom.css, loaded on top
 * of the untouched Bootstrap original of its scheme. The scheme (light or dark) is the start of
 * the folder name. Bootstrap 3 themes have the folder name as id, others "bs5-<folder>".
 * Without a folder the old 3rdparty/bootstrap/css files are used.
 */

/**
 * Theme folders of an area
 *
 * @param string $area admin or home
 * @param bool $refresh scan the folders again instead of the list cached for this request
 * @return array id => array('id', 'scheme' => light|dark, 'bs' => 3|5, 'css' => list of URLs, 'js' => list of URLs, 'dir')
 */
function mjThemeFolders($area, $refresh = false)
{
    static $cache = array();
    // $refresh: scan again, e.g. after the theme editor has written a new folder in this request
    if (!$refresh && isset($cache[$area])) {
        return $cache[$area];
    }
    $generations = array(
        'bs3' => array(
            'base' => array(
                'admin' => array(
                    'light' => '3rdparty/bootstrap/css/bootstrap-3.4.1.min.css',
                    'dark' => '3rdparty/bootstrap/css/darkly.css',
                ),
                'home' => array(
                    'light' => '3rdparty/bootstrap/css/bootstrap-3.4.1.min.css',
                    'dark' => '3rdparty/bootstrap/css/darkly-3.3.2.min.css',
                ),
            ),
            'compat' => '',
            'js' => array(),
        ),
        // one original for both schemes: the dark one is the Bootstrap 5 colour mode (data-bs-theme)
        'bs5' => array(
            'base' => array(
                'admin' => array('light' => '3rdparty/bootstrap5/css/bootstrap.css', 'dark' => '3rdparty/bootstrap5/css/bootstrap.css'),
                'home' => array('light' => '3rdparty/bootstrap5/css/bootstrap.css', 'dark' => '3rdparty/bootstrap5/css/bootstrap.css'),
            ),
            // templates are written for Bootstrap 3: the layer brings its classes and data attributes back
            'compat' => '3rdparty/bootstrap5/css/bootstrap3-compat.css',
            'js' => array('3rdparty/bootstrap5/js/bootstrap.bundle.js', '3rdparty/bootstrap5/js/bootstrap3-compat.js'),
        ),
    );
    $url = function ($file) {
        return ROOTHTML . $file . '?v=' . filemtime(ROOT . $file);
    };
    $themes = array();
    foreach ($generations as $generation => $gen) {
        if (!isset($gen['base'][$area])) {
            continue;
        }
        $dirs = glob(ROOT . 'css/themes/' . $area . '/' . $generation . '/*', GLOB_ONLYDIR);
        if (!$dirs) {
            continue;
        }
        $files = array_merge($gen['compat'] !== '' ? array($gen['compat']) : array(), $gen['js']);
        foreach ($files as $file) {
            if (!is_file(ROOT . $file)) {
                continue 2;
            }
        }
        sort($dirs);
        foreach ($dirs as $dir) {
            $name = basename($dir);
            // the folder name is the theme id: it is also checked against this list when it comes from a cookie
            if (!preg_match('/^(light|dark)(-[a-z0-9_]+)?$/', $name, $m)) {
                continue;
            }
            $base = $gen['base'][$area][$m[1]];
            $custom = 'css/themes/' . $area . '/' . $generation . '/' . $name . '/custom.css';
            if (!is_file(ROOT . $base) || !is_file(ROOT . $custom)) {
                continue;
            }
            $id = $generation == 'bs3' ? $name : $generation . '-' . $name;
            $css = array($url($base));
            if ($gen['compat'] !== '') {
                $css[] = $url($gen['compat']);
            }
            $css[] = $url($custom);
            $themes[$id] = array(
                'id' => $id,
                'scheme' => $m[1],
                'bs' => (int)substr($generation, 2),
                'css' => $css,
                'js' => array_map($url, $gen['js']),
                'dir' => 'css/themes/' . $area . '/' . $generation . '/' . $name . '/',
            );
        }
    }
    $cache[$area] = $themes;
    return $themes;
}

/**
 * Theme of the scheme for this request: the variant remembered for the scheme or its base theme
 *
 * @param string $area admin or home
 * @param string $scheme light or dark
 * @return string theme id, empty if there is no theme folder for the scheme
 */
function mjThemeId($area, $scheme)
{
    $themes = mjThemeFolders($area);
    if ($area == 'admin') {
        // the panel switch remembers a variant per scheme, so Auto keeps both of them
        $cookie = 'panel_theme_' . $scheme;
        $id = isset($_COOKIE[$cookie]) && is_string($_COOKIE[$cookie]) ? $_COOKIE[$cookie] : '';
        if ($id !== '' && isset($themes[$id]) && $themes[$id]['scheme'] === $scheme) {
            return $id;
        }
    } elseif ($area == 'home' && defined('SETTINGS_THEME_VARIANT')) {
        // the home pages take a variant from the theme setting (or ?theme=)
        $id = (string)SETTINGS_THEME_VARIANT;
        if (isset($themes[$id]) && $themes[$id]['scheme'] === $scheme) {
            return $id;
        }
    }
    return isset($themes[$scheme]) ? $scheme : '';
}

/**
 * Theme of the area for this request; without theme folders the old single-file theme
 *
 * @param string $area admin or home
 * @param string $scheme light or dark, MJ_THEME by default
 * @return array see mjThemeFolders()
 */
function mjTheme($area, $scheme = null)
{
    if ($scheme === null) {
        $scheme = defined('MJ_THEME') ? MJ_THEME : 'light';
    }
    $scheme = $scheme === 'dark' ? 'dark' : 'light';
    $themes = mjThemeFolders($area);
    $id = mjThemeId($area, $scheme);
    if ($id !== '') {
        return $themes[$id];
    }
    return array(
        'id' => $scheme,
        'scheme' => $scheme,
        'bs' => 3,
        'css' => array(ROOTHTML . '3rdparty/bootstrap/css/' . mjThemeLegacyFile($area, $scheme)),
        'js' => array(),
    );
}

/**
 * Stylesheets of the theme: Bootstrap original first, then the theme files
 *
 * @param string $area admin or home
 * @param string $scheme light or dark, MJ_THEME by default
 * @return array list of URLs
 */
function mjThemeCss($area, $scheme = null)
{
    $theme = mjTheme($area, $scheme);
    return $theme['css'];
}

/**
 * <script> tags of the theme generation: Bootstrap 3 JS, or Bootstrap 5 with its compatibility layer
 */
function mjThemeScripts($area, $scheme = null)
{
    $theme = mjTheme($area, $scheme);
    if (empty($theme['js'])) {
        return '<script type="text/javascript" src="' . ROOTHTML . '3rdparty/bootstrap/js/bootstrap.min.js"></script>';
    }
    $html = '';
    foreach ($theme['js'] as $js) {
        $html .= '<script type="text/javascript" src="' . htmlspecialchars($js, ENT_QUOTES) . '"></script>';
    }
    return $html;
}

/**
 * Bootstrap 5 colour mode for data-bs-theme (empty for Bootstrap 3 themes)
 */
function mjThemeBsMode($area, $scheme = null)
{
    $theme = mjTheme($area, $scheme);
    return $theme['bs'] >= 5 ? $theme['scheme'] : '';
}

/**
 * URL of an extra file of the theme folder for one page, e.g. blockly.css; empty if the theme has none
 */
function mjThemeFile($area, $file, $scheme = null)
{
    $theme = mjTheme($area, $scheme);
    if (empty($theme['dir']) || !preg_match('/^[a-z0-9_-]+\.css$/', $file) || !is_file(ROOT . $theme['dir'] . $file)) {
        return '';
    }
    return ROOTHTML . $theme['dir'] . $file . '?v=' . filemtime(ROOT . $theme['dir'] . $file);
}

/**
 * Old single-file theme, used while the scheme has no theme folder
 */
function mjThemeLegacyFile($area, $scheme)
{
    if ($scheme === 'dark') {
        return $area == 'home' ? 'bootstrap_dark.min.css' : 'bootstrap_dark_admin.css';
    }
    return 'bootstrap.min.css';
}

/**
 * <link> tags of the theme. All of them carry data-mj-theme="<area>" for the live switch;
 * the first one keeps id="theme" in the panel for scripts that look for link#theme.
 */
function mjThemeLinks($area, $scheme = null)
{
    $html = '';
    foreach (mjThemeCss($area, $scheme) as $i => $url) {
        $html .= '<link rel="stylesheet"' . ($i == 0 && $area == 'admin' ? ' id="theme"' : '')
            . ' data-mj-theme="' . htmlspecialchars($area, ENT_QUOTES) . '"'
            . ' href="' . htmlspecialchars($url, ENT_QUOTES) . '" type="text/css">';
    }
    return $html;
}

/**
 * Themes of an area for the switch in the browser: id => array('scheme' => ..., 'css' => [...]).
 * Both schemes are always present, with the old file when a scheme has no folder.
 */
function mjThemesJson($area)
{
    $list = array();
    foreach (mjThemeFolders($area) as $id => $theme) {
        $list[$id] = array('scheme' => $theme['scheme'], 'bs' => $theme['bs'], 'css' => $theme['css']);
        // optional screenshot for the visual theme picker
        $preview = 'img/themes/' . $id . '.png';
        if (is_file(ROOT . $preview)) {
            $list[$id]['preview'] = ROOTHTML . $preview;
        }
    }
    foreach (array('light', 'dark') as $scheme) {
        if (!isset($list[$scheme])) {
            $list[$scheme] = array('scheme' => $scheme, 'bs' => 3, 'css' => array(ROOTHTML . '3rdparty/bootstrap/css/' . mjThemeLegacyFile($area, $scheme)));
            $preview = 'img/themes/' . $scheme . '.png';
            if (is_file(ROOT . $preview)) {
                $list[$scheme]['preview'] = ROOTHTML . $preview;
            }
        }
    }
    // the JSON goes into a template: no characters the template engine or HTML would parse
    return json_encode($list, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
