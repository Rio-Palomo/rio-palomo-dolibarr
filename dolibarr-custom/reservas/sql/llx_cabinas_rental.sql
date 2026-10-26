CREATE TABLE IF NOT EXISTS llx_cabinas_rental (
  rowid integer AUTO_INCREMENT PRIMARY KEY,
  fk_soc integer NOT NULL,
  fk_cabin integer NOT NULL,
  check_in datetime NOT NULL,
  check_out datetime NOT NULL,
  cabin_amount decimal(10,2) NOT NULL DEFAULT 0,
  includes_breakfast tinyint NOT NULL DEFAULT 0,
  breakfast_amount decimal(10,2) NOT NULL DEFAULT 0,
  total_amount decimal(10,2) NOT NULL DEFAULT 0,
  status varchar(20) NOT NULL DEFAULT 'pending',
  reservation_date datetime NOT NULL,
  entity integer NOT NULL DEFAULT 1,
  datec datetime NOT NULL,
  tms timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_cabinas_rental_soc (fk_soc),
  INDEX idx_cabinas_rental_cabin_dates (fk_cabin, check_in, check_out),
  INDEX idx_cabinas_rental_entity (entity)
) ENGINE=innodb;
