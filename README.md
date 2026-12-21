# Merry Christmas, Baby ♡

A private two-person Christmas gift app. PHP 8 + SQLite; no database import or build step.

## Start it

1. Start **Apache** in the XAMPP Control Panel.
2. On this computer, open <http://localhost/my%20peyt/> and create the sender account.
3. Write your letters, upload your video, and copy the invite link from the dashboard.

## Letting your person open it on their phone

`localhost` only works on this computer.

- **Same Wi-Fi:** run `ipconfig`, find the IPv4 address, and open `http://THAT-ADDRESS/my%20peyt/` yourself first. The invite link shown there will work on their phone. Windows may ask you to allow Apache through the firewall. Set a password in XAMPP for MySQL and phpMyAdmin, or stop MySQL (this app doesn't use it).
- **From anywhere:** upload the whole folder to a PHP 8 web host with **HTTPS**. To create the sender account there, first make `storage/setup-key.txt` containing any long random phrase. Without HTTPS, passwords and letters travel unprotected.
- After uploading to a host, check that `https://your-site/storage/app.sqlite` says **Forbidden**. The `.htaccess` files do this on Apache; other servers need an equivalent rule.

## Privacy

- Exactly two accounts can exist. Sender tools are refused to the recipient on the server.
- Journal entries are encrypted with a key that only the recipient's password or recovery code opens. The sender account cannot view them, and neither can someone reading the database file. Whoever controls the server could still change the code to capture a password, so this relies on trust in the host.
- If they forget their password **and** lose the recovery code, the journal cannot be recovered.

## Backup

Copy the `storage` folder. It holds the database and the video.

## Settings

Timezone (for unlock dates) and size limits are at the top of `app/bootstrap.php`. Default: `Asia/Manila`.

## Miss you calendar

Either account can tap "I miss you". The other one sees a pop-up while the app is open, or the next time it is opened. Phone or computer notifications work only on HTTPS or localhost, after tapping "Turn on notifications", and only while the app is still open in a tab. Nothing is delivered while it is fully closed.

## Editing the script

Edit `src/app.ts`, then run `npm run build` (first time: `npm install`). It writes `assets/app.js`, so do not edit that file by hand. You do not need to upload `node_modules` to a host.

## Putting it online with Vercel

Vercel runs the app from `Dockerfile.vercel`. Its disk is wiped often, so online everything
(accounts, letters, journal, pictures, video) is kept in a free Neon Postgres database.
On XAMPP nothing changes.

Run these in a terminal inside this folder.

1. `npx vercel login`
2. `npx vercel` and accept the defaults. This creates the project.
3. In the Vercel dashboard, open the project, then **Storage**, create a **Neon** database
   (free plan, Singapore region) and connect it to the project.
4. In **Settings**, set the function region to Singapore.
5. Copy the database connection string (`DATABASE_URL_UNPOOLED`) into a new file,
   `storage/database-url.txt`.
6. Copy what you already have into the online database:
   `C:\xampp\php\php.exe -d extension=pdo_pgsql tools\migrate.php`
7. `npx vercel --prod`
8. Open your site. `/storage/app.sqlite` and `/app/bootstrap.php` must say **Not found**.
9. Log in, then copy the invite link from **Overview** and send it.
10. Delete `storage/database-url.txt`. It is the key to everything in the database.

Online limits: videos up to 400 MB, pictures up to 4 MB, and about 1 GB in total.

Starting with an empty database instead (skipping step 6)? Add a `SETUP_KEY` environment
variable in Vercel before step 7, and type it on the first screen.
