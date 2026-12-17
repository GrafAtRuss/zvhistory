<?php

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

?>
<table class="table">
	<thead>
		<tr>
			<th><?php echo Text::_('COM_ZVHISTORY_VKID'); ?></th>
			<th><?php echo Text::_('COM_ZVHISTORY_FINISHED'); ?></th>
			<th><?php echo Text::_('COM_ZVHISTORY_UPDATED'); ?></th>
		</tr>
	</thead>
	<tbody>
	<?php foreach ($this->items as $item) :
	    $taste = json_decode((string) $item->taste, true);
	    $count = is_array($taste['finished'] ?? null) ? count($taste['finished']) : 0;
	    $open = is_array($taste['progress'] ?? null) ? count($taste['progress']) : 0;
	    ?>
		<tr>
			<td><?php echo (int) $item->vkid; ?></td>
			<td><?php echo (int) $count . ($open > 0 ? ' + ' . (int) $open : ''); ?></td>
			<td><?php echo htmlspecialchars((string) $item->updated, ENT_QUOTES, 'UTF-8'); ?></td>
		</tr>
	<?php endforeach; ?>
	<?php if ($this->items === []) : ?>
		<tr><td colspan="3"><?php echo Text::_('COM_ZVHISTORY_EMPTY'); ?></td></tr>
	<?php endif; ?>
	</tbody>
</table>
