-- Kun for eksisterende installasjoner som har kjørt 001 og 002.
-- Fjerner overgangsmetadata og en indeks som dupliserer primærnøkkelen.
ALTER TABLE tickets DROP COLUMN legacy_key;
ALTER TABLE userdata DROP INDEX id_UNIQUE;
