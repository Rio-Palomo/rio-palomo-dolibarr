<?php
require_once __DIR__.'/ReservasRepository.php';

/**
 * Persistence queries for reservation resources and availability.
 */
class ReservasBookingRepository extends ReservasRepository
{
	/**
	 * Load an active resource and its rate for reservation pricing.
	 *
	 * @param string $resourceType cabina, rancho or salon
	 * @param int $resourceId Resource row id
	 * @return object|false
	 */
	public function findResource($resourceType, $resourceId)
	{
		$resourceId = (int) $resourceId;
		if ($resourceType === 'cabina') {
			$sql = "SELECT c.rowid,c.number,t.type AS label,t.price_per_night AS price,t.includes_breakfast,t.breakfast_price FROM ".$this->db->prefix()."cabinas_cabin c INNER JOIN ".$this->db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.rowid=".$resourceId." AND c.active=1 AND t.active=1 AND c.entity=".$this->entity;
		} elseif ($resourceType === 'rancho') {
			$sql = "SELECT r.rowid,r.number,t.type AS label,t.price FROM ".$this->db->prefix()."reservas_ranch r INNER JOIN ".$this->db->prefix()."reservas_ranch_type t ON t.rowid=r.fk_ranch_type AND t.entity=r.entity WHERE r.rowid=".$resourceId." AND r.active=1 AND t.active=1 AND r.entity=".$this->entity;
		} elseif ($resourceType === 'salon') {
			$sql = "SELECT rowid,capacity,0 AS price FROM ".$this->db->prefix()."reservas_lounge WHERE rowid=".$resourceId." AND active=1 AND entity=".$this->entity;
		} else {
			return false;
		}

		$result = $this->db->query($sql);
		return $result ? $this->db->fetch_object($result) : false;
	}

	/**
	 * List resources that can be selected for a reservation.
	 *
	 * @param string $resourceType cabina, rancho or salon
	 * @return array<int,object>
	 */
	public function findResources($resourceType)
	{
		if ($resourceType === 'cabina') {
			$sql = "SELECT c.rowid,c.number,t.type AS label,t.price_per_night AS price,t.includes_breakfast,t.breakfast_price FROM ".$this->db->prefix()."cabinas_cabin c INNER JOIN ".$this->db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.active=1 AND t.active=1 AND c.entity=".$this->entity." ORDER BY c.number";
		} elseif ($resourceType === 'rancho') {
			$sql = "SELECT r.rowid,r.number,t.type AS label,t.price FROM ".$this->db->prefix()."reservas_ranch r INNER JOIN ".$this->db->prefix()."reservas_ranch_type t ON t.rowid=r.fk_ranch_type AND t.entity=r.entity WHERE r.active=1 AND t.active=1 AND r.entity=".$this->entity." ORDER BY r.number";
		} elseif ($resourceType === 'salon') {
			$sql = "SELECT rowid,capacity,0 AS price FROM ".$this->db->prefix()."reservas_lounge WHERE active=1 AND entity=".$this->entity." ORDER BY rowid";
		} else {
			return array();
		}

		$result = $this->db->query($sql);
		$resources = array();
		if ($result) while ($resource = $this->db->fetch_object($result)) $resources[] = $resource;

		return $resources;
	}

	/**
	 * Find Dolibarr third parties that can be used as reservation customers.
	 *
	 * @return array<int,object>
	 */
	public function findCustomers()
	{
		$sql = "SELECT rowid,nom FROM ".$this->db->prefix()."societe WHERE client IN (1,3) AND entity IN (".getEntity('societe').") ORDER BY nom";
		$result = $this->db->query($sql);
		$customers = array();
		if ($result) while ($customer = $this->db->fetch_object($result)) $customers[] = $customer;

		return $customers;
	}

	/**
	 * Check that a third party is an eligible customer in an allowed entity.
	 *
	 * @param int $customerId Third-party row id
	 * @return bool
	 */
	public function isValidCustomer($customerId)
	{
		$sql = "SELECT rowid FROM ".$this->db->prefix()."societe WHERE rowid=".(int) $customerId." AND client IN (1,3) AND entity IN (".getEntity('societe').")";
		$result = $this->db->query($sql);
		return $result && (bool) $this->db->fetch_object($result);
	}

	/**
	 * Find the unified booking linked to a legacy cabin rental.
	 *
	 * @param int $legacyId Legacy rental row id
	 * @return object|false
	 */
	public function findByLegacyId($legacyId)
	{
		$sql = "SELECT rowid FROM ".$this->db->prefix()."reservas_booking WHERE legacy_id=".(int) $legacyId." AND entity=".$this->entity;
		$result = $this->db->query($sql);
		return $result ? $this->db->fetch_object($result) : false;
	}

