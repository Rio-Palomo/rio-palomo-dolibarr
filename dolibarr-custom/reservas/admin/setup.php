<?php
/* Copyright (C) 2004-2017  Laurent Destailleur     <eldy@users.sourceforge.net>
 * Copyright (C) 2024       Frédéric France         <frederic.france@free.fr>
 * Copyright (C) 2026       SuperAdmin
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * Reservation module settings landing page.
 */
require_once __DIR__.'/../../../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once __DIR__.'/../lib/reservas.lib.php';

$langs->loadLangs(array('admin', 'reservas@reservas'));
$hookmanager->initHooks(array('reservassetup', 'globalsetup'));

if (!$user->admin) accessforbidden();

$backtopage = GETPOST('backtopage', 'alpha');
$title = 'ReservasSetup';

llxHeader('', $langs->trans($title), '', '', 0, 0, '', '', '', 'mod-reservas page-admin');

$linkback = '<a href="'.($backtopage ? $backtopage : DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1').'">'
	.img_picto($langs->trans('BackToModuleList'), 'back', 'class="pictofixedwidth"')
	.'<span class="hideonsmartphone">'.$langs->trans('BackToModuleList').'</span></a>';

print load_fiche_titre($langs->trans($title), $linkback, 'title_setup');
$head = reservasAdminPrepareHead();
print dol_get_fiche_head($head, 'settings', $langs->trans($title), -1, 'reservas@reservas');
print '<div class="reservas-app reservas-app--admin">';
print '<p class="opacitymedium">'.$langs->trans('ReservasSetupPage').'</p>';
print '<div class="tabsAction"><a class="butAction" href="'.dol_buildpath('/reservas/admin/schedule.php', 1).'">'.$langs->trans('ReservationHours').'</a></div>';
print '</div>';
print dol_get_fiche_end();

reservasPrintAjaxNavigation();
llxFooter();
$db->close();
