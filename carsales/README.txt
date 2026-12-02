WORLD OF CARS — XAMPP WEBSITE
=============================
Built for the provided world_of_cars.sql export (MariaDB 10.4.32 / PHP 8.2.12).
This is the PHP replacement for the earlier Node.js project. No Node.js, npm,
Composer, or other application server is needed.

INSTALL (WINDOWS / XAMPP)
1. Back up world_of_cars in phpMyAdmin before making changes.
2. Extract the ZIP. Copy the entire carsales folder into C:\xampp\htdocs\
   so C:\xampp\htdocs\carsales\index.php exists.
3. Start Apache and MySQL in the XAMPP Control Panel.
4. Open http://localhost/phpmyadmin/ and select the EXISTING world_of_cars database.
   Use Import to run carsales\sql\01_site_features.sql ONCE (safe to rerun).
   This creates three new tables only; no source tables or rows are replaced.
   Do NOT reimport the original 148 MB database dump if it is already installed.
5. If needed, open carsales\includes\config.php in a text editor. Defaults:
   host 127.0.0.1, port 3306, database world_of_cars, user root, blank password.
   Use the credentials and port of your own XAMPP installation. The root/blank
   defaults are for local development only.
6. Open http://localhost/carsales/ in your browser. If Apache uses port 8080,
   for example, use http://localhost:8080/carsales/ instead.

WHAT THE SITE DOES
- Browse actual listing, vehicle, vehiclemodelyear, model, manufacturer and seller
  records with keyword, make, model, year, price, mileage, transmission, fuel,
  drivetrain, location, accident, one-owner and exact linked EPA rating filters.
- Sort by price, mileage, year or newest listing ID; 24 results per page.
- Research model years and their EPA configurations independently of listings.
- Register and sign in with username or email; edit profile; change password.
- Save/remove favorites. Create a seller profile and publish listings by choosing
  a real make/model/year from the catalog. Edit owned listings and mark active,
  sold, or hidden. Hidden is the non-destructive removal option.
- Send and receive inquiries with registered active sellers; reply in Messages.

HOW IT USES YOUR DATABASE
Existing tables: account, seller, listing, vehicle, vehiclemodelyear, model,
manufacturer, epaconfiguration, ratedfor, fueltype. All ten are reused.
New tables: site_favorite, site_listing_extra (location and description),
site_message. All reference existing IDs. No replacement schema or copied data.

DATA LIMITATIONS / DESIGN DECISIONS
- The supplied dump contains 762,091 listing rows; every ListingStatus and
  DatePosted was NULL. These records are displayed as imported / availability
  unverified, not as confirmed current inventory. New listings use Active and
  CURRENT_DATE. The Active-only filter excludes imported unknown-status records.
- Existing cars have no photo column. The illustration is a placeholder, not
  an actual photo. Location and description are optional and populated only for
  site-created/edited listings; old listings generally have no location.
- EPA data on a listing is shown only for its exact linked EPAVehicleID. A model
  can have several configurations. Electric EPA ratings can represent MPGe.
- Existing sellers often have no contact info or linked accounts. Online
  messaging is available only for active listings with a registered seller.
- No payment processing, email delivery, password-reset email, dealer verification,
  or production admin dashboard is included. Sales are arranged by the parties.
- Large unindexed substring searches and price sorts may take time on a dataset
  this size. Test with local hardware; no indexes on existing tables are changed.
- This is a localhost development application, not a production deployment.
  For public hosting use HTTPS, a dedicated least-privilege database account,
  external rate limiting, email verification, stronger monitoring and backups.

SMOKE TEST ON YOUR XAMPP MACHINE
1. Browse cars, search Toyota Camry, try a price limit and open a result.
2. Register account A (password must be at least 12 bytes). Save a car and
   check Saved. Sign out and back in. Change the profile and password.
3. Under Sell a car, create a seller profile. Search for a model/year, click
   one matching model, then complete the listing details and publish.
4. Register a second account B. Locate the new listing using Active-only and
   send an inquiry. Sign in as A and reply. Check B's Messages.
5. As A, edit the listing, set Sold or Hidden, and verify it disappears from
   the public marketplace. Another account must not be able to edit it.
6. Research a model in the Research tab and inspect EPA ratings.

TROUBLESHOOTING
- 404: verify htdocs\carsales\index.php and the Apache port.
- Unable to load page: verify MySQL, the database name, credentials, and the
  three site tables. PHP details are in XAMPP's Apache/PHP error logs.
- Foreign-key error during SQL import: verify existing tables use InnoDB and
  match the provided dump (including primary keys), and that the account/listing
  ID types are signed INT. Do not disable foreign-key checks to hide errors.
- PDO driver missing: enable pdo_mysql in XAMPP's php.ini and restart Apache.

VERIFICATION
PHP syntax checks passed for all four PHP files using PHP 8.4 CLI. Basic helper
checks passed. The supplied SQL was inspected to match table/column names and
keys. This build could not be connected to an actual MariaDB server here, and
end-to-end tests on your XAMPP instance remain to be performed. PHP code uses
features supported in PHP 8.2. No database records were changed by this build.
