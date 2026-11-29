<?php
/**
 * Theme editor (Bootstrap 5)
 *
 * Builds a new bs5 theme as a fork of an existing one: a copy of the base
 * theme custom.css plus a small block generated from a few design tokens.
 * Not part of the core: the result is a regular theme folder that
 * mjThemeFolders() picks up by itself.
 *
 * @package MajorDoMo
 */
class themeeditor extends module
{
    // font presets, keep in sync with js/themeeditor.js
    private $fonts = array(
        'system' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
        'sans' => '"Helvetica Neue", Helvetica, Arial, sans-serif',
        'serif' => 'Georgia, "Times New Roman", Times, serif',
        'mono' => 'Consolas, "SF Mono", Menlo, "Liberation Mono", monospace',
    );

    function __construct()
    {
        $this->name = "themeeditor";
        // the menu is rendered outside this module, so store a resolved title
        $this->loadLang();
        $this->title = defined('LANG_THEMEEDITOR_TITLE') ? LANG_THEMEEDITOR_TITLE : 'Theme editor';
        $this->module_category = "<#LANG_SECTION_SETTINGS#>";
        $this->checkInstalled();
    }

    private function loadLang()
    {
        if (defined('SETTINGS_SITE_LANGUAGE') && preg_match('/^[a-z]{2,3}$/', (string)SETTINGS_SITE_LANGUAGE)
            && file_exists(ROOT . 'languages/themeeditor_' . SETTINGS_SITE_LANGUAGE . '.php')) {
            include_once(ROOT . 'languages/themeeditor_' . SETTINGS_SITE_LANGUAGE . '.php');
        }
        if (file_exists(ROOT . 'languages/themeeditor_default.php')) {
            include_once(ROOT . 'languages/themeeditor_default.php');
        }
    }

    private function lang($key, $default)
    {
        return defined('LANG_' . $key) ? constant('LANG_' . $key) : $default;
    }

    function run()
    {
        $out = array();
        if ($this->action == 'admin') {
            $this->admin($out);
        }
        $out['ACTION'] = $this->action;
        $this->data = $out;
        $p = new parser(DIR_TEMPLATES . $this->name . "/" . $this->name . ".html", $this->data, $this);
        $this->result = $p->result;
    }

    function admin(&$out)
    {
        $newId = '';
        $newArea = '';

        // mirror the routing params of the current URL into the form, so the POST lands on this same page
        foreach (array('md' => 'MD', 'inst' => 'INST', 'action' => 'REQ_ACTION') as $param => $key) {
            $v = gr($param);
            if (is_string($v) && $v != '') {
                $out[$key] = htmlspecialchars($v);
            }
        }

        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->log('POST reached the module: te_do=' . gr('te_do') . ' keys=' . implode(',', array_keys($_POST)));
        }

        if (gr('te_do') == 'save') {
            $this->log('save requested: area=' . gr('te_area') . ' scheme=' . gr('te_scheme')
                . ' base=' . gr('te_base') . ' name=' . gr('te_name') . ' root=' . ROOT);
            $res = $this->saveFork(gr('te_area'), gr('te_scheme'), gr('te_base'), gr('te_name'), $this->readTokens());
            $this->log('save result: ' . ($res['ok'] ? 'OK ' : 'FAIL ') . $res['msg']);
            if ($res['ok']) {
                // no redirect: show the result right here
                $out['OK_MSG'] = htmlspecialchars($res['msg'] . ' [' . $res['dir'] . ']');
                $newId = $res['id'];
                $newArea = $res['area'];
                // re-scan: the list cached earlier in this request does not have the new folder yet
                $listed = mjThemeFolders($newArea, true);
                $this->log('listed by mjThemeFolders: ' . (isset($listed[$newId]) ? 'yes' : 'NO'));
                if (!isset($listed[$newId])) {
                    $out['ERR_MSG'] = htmlspecialchars($this->lang('THEMEEDITOR_WARN_NOT_LISTED',
                        'The folder was created, but the system does not list this theme'));
                }
            } else {
                $out['ERR_MSG'] = htmlspecialchars($res['msg']);
            }
        }

        $ok = gr('ok_msg');
        if ($ok != '') {
            $out['OK_MSG'] = htmlspecialchars($ok);
        }
        $err = gr('err_msg');
        if ($err != '') {
            $out['ERR_MSG'] = htmlspecialchars($err);
        }

