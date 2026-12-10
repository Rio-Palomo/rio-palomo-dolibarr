<?php
/* Copyright (C) 2026		SuperAdmin
 * Copyright (C) 2025       Frédéric France         <frederic.france@free.fr>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    reservas/lib/reservas.lib.php
 * \ingroup reservas
 * \brief   Library files with common functions for Reservas
 */

/**
 * Prepare admin pages header
 *
 * @return array<array{string,string,string}>
 */
function reservasAdminPrepareHead()
{
	global $langs, $conf;

	$langs->load("reservas@reservas");

	$h = 0;
	$head = array();

	$head[$h][0] = dolBuildUrl(dol_buildpath("/reservas/admin/setup.php", 1));
	$head[$h][1] = $langs->trans("Settings");
	$head[$h][2] = 'settings';
	$h++;

	$head[$h][0] = dolBuildUrl(dol_buildpath("/reservas/admin/schedule.php", 1));
	$head[$h][1] = $langs->trans("ReservationHours");
	$head[$h][2] = 'schedule';
	$h++;

	$head[$h][0] = dolBuildUrl(dol_buildpath("/reservas/admin/about.php", 1));
	$head[$h][1] = $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	complete_head_from_modules($conf, $langs, null, $head, $h, 'reservas@reservas');

	complete_head_from_modules($conf, $langs, null, $head, $h, 'reservas@reservas', 'remove');

	return $head;
}

/**
 * Format a reservation amount in Costa Rican colones without changing the ERP currency.
 *
 * @param float|string $amount Amount to format
 * @return string
 */
function reservasPrice($amount)
{
	global $langs;

	return price($amount, 0, $langs, 1, -1, -1, 'CRC');
}

/** Print the shared partial-navigation script for the Reservas module. */
function reservasPrintAjaxNavigation()
{
	print '<script defer src="'.dol_buildpath('/reservas/js/reservas-ajax.js', 1).'?v=20261210-partial-navigation-3"></script>';
}

/**
 * Calculate the charge, breakfast and discounts for a reservation.
 *
 * This function contains business rules only; callers remain responsible for
 * validating dates, loading the resource and saving the returned amounts.
 *
 * @param string $resourceType Resource type (cabina, rancho or salon)
 * @param DateTime $start Reservation start
 * @param DateTime $end Reservation end
 * @param float $resourcePrice Price for the resource
 * @param bool $includeBreakfast Whether breakfast was selected
 * @param float $includedBreakfastPrice Resource's included-breakfast price
 * @param string $customBreakfastPrice User-entered breakfast price
 * @param bool $resourceIncludesBreakfast Whether breakfast is included
 * @param bool $dayPass Whether this is a day pass
 * @param bool $disableDiscount Whether discounts were overridden
 * @param int $discountMinNights Minimum nights for stay discount
 * @param float $discountPercent Stay discount percentage
 * @param array $discountDays Weekdays eligible for the resource discount
 * @param float $weekdayDiscountPercent Weekday discount percentage
 * @return array{days:int,chargeNights:int,breakfast:int,breakfastRate:float,breakfastAmount:float,grossTotal:float,discountAmount:float,total:float,error:string}
 */
function reservasCalculatePricing($resourceType, $start, $end, $resourcePrice, $includeBreakfast, $includedBreakfastPrice, $customBreakfastPrice, $resourceIncludesBreakfast, $dayPass, $disableDiscount, $discountMinNights, $discountPercent, $discountDays, $weekdayDiscountPercent)
{
	$startDay = clone $start;
	$endDay = clone $end;
	$startDay->setTime(0, 0);
	$endDay->setTime(0, 0);
	$days = (int) $startDay->diff($endDay)->days;
	$chargeNights = $dayPass ? 1 : $days;
	$breakfastOption = $resourceType === 'cabina' && $includeBreakfast;
	$breakfast = $breakfastOption ? 1 : 0;
	$breakfastRate = 0;
	$error = '';

	if ($breakfastOption) {
		if ($resourceIncludesBreakfast) {
			$breakfastRate = (float) $includedBreakfastPrice;
		} else {
			$breakfastRate = price2num($customBreakfastPrice);
			if ($customBreakfastPrice === '' || $breakfastRate < 0) $error = 'BreakfastPriceRequired';
		}
	}

	$breakfastAmount = $breakfastOption ? (float) $breakfastRate * $chargeNights : 0;
	$accommodationAmount = (float) $resourcePrice * ($resourceType === 'cabina' ? $chargeNights : 1);
	$grossTotal = $accommodationAmount + $breakfastAmount;
	$disableNightDiscount = $resourceType === 'cabina' && !$dayPass && $days > 1 && $disableDiscount;
	$discountAmount = (!$dayPass && $days >= $discountMinNights && !$disableNightDiscount) ? $grossTotal * $discountPercent / 100 : 0;
	if (!$disableDiscount && in_array($resourceType, array('rancho', 'cabina'), true) && $weekdayDiscountPercent > 0 && in_array((int) $startDay->format('N'), $discountDays, true) && ($resourceType !== 'cabina' || $dayPass || $days === 1)) {
		$discountAmount += $grossTotal * $weekdayDiscountPercent / 100;
	}
	$discountAmount = min($grossTotal, $discountAmount);

	return array(
		'days' => $days,
		'chargeNights' => $chargeNights,
		'breakfast' => $breakfast,
		'breakfastRate' => (float) $breakfastRate,
		'breakfastAmount' => (float) $breakfastAmount,
		'grossTotal' => (float) $grossTotal,
		'discountAmount' => (float) $discountAmount,
		'total' => (float) ($grossTotal - $discountAmount),
		'error' => $error,
	);
}