	/**
	 * Load reservation periods, including unlinked legacy cabin reservations.
	 *
	 * @param string $resourceType cabina or rancho
	 * @return array<int,array<int,array{start:string,end:string,booking_id?:int}>> Periods grouped by resource id
	 */
	public function findBookingPeriods($resourceType)
	{
		if (!in_array($resourceType, array('cabina', 'rancho'), true)) return array();

		$periodsByResource = array();
		if ($resourceType === 'cabina') {
			$sql = "SELECT rowid,fk_space,check_in,check_out FROM ".$this->db->prefix()."reservas_booking WHERE resource_type='cabina' AND entity=".$this->entity." AND status NOT IN ('cancelled','completed','no_show')";
			$result = $this->db->query($sql);
			if ($result) while ($period = $this->db->fetch_object($result)) $periodsByResource[(int) $period->fk_space][] = array('start' => $period->check_in, 'end' => $period->check_out, 'booking_id' => (int) $period->rowid);

			$sql = "SELECT r.fk_cabin,r.check_in,r.check_out FROM ".$this->db->prefix()."cabinas_rental r LEFT JOIN ".$this->db->prefix()."reservas_booking b ON b.legacy_id=r.rowid AND b.entity=r.entity WHERE b.rowid IS NULL AND r.entity=".$this->entity." AND r.status NOT IN ('cancelled','completed','no_show')";
			$result = $this->db->query($sql);
			if ($result) while ($period = $this->db->fetch_object($result)) $periodsByResource[(int) $period->fk_cabin][] = array('start' => $period->check_in, 'end' => $period->check_out);
		} else {
			$sql = "SELECT rowid,fk_space,check_in,check_out FROM ".$this->db->prefix()."reservas_booking WHERE resource_type='rancho' AND entity=".$this->entity." AND status NOT IN ('cancelled','completed','no_show')";
			$result = $this->db->query($sql);
			if ($result) while ($period = $this->db->fetch_object($result)) $periodsByResource[(int) $period->fk_space][] = array('start' => $period->check_in, 'end' => $period->check_out, 'booking_id' => (int) $period->rowid);
		}

		return $periodsByResource;
	}

	/**
	 * Check current and legacy bookings for a date overlap.
	 *
	 * @param string $resourceType cabina, rancho or salon
	 * @param int $resourceId Resource row id
	 * @param DateTime $start Reservation start
	 * @param DateTime $end Reservation end
	 * @param string $bookingStatus Status being assigned to the new booking
	 * @return array<int,array{type:string,message:string}>
	 */
	public function checkAvailability($resourceType, $resourceId, $start, $end, $bookingStatus)
	{
		$from = $this->db->escape($start->format('Y-m-d H:i:s'));
		$to = $this->db->escape($end->format('Y-m-d H:i:s'));
		$resourceTypeSql = $this->db->escape($resourceType);
		$sql = "SELECT rowid FROM ".$this->db->prefix()."reservas_booking WHERE resource_type='".$resourceTypeSql."' AND fk_space=".(int) $resourceId." AND entity=".$this->entity." AND status NOT IN ('cancelled','completed','no_show') AND check_in<'".$to."' AND check_out>'".$from."'";
		$result = $this->db->query($sql);
		$issues = array();
		if (!$result) $issues[] = array('type' => 'error', 'message' => $this->db->lasterror());
		elseif ($this->db->num_rows($result)) $issues[] = array('type' => 'unavailable', 'message' => '');

		if ($resourceType === 'cabina' && !in_array($bookingStatus, array('cancelled', 'completed', 'no_show'), true)) {
			$sql = "SELECT r.rowid FROM ".$this->db->prefix()."cabinas_rental r LEFT JOIN ".$this->db->prefix()."reservas_booking b ON b.legacy_id=r.rowid AND b.entity=r.entity WHERE b.rowid IS NULL AND r.fk_cabin=".(int) $resourceId." AND r.entity=".$this->entity." AND r.status NOT IN ('cancelled','completed','no_show') AND r.check_in<'".$to."' AND r.check_out>'".$from."'";
			$result = $this->db->query($sql);
			if (!$result) $issues[] = array('type' => 'error', 'message' => $this->db->lasterror());
			elseif ($this->db->num_rows($result)) $issues[] = array('type' => 'unavailable', 'message' => '');
		}

		return $issues;
	}

