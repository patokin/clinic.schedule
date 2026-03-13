<?php
namespace Clinic\Schedule;

use Bitrix\Main\Entity;
use Bitrix\Main\Type;

class ScheduleTable extends Entity\DataManager
{
    public static function getTableName()
    {
        return 'pa_doctor_schedule';
    }

    public static function getMap()
    {
        return [
            new Entity\IntegerField('ID', [
                'primary' => true,
                'autocomplete' => true
            ]),
            new Entity\IntegerField('DOCTOR_ID', [
                'required' => true
            ]),
            new Entity\IntegerField('WEEKDAY', [
                'required' => true,
                'validation' => function() {
                    return [
                        new Entity\Validator\Range(1, 7)
                    ];
                }
            ]),
            new Entity\StringField('IS_WORKDAY', [
                'default' => 'N',
                'values' => ['Y', 'N']
            ]),
            new Entity\DatetimeField('TIME_FROM'),
            new Entity\DatetimeField('TIME_TO')
        ];
    }

    /**
     * Удалить расписание врача
     */
    public static function deleteByDoctor($doctorId)
    {
        $items = self::getList([
            'filter' => ['DOCTOR_ID' => $doctorId]
        ]);

        while ($item = $items->fetch()) {
            self::delete($item['ID']);
        }
    }
}