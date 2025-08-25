<?
namespace My\Iblock;


use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\IntegerField;

class ElementSectionMapTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'b_iblock_section_element';
    }
    public static function getMap(): array
    {
        return [
            (new IntegerField('IBLOCK_ELEMENT_ID'))->configurePrimary()->configureRequired(),
            (new IntegerField('IBLOCK_SECTION_ID'))->configurePrimary()->configureRequired(),
        ];
    }
}