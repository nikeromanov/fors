<?php

namespace Sprint\Migration;

use Bitrix\Main\Loader;
use Sprint\Migration\Exceptions\MigrationException;

class DrivingLessonsHeading20261204112411 extends Version
{
    protected $author = "admin";

    protected $description = "Уровень заголовка блока дополнительных занятий на странице вождения";

    protected $moduleVersion = "5.6.4";

    public function up()
    {
        $this->setHeadingLevel(3);
    }

    public function down()
    {
        $this->setHeadingLevel(2);
    }

    private function setHeadingLevel(int $level): void
    {
        if (!Loader::includeModule('iblock')) {
            throw new MigrationException('Модуль iblock не подключён');
        }

        $elements = \CIBlockElement::GetList(
            [],
            ['IBLOCK_ID' => 26, 'ACTIVE' => 'Y'],
            false,
            ['nTopCount' => 2],
            ['ID', 'DETAIL_TEXT', 'DETAIL_TEXT_TYPE']
        );
        $element = $elements->Fetch();
        if (!$element || $elements->Fetch() || $element['DETAIL_TEXT_TYPE'] !== 'html') {
            throw new MigrationException('Не найден единственный активный элемент с HTML страницы вождения');
        }

        $html = (string) $element['DETAIL_TEXT'];
        $updated = preg_replace_callback(
            '~<h([23])(\s+id="driving-(?:lessons|useful)-title">[^<]*</h)\1>~u',
            static fn(array $match): string => '<h' . $level . $match[2] . $level . '>',
            $html,
            -1,
            $matches
        );
        if ($updated === null || $matches !== 1) {
            throw new MigrationException('Не удалось однозначно определить заголовок блока дополнительных занятий');
        }
        if ($updated === $html) {
            return;
        }

        $writer = new \CIBlockElement();
        if (!$writer->Update((int) $element['ID'], ['DETAIL_TEXT' => $updated])) {
            throw new MigrationException($writer->LAST_ERROR);
        }
    }
}
