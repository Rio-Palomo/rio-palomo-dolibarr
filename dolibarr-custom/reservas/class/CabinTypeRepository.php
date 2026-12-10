<?php
require_once __DIR__.'/ReservasRepository.php';

/**
 * Database operations for cabin rates and capacity definitions.
 */
class ReservasCabinTypeRepository extends ReservasRepository
{
	public function find($id)
	{
		$result = $this->db->query("SELECT rowid,type,price_per_night,capacity,includes_breakfast,breakfast_price FROM ".$this->db->prefix()."cabinas_type WHERE rowid=".(int) $id." AND active=1 AND entity=".$this->entity);
		return $result ? $this->db->fetch_object($result) : false;
	}

	public function findAll()
	{
		$result = $this->db->query("SELECT rowid,type,price_per_night,capacity,includes_breakfast,breakfast_price FROM ".$this->db->prefix()."cabinas_type WHERE entity=".$this->entity." AND active=1 ORDER BY type");
		$types = array();
		if ($result) while ($type = $this->db->fetch_object($result)) $types[] = $type;
		return $types;
	}

	public function save($id, $type, $price, $capacity, $includesBreakfast, $breakfastPrice)
	{
		$typeSql = $this->db->escape($type);
		if ((int) $id > 0) {
			$sql = "UPDATE ".$this->db->prefix()."cabinas_type SET type='".$typeSql."',price_per_night=".(float) $price.",capacity=".(int) $capacity.",includes_breakfast=".(int) $includesBreakfast.",breakfast_price=".(float) $breakfastPrice." WHERE rowid=".(int) $id." AND active=1 AND entity=".$this->entity;
		} else {
			$sql = "INSERT INTO ".$this->db->prefix()."cabinas_type (type,price_per_night,capacity,includes_breakfast,breakfast_price,entity) VALUES ('".$typeSql."',".(float) $price.",".(int) $capacity.",".(int) $includesBreakfast.",".(float) $breakfastPrice.",".$this->entity.")";
		}
		return (bool) $this->db->query($sql);
	}

	public function getAssignedCabinInfo($id)
	{
		$sql = "SELECT number,name FROM ".$this->db->prefix()."cabinas_cabin WHERE fk_type=".(int) $id." AND entity=".$this->entity." ORDER BY number";
		$result = $this->db->query($sql);
		if (!$result) return null;
		$info = array('count' => 0, 'number' => 0, 'name' => '');
		while ($cabin = $this->db->fetch_object($result)) {
			$info['count']++;
			if ($info['count'] === 1) {
				$info['number'] = (int) $cabin->number;
				$info['name'] = (string) $cabin->name;
			}
		}
		return $info;
	}

	public function setActive($id, $active)
	{
		return (bool) $this->db->query("UPDATE ".$this->db->prefix()."cabinas_type SET active=".($active ? 1 : 0)." WHERE rowid=".(int) $id." AND entity=".$this->entity);
	}
}
