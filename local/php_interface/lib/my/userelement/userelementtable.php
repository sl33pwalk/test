<?php
namespace My\UserElement;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\Relations\Reference;
use Bitrix\Main\ORM\Query\Join;
class UserElementTable extends DataManager
{
    public static function getTableName()
    {
        return 'my_user_element_table';
    }

    public static function getMap()
    {
        return [
            (new IntegerField('ID'))->configurePrimary()->configureAutocomplete(),
            (new IntegerField('USER_ID'))->configureRequired(),
            (new IntegerField('ELEMENT_ID'))->configureRequired(),

            new Reference(
                'USER',
                \Bitrix\Main\UserTable::class,
                Join::on('this.USER_ID', 'ref.ID')
            ),

            new Reference(
                'ELEMENT',
                \Bitrix\Iblock\ElementTable::class,
                Join::on('this.ELEMENT_ID', 'ref.ID')
            ),
        ];
    }
}
