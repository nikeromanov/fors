<?php

namespace Sprint\Migration;

use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;
use Fors\SitemapPolicy;
use Sprint\Migration\Exceptions\MigrationException;

class Version20261207104129 extends Version
{
    protected $author = "admin";

    protected $description = "Убрать дубль страницы онлайн-обучения из поискового индекса";

    protected $moduleVersion = "5.6.4";

    public function up()
    {
        if (!Loader::includeModule('iblock') || !Loader::includeModule('search')
            || Option::get('main', SitemapPolicy::OPTION, 'N') !== 'Y') {
            throw new MigrationException('Сначала включите политику исключений Sitemap');
        }

        $elements = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => 41,
            '=CODE' => 'online-traning-main',
            'CHECK_PERMISSIONS' => 'N',
        ], false, false, ['ID']);

        while ($element = $elements->Fetch()) {
            $id = (int)$element['ID'];
            \CIBlockElement::UpdateSearch($id, true);
            if (\CSearch::GetIndex('iblock', $id)) {
                throw new MigrationException('Дубль страницы онлайн-обучения остался в поисковом индексе');
            }
        }
    }

    public function down()
    {
        $this->outInfo('После отката кода переиндексируйте элемент онлайн-обучения и пересоздайте Sitemap');
    }
}
