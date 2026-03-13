<?php
// /local/modules/ваш.модуль/admin/menu.php

IncludeModuleLangFile(__FILE__);

$aMenu = array(
    'parent_menu' => 'global_menu_services',
    'section' => 'clinic_schedule',
    'sort' => 100,
    'text' => 'Расписание врачей',
    'title' => 'Управление расписанием врачей',
    'url' => 'clinic_schedule.php?lang=' . LANGUAGE_ID,
    'icon' => '',
    'page_icon' => ''
);

return $aMenu;
