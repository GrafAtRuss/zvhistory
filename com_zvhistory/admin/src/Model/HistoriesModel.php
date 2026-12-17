<?php

namespace GrafAtRuss\Component\Zvhistory\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;

class HistoriesModel extends BaseDatabaseModel
{
    public function getItems(): array
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__zvhistory'))
            ->order($db->quoteName('updated') . ' DESC');
        $db->setQuery($query, 0, 300);

        return $db->loadObjectList() ?: [];
    }
}
