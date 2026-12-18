CREATE TRIGGER IF NOT EXISTS reservation_sans_chevauchement
BEFORE INSERT ON reservation
FOR EACH ROW
WHEN NEW.statut = 'CONFIRMEE'
 AND EXISTS (
    SELECT 1
    FROM reservation AS existante
    WHERE existante.id_bungalow = NEW.id_bungalow
      AND existante.statut = 'CONFIRMEE'
      AND existante.arrivee < NEW.depart
      AND existante.depart > NEW.arrivee
 )
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT');
END;
