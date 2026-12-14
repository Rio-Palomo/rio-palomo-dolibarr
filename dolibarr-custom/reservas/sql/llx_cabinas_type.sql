CREATE TABLE IF NOT EXISTS llx_cabinas_type (
  rowid integer AUTO_INCREMENT PRIMARY KEY,
  type varchar(90) NOT NULL,
  price_per_night decimal(10,2) NOT NULL DEFAULT 0,
  capacity integer NOT NULL DEFAULT 1,
  includes_breakfast tinyint NOT NULL DEFAULT 0,
  breakfast_price decimal(10,2) NOT NULL DEFAULT 0,
  active tinyint NOT NULL DEFAULT 1,
  entity integer NOT NULL DEFAULT 1,
  UNIQUE INDEX uk_cabinas_type_type (type, entity)
) ENGINE=innodb;
