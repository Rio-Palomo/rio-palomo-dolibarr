<?php
/**
 * Shared Dolibarr database context for module repositories.
 */
abstract class ReservasRepository
{
	/** @var DoliDB */
	protected $db;

	/** @var int */
	protected $entity;

	/**
	 * @param DoliDB $db Dolibarr database connection
	 * @param int $entity Current Dolibarr entity
	 */
	public function __construct($db, $entity)
	{
		$this->db = $db;
		$this->entity = (int) $entity;
	}

	/**
	 * Return the last database error for the page controller.
	 *
	 * @return string
	 */
	public function getLastError()
	{
		return $this->db->lasterror();
	}
}
