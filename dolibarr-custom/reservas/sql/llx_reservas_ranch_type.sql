CREATE TABLE IF NOT EXISTS llx_reservas_ranch_type (
  rowid integer AUTO_INCREMENT PRIMARY KEY,
  type varchar(80) NOT NULL,
  capacity integer NOT NULL DEFAULT 1,
  price decimal(10,2) NOT NULL DEFAULT 0,
  active tinyint NOT NULL DEFAULT 1,
  entity integer NOT NULL DEFAULT 1,
  UNIQUE INDEX uk_reservas_ranch_type_values (type, capacity, price, entity)
) ENGINE=innodb;
