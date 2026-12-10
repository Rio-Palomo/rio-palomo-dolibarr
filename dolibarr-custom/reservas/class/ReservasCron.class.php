<?php
/**
 * Scheduled maintenance jobs for the Reservas module.
 */
class ReservasCron
{
	/** @var DoliDB */
	public $db;

	/**
	 * @param DoliDB $db Dolibarr database connection
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Mark confirmed reservations as completed after their checkout datetime.
	 * Also synchronizes linked legacy cabin rentals.
	 *
	 * @return int 1 on success, -1 on failure
	 */
	public function finalizeExpiredBookings()
	{
		$this->db->begin();

		$sql = "UPDATE ".$this->db->prefix()."reservas_booking 
		SET status='completed' 
		WHERE status IN('confirmed', 'in_progress') 
		AND check_out < NOW()";

		if (!$this->db->query($sql)) {
			$this->db->rollback();
			dol_syslog(__METHOD__.': failed to finalize expired reservations: '.$this->db->lasterror(), LOG_ERR);
			return -1;
		}

		$sql = "UPDATE ".$this->db->prefix()."cabinas_rental r INNER JOIN ".$this->db->prefix()."reservas_booking b ON b.legacy_id=r.rowid AND b.entity=r.entity SET r.status='completed' WHERE b.status='completed' AND b.check_out < NOW() AND r.status<>'completed'";
		if (!$this->db->query($sql)) {
			$this->db->rollback();
			dol_syslog(__METHOD__.': failed to synchronize legacy cabin reservations: '.$this->db->lasterror(), LOG_ERR);
			return -1;
		}

		$this->db->commit();
		dol_syslog(__METHOD__.': expired reservations finalized', LOG_INFO);
		return 1;
	}
}