<?php
/*
	Russian language file for themeeditor module
*/


$dictionary = array(
	'THEMEEDITOR_TITLE'			=> 'Редактор тем',
	'THEMEEDITOR_HINT'			=> 'Настройте токены — превью обновляется сразу. Сохранение создаёт новую тему-копию базовой.',
	'THEMEEDITOR_AREA'			=> 'Область',
	'THEMEEDITOR_AREA_ADMIN'		=> 'Панель управления',
	'THEMEEDITOR_AREA_HOME'			=> 'Домашние страницы',
	'THEMEEDITOR_SCHEME'			=> 'Схема',
	'THEMEEDITOR_SCHEME_LIGHT'		=> 'Светлая',
	'THEMEEDITOR_SCHEME_DARK'		=> 'Тёмная',
	'THEMEEDITOR_BASE'			=> 'Базовая тема',
	'THEMEEDITOR_TK_ACCENT'			=> 'Акцент',
	'THEMEEDITOR_TK_BG1'			=> 'Фон страницы',
	'THEMEEDITOR_TK_BG2'			=> 'Фон поверхностей',
	'THEMEEDITOR_TK_TEXT'			=> 'Текст',
	'THEMEEDITOR_TK_BORDER'			=> 'Рамки',
	'THEMEEDITOR_TK_RADIUS'			=> 'Скругление',
	'THEMEEDITOR_TK_FONT'			=> 'Шрифт',
	'THEMEEDITOR_FONT_BASE'			=> '— как в базовой теме',
	'THEMEEDITOR_NAME'			=> 'Имя новой темы',
	'THEMEEDITOR_SAVE'			=> 'Сохранить',
	'THEMEEDITOR_RESET'			=> 'Сбросить',
	'THEMEEDITOR_SAVED'			=> 'Тема сохранена',
	'THEMEEDITOR_SWITCH'			=> 'Переключиться',
	'THEMEEDITOR_HOME_HINT'			=> 'Для домашних страниц выберите её в настройках системы (тема).',
	'THEMEEDITOR_ERR_PARAMS'		=> 'Неверные параметры',
	'THEMEEDITOR_ERR_NAME'			=> 'Имя: только a-z, 0-9 и _ (до 32 символов)',
	'THEMEEDITOR_ERR_TOKENS'		=> 'Неверные значения токенов',
	'THEMEEDITOR_ERR_BASE'			=> 'Базовая тема не найдена',
	'THEMEEDITOR_ERR_EXISTS'		=> 'Тема с таким именем уже существует',
	'THEMEEDITOR_ERR_READ'			=> 'Не удалось прочитать базовую тему',
	'THEMEEDITOR_ERR_WRITE'			=> 'Не удалось записать папку темы',
	'THEMEEDITOR_WARN_NOT_LISTED'	=> 'Папка создана, но система не видит эту тему в списке',
);

foreach($dictionary as $key => $value) {
	if(!defined('LANG_'.$key)) {
		define('LANG_'.$key, $value);
	}
}

?>