	/**
	 * Load bookings visible in a calendar month, including unlinked legacy cabin bookings.
	 *
	 * @param DateTime $monthStart First day of the month
	 * @param DateTime $monthEnd Last day of the month
	 * @return array<int,array<string,mixed>>
	 */
	public function findCalendarBookings($monthStart, $monthEnd)
	{
		$startSql = $this->db->escape($monthStart->format('Y-m-d 00:00:00'));
		$monthEndExclusive = clone $monthEnd;
		$monthEndExclusive->modify('+1 day');
		$endSql = $this->db->escape($monthEndExclusive->format('Y-m-d 00:00:00'));
		$sql = "SELECT b.rowid,b.resource_type,b.check_in,b.check_out,b.day_pass,b.status,s.nom AS customer,CASE WHEN b.resource_type='cabina' THEN CONCAT('Cabina ',c.number) WHEN b.resource_type='rancho' THEN CONCAT('Rancho ',r.number) ELSE CONCAT('Salón ',l.rowid) END AS space_name FROM ".$this->db->prefix()."reservas_booking b INNER JOIN ".$this->db->prefix()."societe s ON s.rowid=b.fk_soc LEFT JOIN ".$this->db->prefix()."cabinas_cabin c ON b.resource_type='cabina' AND c.rowid=b.fk_space AND c.entity=b.entity LEFT JOIN ".$this->db->prefix()."reservas_ranch r ON b.resource_type='rancho' AND r.rowid=b.fk_space AND r.entity=b.entity LEFT JOIN ".$this->db->prefix()."reservas_lounge l ON b.resource_type='salon' AND l.rowid=b.fk_space AND l.entity=b.entity WHERE b.entity=".$this->entity." AND b.status NOT IN ('cancelled','no_show','completed') AND b.check_in<'".$endSql."' AND b.check_out>='".$startSql."'";
		$result = $this->db->query($sql);
		$bookings = array();
		if ($result) {
			while ($booking = $this->db->fetch_object($result)) {
				$bookings[] = array('id' => (int) $booking->rowid, 'resource_type' => $booking->resource_type, 'space_name' => $booking->space_name, 'customer' => $booking->customer, 'check_in' => $booking->check_in, 'check_out' => $booking->check_out, 'day_pass' => (int) $booking->day_pass, 'status' => $booking->status);
			}
		}

		$sql = "SELECT r.rowid,s.nom AS customer,c.number,r.check_in,r.check_out,r.status FROM ".$this->db->prefix()."cabinas_rental r INNER JOIN ".$this->db->prefix()."societe s ON s.rowid=r.fk_soc INNER JOIN ".$this->db->prefix()."cabinas_cabin c ON c.rowid=r.fk_cabin AND c.entity=r.entity LEFT JOIN ".$this->db->prefix()."reservas_booking b ON b.legacy_id=r.rowid AND b.entity=r.entity WHERE b.rowid IS NULL AND r.entity=".$this->entity." AND r.status NOT IN ('cancelled','completed','no_show') AND r.check_in<'".$endSql."' AND r.check_out>='".$startSql."'";
		$result = $this->db->query($sql);
		if ($result) {
			while ($booking = $this->db->fetch_object($result)) {
				$bookings[] = array('id' => (int) $booking->rowid, 'resource_type' => 'cabina', 'space_name' => 'Cabina '.$booking->number, 'customer' => $booking->customer, 'check_in' => $booking->check_in, 'check_out' => $booking->check_out, 'day_pass' => 0, 'status' => $booking->status);
			}
		}

		return $bookings;
	}

