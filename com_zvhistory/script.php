<?php

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

class Com_ZvhistoryInstallerScript
{
    public function preflight($type, $parent): bool
    {
        if ($type === 'uninstall') {
            return true;
        }

        if (version_compare(PHP_VERSION, '8.2.0', '<')) {
            throw new \RuntimeException('com_zvhistory requires PHP 8.2 or newer.');
        }

        if (version_compare(JVERSION, '5.1.0', '<')) {
            throw new \RuntimeException('com_zvhistory requires Joomla 5.1 or Joomla 6.');
        }

        return true;
    }

    public function postflight($type, $parent): void
    {
        if ($type === 'uninstall') {
            return;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('params'))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_zvhistory'));
        $raw = (string) $db->setQuery($query)->loadResult();
        $params = new Registry($raw);

        if ((string) $params->get('api_key', '') === '') {
            $params->set('api_key', 'c4e8a1b09f6d2745ab31e0c87d5f2a64');
            $params->set('api_enabled', 1);
            $update = $db->getQuery(true)
                ->update($db->quoteName('#__extensions'))
                ->set($db->quoteName('params') . ' = ' . $db->quote($params->toString()))
                ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('com_zvhistory'));
            $db->setQuery($update)->execute();
        }
    }
}
