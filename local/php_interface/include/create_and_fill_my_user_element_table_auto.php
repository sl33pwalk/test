<?php
use Bitrix\Main\Loader;
use Bitrix\Main\Application;
use Bitrix\Main\ORM\Tools\SchemaTool;
use Bitrix\Iblock\ElementTable;
use Bitrix\Main\UserTable;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
}

if (!Loader::includeModule('main') || !Loader::includeModule('iblock')) {
    throw new \RuntimeException('Не загружены модули main/iblock');
}

$umap = $_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/lib/my/userelement/userelementtable.php';
if (!file_exists($umap)) {
    throw new \RuntimeException('DataManager UserElement файл не найден: ' . $umap);
}
require_once $umap;
use My\UserElement\UserElementTable;

$iblockId = 2;
$createCount = 3;

$connection = Application::getConnection();
$tableName = UserElementTable::getTableName();

if (!$connection->isTableExists($tableName)) {

    if (class_exists('\\Bitrix\\Main\\ORM\\Tools\\SchemaTool')) {
        try {
            SchemaTool::createDbTable(UserElementTable::getEntity());
        } catch (\Throwable $e) {
            throw new \RuntimeException('Ошибка при создании таблицы через SchemaTool: ' . $e->getMessage());
        }
    } else {
        // :)
        $sql = "
            CREATE TABLE IF NOT EXISTS `{$tableName}` (
                `ID` INT(11) NOT NULL AUTO_INCREMENT,
                `USER_ID` INT(11) NOT NULL,
                `ELEMENT_ID` INT(11) NOT NULL,
                PRIMARY KEY (`ID`),
                KEY `IX_USER_ID` (`USER_ID`),
                KEY `IX_ELEMENT_ID` (`ELEMENT_ID`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
        ";

        try {
            $connection->queryExecute($sql);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Ошибка при создании таблицы через SQL: ' . $e->getMessage());
        }
    }
}

$elementIds = [];
$iblockElement = new CIBlockElement();

for ($i = 0; $i < $createCount; $i++) {
    $uniq = time() . rand(100, 999);
    $fields = [
        'IBLOCK_ID' => $iblockId,
        'NAME' => "Элемент {$uniq}",
        'ACTIVE' => 'Y',
        'CODE' => 'auto_' . $uniq,
    ];

    $newId = $iblockElement->Add($fields);
    if ($newId) {
        $elementIds[] = (int) $newId;
    } else {
        throw new \RuntimeException('Не удалось создать элемент: ' . $iblockElement->LAST_ERROR);
    }
}

$userIds = [];
$users = UserTable::getList(['select' => ['ID'], 'order' => ['ID' => 'ASC'], 'limit' => 3])->fetchAll();
foreach ($users as $u)
    $userIds[] = (int) $u['ID'];
if (empty($userIds))
    $userIds = [1];

$inserted = [];
for ($i = 0; $i < $createCount; $i++) {
    $userId = $userIds[$i % count($userIds)];
    $elementId = $elementIds[$i % count($elementIds)];

    $add = UserElementTable::add([
        'USER_ID' => $userId,
        'ELEMENT_ID' => $elementId,
    ]);

    if ($add->isSuccess()) {
        $inserted[] = [
            'ID' => $add->getId(),
            'USER_ID' => $userId,
            'ELEMENT_ID' => $elementId,
        ];
    } else {
        AddMessage2Log('Ошибка добавления элемента в UserElementTable: ' . implode('; ', $add->getErrorMessages()), 'create_my_table');
    }
}

$query = UserElementTable::query()
    ->setSelect(['ID', 'USER_ID', 'ELEMENT_ID', 'USER_LOGIN' => 'USER.LOGIN', 'ELEMENT_NAME' => 'ELEMENT.NAME'])
    ->setOrder(['ID' => 'DESC'])
    ->setLimit(100);

$rows = $query->exec()->fetchAll();

header('Content-Type: application/json; charset=utf-8');
global $INSERTED;
$INSERTED = json_encode([
    'table' => $tableName,
    'created_elements' => $elementIds,
    'inserted_rows' => $inserted,
    'table_rows' => $rows,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);