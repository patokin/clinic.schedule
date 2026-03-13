<?php
use Bitrix\Main\Loader;

Loader::registerAutoLoadClasses(
    'clinic.schedule',
    [
        'Clinic\\Schedule\\ScheduleTable' => 'lib/ScheduleTable.php',
    ]
);