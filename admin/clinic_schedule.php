<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Bitrix\Main\Loader;
use Bitrix\Main\Context;
use Bitrix\Main\Type\DateTime;
use Clinic\Schedule\ScheduleTable;

$moduleId = 'clinic.schedule';

if (!Loader::includeModule($moduleId)) {
    ShowError('Не удалось подключить модуль ' . $moduleId);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    die();
}

// Проверка прав доступа
if (!$APPLICATION->GetGroupRight($moduleId) > 'D') {
    $APPLICATION->AuthForm('Доступ запрещен');
}

// Подключаем модуль инфоблоков для работы с врачами
Loader::includeModule('iblock');

// Инициализация
$request = Context::getCurrent()->getRequest();
$doctorId = (int)$request->get('doctor_id');
$step = $request->get('step');
$message = '';
$error = '';

// Обработка сохранения расписания
if ($request->isPost() && $request->getPost('save') && check_bitrix_sessid()) {
    $doctorId = (int)$request->getPost('doctor_id');

    if ($doctorId > 0) {
        $scheduleData = $request->getPost('schedule');
        $errors = [];

        // Валидация
        foreach ($scheduleData as $weekday => $data) {
            if ($data['is_workday'] === 'Y') {
                $timeFrom = trim($data['time_from']);
                $timeTo = trim($data['time_to']);

                if (empty($timeFrom) || empty($timeTo)) {
                    $errors[] = 'Для рабочего дня "' . getDayName($weekday) . '" необходимо указать время начала и окончания';
                } elseif (strtotime($timeFrom) >= strtotime($timeTo)) {
                    $errors[] = 'Для дня "' . getDayName($weekday) . '" время начала должно быть меньше времени окончания';
                }
            }
        }

        if (empty($errors)) {
            // Удаляем старое расписание
            ScheduleTable::deleteByDoctor($doctorId);

            // Сохраняем новое
            foreach ($scheduleData as $weekday => $data) {
                $fields = [
                    'DOCTOR_ID' => $doctorId,
                    'WEEKDAY' => $weekday,
                    'IS_WORKDAY' => ($data['is_workday'] === 'Y') ? 'Y' : 'N'
                ];

                if ($fields['IS_WORKDAY'] === 'Y' && !empty($data['time_from']) && !empty($data['time_to'])) {
                    // Создаем объекты DateTime с фиктивной датой (чтобы сохранить только время)
                    $fields['TIME_FROM'] = DateTime::createFromPhp(new \DateTime('1970-01-01 ' . $data['time_from'] . ':00'));
                    $fields['TIME_TO'] = DateTime::createFromPhp(new \DateTime('1970-01-01 ' . $data['time_to'] . ':00'));
                }

                ScheduleTable::add($fields);
            }

            $message = 'Расписание успешно сохранено';
        } else {
            $error = implode('<br>', $errors);
        }
    } else {
        $error = 'Не выбран врач';
    }
}

// Загрузка существующего расписания
$currentSchedule = [];
if ($doctorId > 0) {
    $schedule = ScheduleTable::getList([
        'filter' => ['DOCTOR_ID' => $doctorId],
        'order' => ['WEEKDAY' => 'ASC']
    ]);

    while ($item = $schedule->fetch()) {
        $currentSchedule[$item['WEEKDAY']] = [
            'IS_WORKDAY' => $item['IS_WORKDAY'],
            'TIME_FROM' => $item['TIME_FROM'] instanceof DateTime ? $item['TIME_FROM']->format('H:i') : '',
            'TIME_TO' => $item['TIME_TO'] instanceof DateTime ? $item['TIME_TO']->format('H:i') : ''
        ];
    }
}

// Получение списка врачей из инфоблока
$doctors = [];
$iblockId = 15;

$filter = ['ACTIVE' => 'Y'];
if ($iblockId > 0) {
    $filter['IBLOCK_ID'] = $iblockId;
}

$dbRes = CIBlockElement::GetList(
    ['NAME' => 'ASC'],
    $filter,
    false,
    false,
    ['ID', 'NAME']
);

while ($arDoctor = $dbRes->Fetch()) {
    $doctors[$arDoctor['ID']] = '[' . $arDoctor['ID'] . '] ' . $arDoctor['NAME'];
}