	/**
	 * List unified reservations with resource details for the main table.
	 *
	 * @param string $search Search text
	 * @param string $sortBy Requested sort key
	 * @param string $sortDirection Requested direction
	 * @return array<int,object>
	 */
	public function findReservations($search, $sortBy, $sortDirection)
	{
		$sortColumns = array('type' => 'b.resource_type', 'price' => 'b.amount', 'number' => 'COALESCE(r.number,c.number,0)', 'id' => 'b.rowid');
		if (!isset($sortColumns[$sortBy])) $sortBy = 'type';
		if (!in_array($sortDirection, array('ASC', 'DESC'), true)) $sortDirection = 'ASC';
		$where = " WHERE b.entity=".$this->entity;
		if ($search !== '') {
			$searchSql = $this->db->escape($search);
			$where .= " AND (CAST(b.rowid AS CHAR) LIKE '%".$searchSql."%' OR s.nom LIKE '%".$searchSql."%' OR b.status LIKE '%".$searchSql."%' OR b.resource_type LIKE '%".$searchSql."%' OR CAST(COALESCE(r.number,c.number,l.rowid) AS CHAR) LIKE '%".$searchSql."%')";
		}
		$sql = "SELECT b.*,s.nom,c.number AS cabin_number,ct.type AS cabin_type,r.number AS ranch_number,rt.type AS ranch_type FROM ".$this->db->prefix()."reservas_booking b INNER JOIN ".$this->db->prefix()."societe s ON s.rowid=b.fk_soc LEFT JOIN ".$this->db->prefix()."reservas_ranch r ON b.resource_type='rancho' AND r.rowid=b.fk_space AND r.entity=b.entity LEFT JOIN ".$this->db->prefix()."reservas_ranch_type rt ON rt.rowid=r.fk_ranch_type AND rt.entity=r.entity LEFT JOIN ".$this->db->prefix()."cabinas_cabin c ON b.resource_type='cabina' AND c.rowid=b.fk_space AND c.entity=b.entity LEFT JOIN ".$this->db->prefix()."cabinas_type ct ON ct.rowid=c.fk_type AND ct.entity=c.entity LEFT JOIN ".$this->db->prefix()."reservas_lounge l ON b.resource_type='salon' AND l.rowid=b.fk_space AND l.entity=b.entity".$where." ORDER BY ".$sortColumns[$sortBy].' '.$sortDirection;
		$result = $this->db->query($sql);
		$reservations = array();
		if ($result) while ($reservation = $this->db->fetch_object($result)) $reservations[] = $reservation;

		return $reservations;
	}

	/**
	 * Create a reservation after the caller has validated business rules.
	 *
	 * @param array $booking Normalized reservation fields and calculated amounts
	 * @return bool
	 */
	public function create(array $booking)
	{
		$sql = "INSERT INTO ".$this->db->prefix()."reservas_booking (fk_soc,resource_type,fk_space,check_in,check_out,amount,day_pass,discount_amount,includes_breakfast,breakfast_amount,status,entity,datec) VALUES ("
			.(int) $booking['customer_id'].",'".$this->db->escape($booking['resource_type'])."',".(int) $booking['resource_id'].",'"
			.$this->db->escape($booking['check_in']->format('Y-m-d H:i:s'))."','".$this->db->escape($booking['check_out']->format('Y-m-d H:i:s'))."',"
			.(float) $booking['amount'].",".(int) $booking['day_pass'].",".(float) $booking['discount_amount'].",".(int) $booking['includes_breakfast'].",".(float) $booking['breakfast_amount'].",'"
			.$this->db->escape($booking['status'])."',".$this->entity.",'".$this->db->idate(dol_now())."')";

		return (bool) $this->db->query($sql);
	}

	/**
	 * Delete a unified booking and its linked legacy cabin booking, if any.
	 *
	 * @param int $bookingId Reservation row id
	 * @return bool
	 */
	public function delete($bookingId)
	{
		$result = $this->db->query("SELECT legacy_id FROM ".$this->db->prefix()."reservas_booking WHERE rowid=".(int) $bookingId." AND entity=".$this->entity);
		$booking = $result ? $this->db->fetch_object($result) : false;
		$deleted = $this->db->query("DELETE FROM ".$this->db->prefix()."reservas_booking WHERE rowid=".(int) $bookingId." AND entity=".$this->entity);
		if (!$deleted) return false;

		if ($booking && $booking->legacy_id) {
			return (bool) $this->db->query("DELETE FROM ".$this->db->prefix()."cabinas_rental WHERE rowid=".(int) $booking->legacy_id." AND entity=".$this->entity);
		}

		return true;
	}

	/**
	 * Change the status of a reservation and its linked legacy row.
	 *
	 * @param int $bookingId Reservation row id
	 * @param string $status Validated status
	 * @return array{found:bool,success:bool}
	 */
	public function updateStatus($bookingId, $status)
	{
		$result = $this->db->query("SELECT legacy_id FROM ".$this->db->prefix()."reservas_booking WHERE rowid=".(int) $bookingId." AND entity=".$this->entity);
		$booking = $result ? $this->db->fetch_object($result) : false;
		if (!$booking) return array('found' => false, 'success' => false);

		$statusSql = $this->db->escape($status);
		$updated = $this->db->query("UPDATE ".$this->db->prefix()."reservas_booking SET status='".$statusSql."' WHERE rowid=".(int) $bookingId." AND entity=".$this->entity);
		if ($updated && $booking->legacy_id) {
			$updated = $this->db->query("UPDATE ".$this->db->prefix()."cabinas_rental SET status='".$statusSql."' WHERE rowid=".(int) $booking->legacy_id." AND entity=".$this->entity);
		}

		return array('found' => true, 'success' => (bool) $updated);
	}
}
