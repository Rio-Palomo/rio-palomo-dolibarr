<?php
require_once __DIR__.'/ReservasRepository.php';

/**
 * Database operations for cabins and cabin types.
 */
class ReservasCabinRepository extends ReservasRepository
{
	public function findCabin($id)
	{
		$result = $this->db->query("SELECT rowid,name,number,fk_type FROM ".$this->db->prefix()."cabinas_cabin WHERE rowid=".(int) $id." AND entity=".$this->entity);
		return $result ? $this->db->fetch_object($result) : false;
	}

	public function findTypes()
	{
		$result = $this->db->query("SELECT rowid,type FROM ".$this->db->prefix()."cabinas_type WHERE entity=".$this->entity." ORDER BY type");
		$types = array();
		if ($result) while ($type = $this->db->fetch_object($result)) $types[] = $type;
		return $types;
	}

	public function findCabins($sortBy, $sortDirection)
	{
		$sortColumns = array('type' => 't.type', 'price' => 't.price_per_night', 'number' => 'c.number');
		if (!isset($sortColumns[$sortBy])) $sortBy = 'number';
		if (!in_array($sortDirection, array('ASC', 'DESC'), true)) $sortDirection = 'ASC';
		$sql = "SELECT c.rowid,c.name,c.number,t.type,t.price_per_night,t.capacity,t.includes_breakfast FROM ".$this->db->prefix()."cabinas_cabin c LEFT JOIN ".$this->db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.entity=".$this->entity." ORDER BY ".$sortColumns[$sortBy].' '.$sortDirection;
		$result = $this->db->query($sql);
		$cabins = array();
		if ($result) while ($cabin = $this->db->fetch_object($result)) $cabins[] = $cabin;
		return $cabins;
	}

	public function getTotalNightlyValue()
	{
		$result = $this->db->query("SELECT SUM(t.price_per_night) AS total_value FROM ".$this->db->prefix()."cabinas_cabin c INNER JOIN ".$this->db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.entity=".$this->entity);
		$row = $result ? $this->db->fetch_object($result) : false;
		return $row ? (float) $row->total_value : 0;
	}

	public function save($id, $name, $number, $typeId)
	{
		$typeResult = $this->db->query("SELECT rowid FROM ".$this->db->prefix()."cabinas_type WHERE rowid=".(int) $typeId." AND entity=".$this->entity);
		$type = $typeResult ? $this->db->fetch_object($typeResult) : false;
		if (!$typeResult) return false;
		if (!$type) return 'invalid_type';

		$nameSql = $this->db->escape($name);
		if ((int) $id > 0) {
			$sql = "UPDATE ".$this->db->prefix()."cabinas_cabin SET name='".$nameSql."',number=".(int) $number.",fk_type=".(int) $type->rowid." WHERE rowid=".(int) $id." AND entity=".$this->entity;
		} else {
			$sql = "INSERT INTO ".$this->db->prefix()."cabinas_cabin (name,number,fk_type,entity) VALUES ('".$nameSql."',".(int) $number.",".(int) $type->rowid.",".$this->entity.")";
		}
		return $this->db->query($sql) ? true : false;
	}

	public function delete($id)
	{
		return (bool) $this->db->query("DELETE FROM ".$this->db->prefix()."cabinas_cabin WHERE rowid=".(int) $id." AND entity=".$this->entity);
	}
}
