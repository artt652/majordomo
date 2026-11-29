<?php
/**
 * Theme editor preview: renders the component gallery for one bs5 theme.
 * Loaded in an iframe by the editor; read-only, no side effects.
 */

chdir(dirname(__FILE__) . '/../../');

include_once("./config.php");
include_once("./lib/loader.php");
include_once("./load_settings.php");

$area = (isset($_GET['area']) && $_GET['area'] == 'home') ? 'home' : 'admin';
$base = isset($_GET['base']) ? (string)$_GET['base'] : '';

$themes = mjThemeFolders($area);
if (!isset($themes[$base]) || (int)$themes[$base]['bs'] !== 5) {
    // fall back to the first bs5 theme of the area
    $base = '';
    foreach ($themes as $id => $theme) {
        if ((int)$theme['bs'] === 5) {
            $base = $id;
            break;
        }
    }
}
if ($base == '') {
    header('HTTP/1.1 404 Not Found');
    echo 'No Bootstrap 5 theme found';
    exit;
}

$theme = $themes[$base];
// css of a Bootstrap 5 theme: original, compatibility layer, custom.css
$data = array(
    'SCHEME' => $theme['scheme'],
    'BASE_CSS' => $theme['css'][0],
    'COMPAT_CSS' => count($theme['css']) > 2 ? $theme['css'][1] : '',
    'CUSTOM_CSS' => $theme['css'][count($theme['css']) - 1],
);

$p = new parser(DIR_TEMPLATES . 'themeeditor/gallery.html', $data);
echo $p->result;
