WORLD OF CARS — IMAGE BUILD 161d25

Your uploaded carsales.zip contained the correct image and PHP references, but did
not include includes/config.php or the original feature migration. The complete
package restores the missing original files using the original XAMPP defaults.
Use the patch for an existing installation so your local database config is kept.

1. Find Apache's actual DocumentRoot (XAMPP > Apache > Config > httpd.conf).
2. Extract the patch into that DocumentRoot (usually C:\xampp\htdocs), not
   inside the existing carsales folder. Accept overwrite prompts.
3. Open http://localhost/carsales/image-check-161d25.html
   If this gives 404 or the wrong picture, Apache is serving a different folder
   or URL. Check virtual hosts, Apache port, and your extraction destination.
4. Open http://localhost/carsales/index.php?build=161d25 and press Ctrl+F5.
   The footer should say "Image build 161d25".
5. If the image check works but the footer is old, check that index.php was
   overwritten in the same folder; restart Apache if PHP opcache is retaining code.
6. Uploaded vehicle photos take precedence. Listings without one use the
   versioned copy of car-placeholder.png. Broken uploaded photos fall back via JS.
   Homepage also uses the versioned placeholder. Legacy PNG/JPG/SVG are kept.

No new SQL changes are required for an already installed photo-enabled version.
For a fresh install, import missing 01_site_features.sql and 02_listing_photos.sql
into the existing world_of_cars database. Never replace or reimport the database.
