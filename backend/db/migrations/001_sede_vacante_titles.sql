-- The catalog is now shown from the database instead of the image file names.
-- The Vatican "Sede Vacante" coins were recognised only by their file name:
-- their name now goes into the title column.

UPDATE catalog_coins
SET title = 'Sede Vacante'
WHERE image_path LIKE '%SedeVacante%'
  AND title IS NULL;
