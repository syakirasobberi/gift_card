# Putting the card online

Right now the card only runs on your computer (Laragon). To let her open it from her own phone, it needs to be on a PHP web host. There's no database to set up: everything is stored in small files in the `data/` and `assets/` folders.

## What you need from a host

- PHP 8.1 or newer, with the GD extension (for shrinking photos). Almost every PHP host has both.
- Apache. The `data/.htaccess` file uses it to keep your password and her messages private.
  - **On an Nginx-only host, `data/` is not protected.** Avoid those hosts, or ask the host to block the `data` folder.
- Uploads of at least 10 MB per file (photos up to 15 MB and songs up to 20 MB are accepted). If the host's limit is lower, shrink the photo or song before uploading.

## Step by step

1. **Pick a host.**
   - A free host such as InfinityFree works for trying it out.
   - Many free hosts block "robot" visitors, which can stop WhatsApp from showing the cute link preview. A cheap paid PHP plan, usually a few dollars a month, avoids that.
2. **Upload the files** with the host's File Manager or FTP, into the web folder (often `htdocs/` or `public_html/`). Upload these:
   - `index.php`, `slideshow.php`, `giftcard.php`, `admin.php`, `respond.php`, `config.php`, `preview.png`
   - the `data/` folder, **including the hidden `.htaccess` file** (turn on "show hidden files" in the file manager)
   - the `assets/` folder. It can be empty, since you'll upload photos again through admin.
3. **Check the protection.** Visit `https://your-site/data/config.json`. You should get "Forbidden" or "Not found". If you can see the file, the host doesn't support `.htaccess`. Stop there and use a different host.
4. **Set up admin.** Open `https://your-site/admin.php`, create a new password, and fill everything in: names, wishes, photos, music, the present, and the opening date.
5. **Set the opening date.** She'll see a countdown until then. While you're logged in, you can still preview the whole card.
6. **Test from your phone using mobile data, not Wi-Fi**, so you see exactly what she'll see.
   - Tapping the present or sending a reply while you're logged in is **not** saved, so you can test freely. To see it as she will, use a private or incognito tab.
7. **Send her the link** to `index.php`, or just the folder address.

## Afterwards

- Her replies, which present she picked, and which coupons she used all show up under **"Her answers ♡"** in admin.
- **Wrap the present up again** resets the present if you want her to open it again.
- Back up `data/responses.json` if you want to keep her messages forever.
