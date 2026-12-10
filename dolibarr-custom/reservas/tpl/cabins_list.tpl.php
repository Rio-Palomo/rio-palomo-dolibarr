<?php
if ($isForm) {
	print '<form method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">';
	print '<input type="hidden" name="token" value="'.$token.'">';
	print '<input type="hidden" name="action" value="'.($action === 'create' ? 'add' : 'update').'">';
	if ($id) print '<input type="hidden" name="id" value="'.(int) $id.'">';
	print '<table class="border centpercent reservation-admin-form"><tr><td>'.$langs->trans('CabinName').'</td><td><input type="text" maxlength="255" name="name" value="'.dol_escape_htmltag($cabin['name']).'" required></td></tr>';
	print '<tr><td>'.$langs->trans('CabinNumber').'</td><td><input type="number" min="1" name="number" value="'.(int) $cabin['number'].'" required></td></tr>';
	print '<tr><td>'.$langs->trans('CabinType').'</td><td><select name="fk_type" required><option value="">—</option>';
	foreach ($types as $type) print '<option value="'.(int) $type->rowid.'"'.((int) $cabin['fk_type'] === (int) $type->rowid ? ' selected' : '').'>'.dol_escape_htmltag($type->type).'</option>';
	print '</select> <a href="'.DOL_URL_ROOT.'/custom/reservas/cabin_types_list.php">'.$langs->trans('ManageCabinTypes').'</a></td></tr></table><div class="center"><input class="button" type="submit" value="'.$langs->trans('Save').'"> <a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">'.$langs->trans('Cancel').'</a></div></form>';
} else {
	print '<div class="reservation-value-card">';
	print '<div class="reservation-value-card__label">'.$langs->trans('TotalCabinsValue').'</div>';
	print '<div class="reservation-value-card__amount">'.reservasPrice($totalValue).'</div>';
	print '</div>';
	if ($user->hasRight('reservas', 'booking', 'write')) print '<div class="tabsAction"><a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create">'.$langs->trans('NewCabin').'</a> <a class="butAction" href="'.DOL_URL_ROOT.'/custom/reservas/cabin_types_list.php">'.$langs->trans('ManageCabinTypes').'</a></div>';
	print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-estimate.css', 1).'?v=20261119-redesign-16">';
	$ascendingUrl = $_SERVER['PHP_SELF'].'?sort_by='.urlencode($sortBy).'&sort_direction=ASC';
	$descendingUrl = $_SERVER['PHP_SELF'].'?sort_by='.urlencode($sortBy).'&sort_direction=DESC';
	print '<form method="GET" class="reservation-sortbar" id="cabin-sort"><label class="reservation-sortbar__label" for="cabin-sort-select">Ordenar por</label><select class="flat reservation-sortbar__select" id="cabin-sort-select" name="sort_by" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()"><option value="type"'.($sortBy === 'type' ? ' selected' : '').'>'.$langs->trans('CabinType').'</option><option value="price"'.($sortBy === 'price' ? ' selected' : '').'>'.$langs->trans('PricePerNight').'</option><option value="number"'.($sortBy === 'number' ? ' selected' : '').'>'.$langs->trans('CabinNumber').'</option></select><input type="hidden" name="sort_direction" value="'.$sortDirection.'"><span class="reservation-sortbar__arrows"><a class="reservation-sortbar__direction'.($sortDirection === 'ASC' ? ' is-active' : '').'" href="'.dol_escape_htmltag($ascendingUrl).'" title="Ascendente" aria-label="Orden ascendente">↑</a><a class="reservation-sortbar__direction'.($sortDirection === 'DESC' ? ' is-active' : '').'" href="'.dol_escape_htmltag($descendingUrl).'" title="Descendente" aria-label="Orden descendente">↓</a></span><a class="reservation-sortbar__reset" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">Limpiar orden</a></form>';
	print '<div class="reservation-admin-list-shell" role="region" aria-label="Lista de cabinas" tabindex="0"><table class="noborder centpercent"><tr class="liste_titre"><th>'.$langs->trans('CabinName').'</th><th>'.$langs->trans('CabinNumber').'</th><th>'.$langs->trans('CabinType').'</th><th>'.$langs->trans('PricePerNight').'</th><th>'.$langs->trans('Capacity').'</th><th>'.$langs->trans('Breakfast').'</th><th></th></tr>';
	foreach ($cabins as $cabinRow) {
		print '<tr class="oddeven"><td>'.dol_escape_htmltag($cabinRow->name).'</td><td>'.(int) $cabinRow->number.'</td><td>'.dol_escape_htmltag($cabinRow->type).'</td><td class="right">'.reservasPrice($cabinRow->price_per_night).'</td><td>'.(int) $cabinRow->capacity.'</td><td>'.yn($cabinRow->includes_breakfast).'</td><td class="right">';
		if ($user->hasRight('reservas', 'booking', 'write')) print '<a href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&id='.(int) $cabinRow->rowid.'">'.$langs->trans('Edit').'</a> ';
		if ($user->hasRight('reservas', 'booking', 'delete')) {
			$cabinAction = 'deactivate_cabin';
			$cabinActionLabel = 'Eliminar';
			print '<form class="inline-block reservation-ranch-toggle" method="POST"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="'.$cabinAction.'"><input type="hidden" name="id" value="'.(int) $cabinRow->rowid.'"><button class="button" type="submit">'.$cabinActionLabel.'</button></form>';
		}
		print '</td></tr>';
	}
	print '</table></div>';
}
