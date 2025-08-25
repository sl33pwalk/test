<?

use Bitrix\Main\Loader;
use Bitrix\Iblock\ElementTable;
use Bitrix\Main\FileTable;
use Bitrix\Iblock\ElementPropertyTable;
use Bitrix\Iblock\SectionTable;
use Bitrix\Main\ORM\Query\Join;

$mapFile = $_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/lib/my/iblock/elementsectionmap.php';
if (file_exists($mapFile)) {
    require_once $mapFile;
} else {
    throw new \RuntimeException('DataManager файл не найден: ' . $mapFile);
}

if (!Loader::includeModule('iblock')) {
    throw new \RuntimeException('Модуль iblock не установлен');
}

$iblockId = 1;

$propRow = \Bitrix\Iblock\PropertyTable::getList([
    'filter' => ['CODE' => 'COLOR', 'IBLOCK_ID' => $iblockId],
    'select' => ['ID']
])->fetch();

if (!$propRow) {
    throw new \RuntimeException('Свойство COLOR не найдено в iblock ' . $iblockId);
}
$colorPropId = (int)$propRow['ID'];

$query = ElementTable::query()
    ->setSelect([
        'ID',
        'NAME',
        'CODE',
        'FILE_SUBDIR'    => 'FILE.SUBDIR',
        'FILE_FILE_NAME' => 'FILE.FILE_NAME',
        'SECTION_NAME'   => 'SECTION.NAME',
        'PROP_VALUE'     => 'PROP.VALUE',
    ])
    ->setFilter(['=IBLOCK_ID' => $iblockId])
    ->setOrder(['ID' => 'DESC'])
    ->setLimit(500);

$query->registerRuntimeField('', new \Bitrix\Main\ORM\Fields\Relations\Reference(
    'FILE',
    FileTable::class,
    Join::on('this.PREVIEW_PICTURE', 'ref.ID'),
    ['join_type' => 'LEFT']
));

$query->registerRuntimeField('', new \Bitrix\Main\ORM\Fields\Relations\Reference(
    'ES',
    \My\Iblock\ElementSectionMapTable::class,
    Join::on('this.ID', 'ref.IBLOCK_ELEMENT_ID'),
    ['join_type' => 'LEFT']
));

$query->registerRuntimeField('', new \Bitrix\Main\ORM\Fields\Relations\Reference(
    'SECTION',
    SectionTable::class,
    Join::on('ref.ID', 'this.ES.IBLOCK_SECTION_ID'),
    ['join_type' => 'LEFT']
));

$query->registerRuntimeField('', new \Bitrix\Main\ORM\Fields\Relations\Reference(
    'PROP',
    ElementPropertyTable::class,
    Join::on('this.ID', 'ref.IBLOCK_ELEMENT_ID')->where('ref.IBLOCK_PROPERTY_ID', '=', $colorPropId),
    ['join_type' => 'LEFT']
));

$rs = $query->exec();

$elements = [];
while ($row = $rs->fetch()) {
    $id = (int)$row['ID'];
    if (!isset($elements[$id])) {
        $elements[$id] = [
            'ID' => $id,
            'NAME' => $row['NAME'],
            'CODE' => $row['CODE'],
            'PICTURE' => null,
            'SECTION' => null,
            'COLOR' => [],
        ];
        if (!empty($row['FILE_SUBDIR']) && !empty($row['FILE_FILE_NAME'])) {
            $elements[$id]['PICTURE'] = '/upload/' . ltrim($row['FILE_SUBDIR'], '/') . '/' . $row['FILE_FILE_NAME'];
        }
    }

    if (empty($elements[$id]['SECTION']) && !empty($row['SECTION_NAME'])) {
        $elements[$id]['SECTION'] = $row['SECTION_NAME'];
    }

    if ($row['PROP_VALUE'] !== null) {
        $val = $row['PROP_VALUE'];
        if (!in_array($val, $elements[$id]['COLOR'], true)) {
            $elements[$id]['COLOR'][] = $val;
        }
    }
}

usort($elements, function($a, $b) { return $b['ID'] <=> $a['ID']; });
$elements = array_slice($elements, 0, 3);

$res = [];
foreach ($elements as $item) {
    $res[] = [
        'NAME' => $item['NAME'],
        'CODE' => $item['CODE'],
        'PICTURE' => $item['PICTURE'],
        'SECTION' => $item['SECTION'],
        'COLOR' => $item['COLOR'],
    ];
}

header('Content-Type: application/json; charset=utf-8');
global $OUTPUT; 
$OUTPUT = json_encode($res, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);