function getDayName($weekday) {
    $days = [
        1 => 'Понедельник',
        2 => 'Вторник',
        3 => 'Среда',
        4 => 'Четверг',
        5 => 'Пятница',
        6 => 'Суббота',
        7 => 'Воскресенье'
    ];
    return $days[$weekday] ?? '';
}

// Заголовок страницы
$APPLICATION->SetTitle('Управление расписанием врачей');

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';
?>

    <style>
        .schedule-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: #fff;
            border: 1px solid #d3d3d3;
        }

        .schedule-table th {
            background: #e4edf5;
            padding: 12px 10px;
            text-align: center;
            font-weight: bold;
            border: 1px solid #d3d3d3;
        }

        .schedule-table td {
            padding: 12px 10px;
            border: 1px solid #d3d3d3;
            vertical-align: middle;
        }

        .schedule-table td:first-child {
            font-weight: bold;
            background: #f5f9fd;
            width: 15%;
        }

        .schedule-table td:nth-child(2) {
            width: 10%;
            text-align: center;
        }

        .schedule-table td:nth-child(3),
        .schedule-table td:nth-child(4) {
            width: 15%;
        }

        .schedule-table input[type="checkbox"] {
            transform: scale(1.2);
        }

        .schedule-table input[type="time"] {
            width: 130px;
            padding: 6px 8px;
            border: 1px solid #a4a4a4;
            border-radius: 3px;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        }

        .schedule-table input[type="time"]:focus {
            border-color: #3892d3;
            box-shadow: 0 0 0 2px rgba(56,146,211,0.1);
            outline: none;
        }

        .schedule-table input[type="time"]:disabled {
            background: #f0f0f0;
            border-color: #c0c0c0;
        }

        .adm-btn-save {
            margin: 20px 0;
            padding: 8px 30px;
        }

        .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
        }

        .status-workday {
            background: #4caf50;
        }

        .status-dayoff {
            background: #f44336;
        }

        .doctor-info {
            background: #eef5f9;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
            border-left: 4px solid #2b6fb0;
        }

        .time-separator {
            margin: 0 5px;
            color: #666;
        }
    </style>

