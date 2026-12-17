<?php

namespace GrafAtRuss\Component\Zvhistory\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = []): static
    {
        $this->app->allowCache(false);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><meta charset="utf-8"><title>'
            . htmlspecialchars(Text::_('COM_ZVHISTORY'), ENT_QUOTES, 'UTF-8')
            . '</title><h1>'
            . htmlspecialchars(Text::_('COM_ZVHISTORY'), ENT_QUOTES, 'UTF-8')
            . '</h1><p>'
            . htmlspecialchars(Text::_('COM_ZVHISTORY_PUBLIC'), ENT_QUOTES, 'UTF-8')
            . '</p>';
        $this->app->close();
    }
}
