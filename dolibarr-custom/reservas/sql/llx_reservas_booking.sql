CREATE TABLE IF NOT EXISTS llx_reservas_booking (
  rowid integer AUTO_INCREMENT PRIMARY KEY,
  fk_soc integer NOT NULL,
  fk_space integer NOT NULL,
  resource_type varchar(20) NOT NULL DEFAULT 'rancho',
  check_in datetime NOT NULL,
  check_out datetime NOT NULL,
  amount decimal(10,2) NOT NULL DEFAULT 0,
  includes_breakfast tinyint NOT NULL DEFAULT 0,
  breakfast_amount decimal(10,2) NOT NULL DEFAULT 0,
  status varchar(20) NOT NULL DEFAULT 'pending',
  entity integer NOT NULL DEFAULT 1,
  legacy_id integer DEFAULT NULL,
  datec datetime NOT NULL,
  tms timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_reservas_booking_space_dates (resource_type, fk_space, check_in, check_out),
  INDEX idx_reservas_booking_entity (entity),
  UNIQUE INDEX uk_reservas_booking_legacy (entity, legacy_id)
) ENGINE=innodb;