<?php if ($message): ?>
    <div class="adm-info-message" style="margin: 15px 0;"><?= htmlspecialcharsbx($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="adm-info-message adm-info-message-error" style="margin: 15px 0;"><?= $error ?></div>
<?php endif; ?>

    <form method="post" action="<?= $APPLICATION->GetCurPage() ?>?lang=<?= LANGUAGE_ID ?>" id="doctor-select-form">
        <?= bitrix_sessid_post() ?>

        <table class="adm-detail-content-table edit-table" style="width: 600px;">
            <tr>
                <td width="30%" class="adm-detail-content-cell-l">Выберите врача:</td>
                <td width="70%" class="adm-detail-content-cell-r">
                    <select name="doctor_id" onchange="document.getElementById('doctor-select-form').submit()" style="width: 300px;">
                        <option value="">— Выберите врача —</option>
                        <?php foreach ($doctors as $id => $name): ?>
                            <option value="<?= $id ?>" <?= ($doctorId == $id) ? 'selected' : '' ?>>
                                <?= htmlspecialcharsbx($name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($doctorId > 0): ?>
                        <input type="hidden" name="step" value="edit">
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </form>

<?php if ($doctorId > 0): ?>
    <div class="doctor-info">
        <strong>Редактирование расписания для:</strong>
        <?= htmlspecialcharsbx($doctors[$doctorId] ?? 'Врач #' . $doctorId) ?>
    </div>

    <form method="post" action="<?= $APPLICATION->GetCurPage() ?>?lang=<?= LANGUAGE_ID ?>">
        <?= bitrix_sessid_post() ?>
        <input type="hidden" name="doctor_id" value="<?= $doctorId ?>">

        <table class="schedule-table">
            <thead>
            <tr>
                <th>День недели</th>
                <th>Рабочий день</th>
                <th>Время начала</th>
                <th>Время окончания</th>
            </tr>
            </thead>
            <tbody>
            <?php for ($weekday = 1; $weekday <= 7; $weekday++): ?>
                <?php
                $dayData = $currentSchedule[$weekday] ?? ['IS_WORKDAY' => 'N', 'TIME_FROM' => '', 'TIME_TO' => ''];
                $isWorkday = ($dayData['IS_WORKDAY'] == 'Y');
                $dayName = getDayName($weekday);

                // Подсветка выходных
                $rowClass = '';
                if ($weekday >= 6) {
                    $rowClass = $isWorkday ? '' : ' style="background: #fff0f0;"';
                }
                ?>
                <tr<?= $rowClass ?>>
                    <td>
                        <span class="status-indicator <?= $isWorkday ? 'status-workday' : 'status-dayoff' ?>"></span>
                        <?= $dayName ?>
                        <?php if ($weekday >= 6): ?>
                            <span style="color: #999; font-size: 11px; margin-left: 5px;">(выходной)</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                        <input type="hidden" name="schedule[<?= $weekday ?>][is_workday]" value="N">
                        <input type="checkbox"
                               name="schedule[<?= $weekday ?>][is_workday]"
                               value="Y"
                            <?= $isWorkday ? 'checked' : '' ?>
                               onchange="toggleTimeFields(this, <?= $weekday ?>)"
                               id="workday_<?= $weekday ?>">
                    </td>
                    <td>
                        <input type="time"
                               name="schedule[<?= $weekday ?>][time_from]"
                               value="<?= htmlspecialcharsbx($dayData['TIME_FROM']) ?>"
                               id="time_from_<?= $weekday ?>"
                            <?= $isWorkday ? '' : 'disabled' ?>
                               step="60"
                               placeholder="ЧЧ:ММ">
                    </td>
                    <td>
                        <input type="time"
                               name="schedule[<?= $weekday ?>][time_to]"
                               value="<?= htmlspecialcharsbx($dayData['TIME_TO']) ?>"
                               id="time_to_<?= $weekday ?>"
                            <?= $isWorkday ? '' : 'disabled' ?>
                               step="60"
                               placeholder="ЧЧ:ММ">
                    </td>
                </tr>
            <?php endfor; ?>
            </tbody>
        </table>

        <div style="text-align: center; margin: 25px 0;">
            <input type="submit" name="save" value="Сохранить расписание" class="adm-btn-save">
            <input type="button" value="Отмена" onclick="location.href='<?= $APPLICATION->GetCurPage() ?>?lang=<?= LANGUAGE_ID ?>'" class="adm-btn">
        </div>
    </form>

    <script>
        function toggleTimeFields(checkbox, weekday) {
            var timeFrom = document.getElementById('time_from_' + weekday);
            var timeTo = document.getElementById('time_to_' + weekday);
            var row = checkbox.closest('tr');
            var indicator = row.querySelector('.status-indicator');

            timeFrom.disabled = !checkbox.checked;
            timeTo.disabled = !checkbox.checked;

            if (!checkbox.checked) {
                timeFrom.value = '';
                timeTo.value = '';
                if (indicator) {
                    indicator.className = 'status-indicator status-dayoff';
                }
            } else {
                if (indicator) {
                    indicator.className = 'status-indicator status-workday';
                }
            }
        }

        // Дополнительная валидация времени при отправке формы
        document.querySelector('form[action*="<?= $APPLICATION->GetCurPage() ?>"]').onsubmit = function(e) {
            var hasErrors = false;
            var errorMessage = '';

            <?php for ($weekday = 1; $weekday <= 7; $weekday++): ?>
            var checkbox = document.getElementById('workday_<?= $weekday ?>');
            if (checkbox && checkbox.checked) {
                var timeFrom = document.getElementById('time_from_<?= $weekday ?>').value;
                var timeTo = document.getElementById('time_to_<?= $weekday ?>').value;

                if (!timeFrom || !timeTo) {
                    hasErrors = true;
                    errorMessage += '• Для <?= getDayName($weekday) ?> необходимо указать время начала и окончания\n';
                } else if (timeFrom >= timeTo) {
                    hasErrors = true;
                    errorMessage += '• Для <?= getDayName($weekday) ?> время начала должно быть меньше времени окончания\n';
                }
            }
            <?php endfor; ?>

            if (hasErrors) {
                alert('Ошибки в расписании:\n' + errorMessage);
                e.preventDefault();
                return false;
            }
        };
    </script>
<?php endif; ?>

<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
?>