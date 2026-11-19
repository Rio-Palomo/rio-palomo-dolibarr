<?php
require_once __DIR__.'/ReservasRepository.php';

/**
 * Database operations for cabin rates and capacity definitions.
 */
class ReservasCabinTypeRepository extends ReservasRepository
{
	public function find($id)
	{
		$result = $this->db->query("SELECT rowid,type,price_per_night,capacity,includes_breakfast,breakfast_price FROM ".$this->db->prefix()."cabinas_type WHERE rowid=".(int) $id." AND entity=".$this->entity);
		return $result ? $this->db->fetch_object($result) : false;
	}

	public function findAll()
	{
		$result = $this->db->query("SELECT rowid,type,price_per_night,capacity,includes_breakfast,breakfast_price FROM ".$this->db->prefix()."cabinas_type WHERE entity=".$this->entity." ORDER BY type");
		$types = array();
		if ($result) while ($type = $this->db->fetch_object($result)) $types[] = $type;
		return $types;
	}

	public function save($id, $type, $price, $capacity, $includesBreakfast, $breakfastPrice)
	{
		$typeSql = $this->db->escape($type);
		if ((int) $id > 0) {
			$sql = "UPDATE ".$this->db->prefix()."cabinas_type SET type='".$typeSql."',price_per_night=".(float) $price.",capacity=".(int) $capacity.",includes_breakfast=".(int) $includesBreakfast.",breakfast_price=".(float) $breakfastPrice." WHERE rowid=".(int) $id." AND entity=".$this->entity;
		} else {
			$sql = "INSERT INTO ".$this->db->prefix()."cabinas_type (type,price_per_night,capacity,includes_breakfast,breakfast_price,entity) VALUES ('".$typeSql."',".(float) $price.",".(int) $capacity.",".(int) $includesBreakfast.",".(float) $breakfastPrice.",".$this->entity.")";
		}
		return (bool) $this->db->query($sql);
	}

	public function deleteIfUnused($id)
	{
		$sql = "DELETE FROM ".$this->db->prefix()."cabinas_type WHERE rowid=".(int) $id." AND entity=".$this->entity." AND NOT EXISTS (SELECT 1 FROM ".$this->db->prefix()."cabinas_cabin WHERE fk_type=".(int) $id." AND entity=".$this->entity.")";
		$result = $this->db->query($sql);
		if (!$result) return array('success' => false, 'in_use_or_missing' => false);
		$affectedRows = $this->db->affected_rows($result);
		return array('success' => $affectedRows > 0, 'in_use_or_missing' => $affectedRows < 1);
	}
}
