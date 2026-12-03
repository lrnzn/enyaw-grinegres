-- SGVMS 2.22: a student who was released can be recorded as "came back". Run once on an existing database.
ALTER TABLE gate_logs
  MODIFY `action` ENUM('TIME_IN','RETURNED','RELEASED','RELEASED_OVERRIDE','DENIED') NOT NULL;
