# Database changes

Every change to the database after the first upload goes here as a numbered SQL file,
e.g. `001_add_notes_to_coins.sql`.

- On the laptop: run it in phpMyAdmin (or `mysql`) and update `../schema.sql` too.
- On the hosting: `make_update.php` lists the new files; Import them in phpMyAdmin, in order.

Never edit a file that was already run on the hosting: add a new one instead.