        // offer to switch to the theme just saved (only if it really exists)
        if ($newId == '') {
            $newId = gr('new_theme');
            $newArea = gr('new_area');
        }
        if ($newId != '' && in_array($newArea, array('admin', 'home'), true)) {
            $all = mjThemeFolders($newArea);
            if (isset($all[$newId])) {
                $out['NEW_THEME'] = $newId;
                $out['NEW_AREA'] = $newArea;
                $out['NEW_SCHEME'] = $all[$newId]['scheme'];
            }
        }

        $out['THEMES_JSON'] = json_encode($this->listBases(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    }

    private function log($msg)
    {
        if (function_exists('DebMes')) {
            DebMes('themeeditor: ' . $msg, 'themeeditor');
        }
    }

    // bs5 themes of both areas that can be forked
    private function listBases()
    {
        $list = array();
        foreach (array('admin', 'home') as $area) {
            foreach (mjThemeFolders($area) as $id => $theme) {
                if ((int)$theme['bs'] !== 5) {
                    continue;
                }
                $list[] = array('id' => $id, 'area' => $area, 'scheme' => $theme['scheme'], 'label' => $id);
            }
        }
        return $list;
    }

    private function readTokens()
    {
        return array(
            'accent' => gr('tk_accent'),
            'bg1' => gr('tk_bg1'),
            'bg2' => gr('tk_bg2'),
            'text' => gr('tk_text'),
            'border' => gr('tk_border'),
            'radius' => gr('tk_radius'),
            'font' => gr('tk_font'),
        );
    }

    // normalised tokens, or false if anything is out of range
    private function validTokens($t)
    {
        $res = array();
        foreach (array('accent', 'bg1', 'bg2', 'text', 'border') as $k) {
            if (!isset($t[$k]) || !is_string($t[$k]) || !preg_match('/^#[0-9a-fA-F]{6}$/', $t[$k])) {
                return false;
            }
            $res[$k] = strtolower($t[$k]);
        }
        $radius = isset($t['radius']) ? (string)$t['radius'] : '';
        if (!preg_match('/^\d{1,2}$/', $radius) || (int)$radius > 20) {
            return false;
        }
        $res['radius'] = (int)$radius;
        $font = isset($t['font']) ? (string)$t['font'] : 'base';
        if ($font != 'base' && !isset($this->fonts[$font])) {
            return false;
        }
        $res['font'] = $font;
        return $res;
    }

    private function fail($msg)
    {
        return array('ok' => false, 'msg' => $msg);
    }

    function saveFork($area, $scheme, $baseId, $name, $tokens)
    {
        if (!in_array($area, array('admin', 'home'), true) || !in_array($scheme, array('light', 'dark'), true)) {
            return $this->fail($this->lang('THEMEEDITOR_ERR_PARAMS', 'Invalid parameters'));
        }
        $name = strtolower((string)$name);
        if (!preg_match('/^[a-z0-9_]{1,32}$/', $name)) {
            return $this->fail($this->lang('THEMEEDITOR_ERR_NAME', 'Name: only a-z, 0-9 and _ (up to 32 characters)'));
        }
        $t = $this->validTokens($tokens);
        if ($t === false) {
            return $this->fail($this->lang('THEMEEDITOR_ERR_TOKENS', 'Invalid token values'));
        }

        // the base must be a real bs5 theme of the same area and scheme
        $themes = mjThemeFolders($area);
        if (!isset($themes[$baseId]) || (int)$themes[$baseId]['bs'] !== 5 || $themes[$baseId]['scheme'] !== $scheme) {
            return $this->fail($this->lang('THEMEEDITOR_ERR_BASE', 'Base theme not found'));
        }
        $baseFolder = substr((string)$baseId, 4); // strip "bs5-"
        if (!preg_match('/^(light|dark)(-[a-z0-9_]+)?$/', $baseFolder)) {
            return $this->fail($this->lang('THEMEEDITOR_ERR_BASE', 'Base theme not found'));
        }

        $root = ROOT . 'css/themes/' . $area . '/bs5/';
        $srcDir = $root . $baseFolder . '/';
        $dstFolder = $scheme . '-' . $name;
        $dstDir = $root . $dstFolder . '/';

        // always a new folder: never overwrite an existing theme
        if (file_exists($dstDir)) {
            return $this->fail($this->lang('THEMEEDITOR_ERR_EXISTS', 'A theme with this name already exists'));
        }

        $base = @file_get_contents($srcDir . 'custom.css');
        if ($base === false) {
            return $this->fail($this->lang('THEMEEDITOR_ERR_READ', 'Cannot read the base theme'));
        }
        // forking a fork: drop its previous editor block, the new one replaces it
        $base = preg_replace('~\R?/\* === theme-editor:begin.*?/\* === theme-editor:end === \*/\R?~s', "\n", $base);
        $css = rtrim($base) . "\n\n" . $this->buildCss($t, $scheme);

        if (!@mkdir($dstDir, 0755)) {
            $this->log('mkdir failed: ' . $dstDir);
            return $this->fail($this->lang('THEMEEDITOR_ERR_WRITE', 'Cannot write the theme folder'));
        }
        if (@file_put_contents($dstDir . 'custom.css', $css) === false) {
            @rmdir($dstDir);
            return $this->fail($this->lang('THEMEEDITOR_ERR_WRITE', 'Cannot write the theme folder'));
        }
        if (is_file($srcDir . 'blockly.css')) {
            @copy($srcDir . 'blockly.css', $dstDir . 'blockly.css');
        }

        clearstatcache();
        $this->log('written: ' . $dstDir . ' custom.css=' . (is_file($dstDir . 'custom.css') ? filesize($dstDir . 'custom.css') . ' bytes' : 'MISSING'));

        return array(
            'ok' => true,
            'dir' => $dstDir,
            'id' => 'bs5-' . $dstFolder,
            'area' => $area,
            'msg' => $this->lang('THEMEEDITOR_SAVED', 'Theme saved') . ': bs5-' . $dstFolder,
        );
    }

    private function hexToRgb($hex)
    {
        return hexdec(substr($hex, 1, 2)) . ', ' . hexdec(substr($hex, 3, 2)) . ', ' . hexdec(substr($hex, 5, 2));
    }

    // darken toward black by factor $f (0..1), same as the editor preview
    private function darken($hex, $f)
    {
        $res = '#';
        foreach (array(1, 3, 5) as $i) {
            $c = (int)round(hexdec(substr($hex, $i, 2)) * (1 - $f));
            $res .= sprintf('%02x', max(0, min(255, $c)));
        }
        return $res;
    }

    // the same block js/themeeditor.js builds for the live preview
    function buildCss($t, $scheme)
    {
        $dark = ($scheme == 'dark');
        $sel = $dark ? '[data-bs-theme="dark"]' : ':root';
        $btnSel = $dark ? '[data-bs-theme="dark"] .btn-primary' : '.btn-primary';
        $hover = $this->darken($t['accent'], 0.12);
        $active = $this->darken($t['accent'], 0.18);

        $vars = array(
            "\t--bs-primary: " . $t['accent'] . ';',
            "\t--bs-primary-rgb: " . $this->hexToRgb($t['accent']) . ';',
            "\t--bs-body-bg: " . $t['bg1'] . ';',
            "\t--bs-secondary-bg: " . $t['bg2'] . ';',
            "\t--bs-tertiary-bg: " . $t['bg2'] . ';',
            "\t--bs-body-color: " . $t['text'] . ';',
            "\t--bs-border-color: " . $t['border'] . ';',
            "\t--bs-border-radius: " . $t['radius'] . 'px;',
            "\t--bs-link-color: " . $t['accent'] . ';',
            "\t--bs-link-hover-color: " . $hover . ';',
        );
        if ($t['font'] != 'base' && isset($this->fonts[$t['font']])) {
            $vars[] = "\t--bs-body-font-family: " . $this->fonts[$t['font']] . ';';
        }
        $btn = array(
            "\t--bs-btn-bg: " . $t['accent'] . ';',
            "\t--bs-btn-border-color: " . $t['accent'] . ';',
            "\t--bs-btn-hover-bg: " . $hover . ';',
            "\t--bs-btn-hover-border-color: " . $hover . ';',
            "\t--bs-btn-active-bg: " . $active . ';',
            "\t--bs-btn-active-border-color: " . $active . ';',
        );
        $meta = 'accent=' . $t['accent'] . ';bg1=' . $t['bg1'] . ';bg2=' . $t['bg2']
            . ';text=' . $t['text'] . ';border=' . $t['border'] . ';radius=' . $t['radius'] . ';font=' . $t['font'];

        return "/* === theme-editor:begin v1 === */\n"
            . "/* tokens: " . $meta . " */\n"
            . $sel . " {\n" . implode("\n", $vars) . "\n}\n"
            . $btnSel . " {\n" . implode("\n", $btn) . "\n}\n"
            . "/* === theme-editor:end === */\n";
    }
}
