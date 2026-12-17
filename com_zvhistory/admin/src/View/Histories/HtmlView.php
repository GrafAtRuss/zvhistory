<?php

namespace GrafAtRuss\Component\Zvhistory\Administrator\View\Histories;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    public array $items = [];

    public function display($tpl = null): void
    {
        $this->items = $this->getModel()->getItems();
        ToolbarHelper::title(Text::_('COM_ZVHISTORY'), 'clock');
        ToolbarHelper::preferences('com_zvhistory');
        parent::display($tpl);
    }
}
