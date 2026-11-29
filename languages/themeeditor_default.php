<?php
/*
	Default language file for themeeditor module
*/


$dictionary = array(
	'THEMEEDITOR_TITLE'			=> 'Theme editor',
	'THEMEEDITOR_HINT'			=> 'Adjust the tokens, the preview updates live. Saving creates a new theme as a fork of the base one.',
	'THEMEEDITOR_AREA'			=> 'Area',
	'THEMEEDITOR_AREA_ADMIN'		=> 'Control panel',
	'THEMEEDITOR_AREA_HOME'			=> 'Home pages',
	'THEMEEDITOR_SCHEME'			=> 'Scheme',
	'THEMEEDITOR_SCHEME_LIGHT'		=> 'Light',
	'THEMEEDITOR_SCHEME_DARK'		=> 'Dark',
	'THEMEEDITOR_BASE'			=> 'Base theme',
	'THEMEEDITOR_TK_ACCENT'			=> 'Accent',
	'THEMEEDITOR_TK_BG1'			=> 'Page background',
	'THEMEEDITOR_TK_BG2'			=> 'Surface background',
	'THEMEEDITOR_TK_TEXT'			=> 'Text',
	'THEMEEDITOR_TK_BORDER'			=> 'Border',
	'THEMEEDITOR_TK_RADIUS'			=> 'Radius',
	'THEMEEDITOR_TK_FONT'			=> 'Font',
	'THEMEEDITOR_FONT_BASE'			=> '- as in the base theme',
	'THEMEEDITOR_NAME'			=> 'New theme name',
	'THEMEEDITOR_SAVE'			=> 'Save',
	'THEMEEDITOR_RESET'			=> 'Reset',
	'THEMEEDITOR_SAVED'			=> 'Theme saved',
	'THEMEEDITOR_SWITCH'			=> 'Switch to it',
	'THEMEEDITOR_HOME_HINT'			=> 'Select it for the home pages in the system settings (theme).',
	'THEMEEDITOR_ERR_PARAMS'		=> 'Invalid parameters',
	'THEMEEDITOR_ERR_NAME'			=> 'Name: only a-z, 0-9 and _ (up to 32 characters)',
	'THEMEEDITOR_ERR_TOKENS'		=> 'Invalid token values',
	'THEMEEDITOR_ERR_BASE'			=> 'Base theme not found',
	'THEMEEDITOR_ERR_EXISTS'		=> 'A theme with this name already exists',
	'THEMEEDITOR_ERR_READ'			=> 'Cannot read the base theme',
	'THEMEEDITOR_ERR_WRITE'			=> 'Cannot write the theme folder',
	'THEMEEDITOR_WARN_NOT_LISTED'	=> 'The folder was created, but the system does not list this theme',
);

foreach($dictionary as $key => $value) {
	if(!defined('LANG_'.$key)) {
		define('LANG_'.$key, $value);
	}
}

?>
