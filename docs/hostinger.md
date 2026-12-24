# Put the shop on Hostinger

For Hostinger's Business web hosting plan (now also sold as "Unlimited"). It takes five steps. You fill in very little, because one command does the server work.

**Two pages in Hostinger to stay away from:**

- The form that shows "Output directory: dist" and a long list of empty "Environment variables". It is for Node.js apps, and this shop is a PHP website. Leave it without deploying.
- **Advanced > Git.** It puts the whole project in the public folder and deletes every file that is not in GitHub, such as your passwords file and product photos.

Hostinger blocks the PHP function `proc_open`, so its Git deployment stops with a Composer error. The commands below do not need that function. Leave it blocked.

## 1. Make an empty website

In hPanel, open **Websites > Add website** and choose an empty **PHP/HTML** website for `your-domain.com`. Then open **Manage site** and:

- Under **PHP Configuration**, choose **8.5**.
- Under **SSL**, check that the certificate is active.

## 2. Make a database and a mailbox

- Under **Databases**, make a database and a user. Keep the page open, because you need the database name, the user and the password in step 4.
- Under **Emails**, make the mailbox `no-reply@your-domain.com`. You need its password too.

## 3. Let the server read your code

Under **Advanced > SSH Access**, turn SSH on and copy the command. Open PowerShell on your computer, paste the command and type the SSH password.

Paste this in the same window. It shows one line that starts with `ssh-ed25519`:

```sh
[ -f ~/.ssh/id_ed25519 ] || ssh-keygen -q -t ed25519 -N "" -f ~/.ssh/id_ed25519; cat ~/.ssh/id_ed25519.pub
```

Copy that line. On GitHub, open the repository, then **Settings > Deploy keys > Add deploy key**, paste it and save. Leave **Allow write access** off.

## 4. Set up the shop

Paste this in the same window:

```sh
cd ~/domains/your-domain.com && git clone -b master git@github.com:mushfiqur-rahman/musufi.git shop && bash shop/deploy/setup.sh
```

If it asks whether to trust github.com, compare the code it shows with [GitHub's list](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/githubs-ssh-key-fingerprints) and type `yes`.

It then asks for the database name, user and password, the mailbox password, your own email and your name. Passwords stay hidden while you type. If it stops halfway, run `bash ~/domains/your-domain.com/shop/deploy/setup.sh` again.

## 5. Open the admin

The command ends with a link that works for 60 minutes. Open it, choose your password, sign in and turn on two-step login with an app such as Google Authenticator. The admin is at https://your-domain.com/admin.

## The admin email

- **Your sign-in email** is the one you typed in step 4.
- **New order alerts** go to the same email. Change it in **Admin > Settings > Email for new order alerts**.
- **Customers get emails from** `no-reply@your-domain.com`. Press **Send a test email to me** in **Admin > Settings** to check that it works.

If the test email does not arrive, look in spam. Then check in hPanel under **Emails** that the SPF and DKIM records are active.

## Update the shop later

On your computer, run `npm run build`, commit everything and push it to `master`. On the server, run:

```sh
bash ~/domains/your-domain.com/shop/deploy/update.sh
```

If an update fails, the shop goes back to the version that worked. Product photos, passwords and orders are never touched by an update.

---

# Later, when the shop is open

**Before you tell customers**

- Open the shop on your phone with mobile data and sign in. In **Admin > Activity log**, the IP address must differ from the one of your computer. If everyone has the same one, turn off Hostinger's CDN or put its addresses in `SHOP_TRUSTED_PROXIES` in `.env`. Otherwise the limit of 3 orders a day counts for the whole shop.
- Check that https://your-domain.com/.env shows "Not found".
- Place a test order, check both emails, then cancel it.
- In hPanel under **Backups**, check that files and databases are saved every day.

**Remove old activity lines and look for late online payments by itself.** In **Advanced > Cron Jobs**, add a **Custom** job for every minute, with your own account name:

```sh
/usr/bin/php /home/u123456789/domains/your-domain.com/shop/artisan schedule:run
```

**Update by itself after every push.** Add a second Custom job for every 5 minutes. Everything pushed to `master` then goes live without another check:

```sh
bash /home/u123456789/domains/your-domain.com/shop/deploy/update.sh --if-new
```

**Change a setting in `.env`** (for example the mailbox password), then run `php artisan optimize` in the `shop` folder.

**If something goes wrong**

- A page with "500": the reason is in the newest file in `shop/storage/logs`.
- "Service unavailable" that stays: run `deploy/update.sh` again and read the first error.
- No styling: `public/build` was not pushed.

**How the files lie on the server**

```
domains/your-domain.com/
  shop/                     the project, not reachable from the web
    .env                    passwords and settings, only on the server
    storage/app/public/     product photos, only on the server
    public/                 the only folder that visitors can reach
  public_html  ->  shop/public
```
