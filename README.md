# Musufi

Online shop for sweets, bakery, homemade and natural food from Jashore, with a customer panel and an admin. Built with Laravel 13 and Tailwind CSS 4.

The products, prices, delivery charges and texts that come with the code are samples. Change them in the admin before the shop opens. Write your own address wherever this guide says `your-domain.com`.

# Everyday guide

- [Where the code is](#where-the-code-is)
- [Change the code and put it live](#change-the-code-and-put-it-live)
- [Give the shop owner an admin login](#give-the-shop-owner-an-admin-login)
- [Add or change product photos](#add-or-change-product-photos)
- [Before the shop opens](#before-the-shop-opens)
- [Goods you buy to sell again](#goods-you-buy-to-sell-again)
- [See the income](#see-the-income)
- [Fill the home page](#fill-the-home-page)
- [Start again with an empty shop](#start-again-with-an-empty-shop)

## Where the code is

| Place | What it is for |
| --- | --- |
| Your computer | You change the code here |
| GitHub, branch `master` | The copy that the live shop takes its updates from |
| Hosting, folder `domains/your-domain.com/shop` | The live shop. Do not edit files here |

Products, orders, photos and passwords are not in the code. The live shop and your computer each have their own.

## Change the code and put it live

1. Change the code on your computer and look at it on http://localhost:8000.
2. Run the tests and build the design. Both must finish without an error:

   ```sh
   php artisan test
   npm run build
   ```

3. Look at the list of changed files. It must not show passwords, backups or zip files:

   ```sh
   git status
   ```

4. Send the change to GitHub:

   ```sh
   git add -A
   git commit -m "Say what you changed"
   git push origin master
   ```

5. Sign in to the server with the SSH command from **hPanel > Advanced > SSH Access**, then run:

   ```sh
   bash ~/domains/your-domain.com/shop/deploy/update.sh
   ```

6. Open the live shop and check your change.

If the update fails, the shop goes back to the version that worked. Orders, photos and passwords stay as they are.

## Give the shop owner an admin login

1. Open **Admin > Shop > Staff**.
2. Under **Add someone**, write the owner's name and email, choose the role **Owner**, and press **Add to staff**.
3. Copy the link and send it to the owner yourself. It works once, for 60 minutes, and is shown only once.
4. The owner opens the link, chooses a password, signs in and turns on two-step login.

If the link is too old, the owner can press **Forgot your password?** on the sign-in page.

An Owner can do everything, including removing other owners. For everybody else, choose a smaller role.

## Add or change product photos

1. Open **Admin > Catalogue > Products** and choose the product.
2. Under **Photos**, choose one or more pictures: JPG, PNG or WebP, up to 10 MB each.
3. Press **Save product**.
4. Press **Make main** under the photo that customers should see first.
5. To replace a photo, add the new one and then press **Delete** under the old one.

New pictures are made smaller and saved as WebP. Change the quality and size, or switch it off, in **Admin > Shop > Settings** under **Uploaded pictures**.

## Before the shop opens

1. **Admin > Shop > Settings**: phone number, WhatsApp, address, delivery charges, bKash and Nagad numbers. Until there is a phone number, the shop shows none.
2. **Admin > Catalogue > Products**: real prices, photos and stock. Choose **Where you deliver it** for each product. Checkout stops an order to a place that is too far.
3. **Admin > Website > Pages**: read the delivery, return, privacy and terms pages and change what is different in your shop.

## Goods you buy to sell again

Write every purchase in **Admin > Money > Purchases**. The shop adds the pieces to the stock, shares the transport cost over them and works out the average cost of that size. Do not write the same purchase under Expenses, or it is counted twice.

## See the income

**Admin > Money > Income and profit** has today, this week, the last 10 days, this month and any dates you choose. The table below cuts the same time into days, weeks, 10 days or months. An order counts on the day it is marked as delivered. Weeks start on Saturday.

## Fill the home page

- **Admin > Website > Look and home page** has the name, logo, menu, and the order and headings of each part.
- **The slides** are the main banners, in their order. The first one is the headline of the page. **The side banner** stands beside them.
- **The counter** shows up to 8 products with **Show first on the home page** switched on.
- **Top selling** appears after the first orders.
- **A row for a category** appears by itself when the category has 3 products or more.
- **Combo deals** appears when a product has **This is a combo** switched on.
- **The wide banner** appears when a banner has the place **Wide banner between the products**. Set it in **Admin > Website > Banners**.
- **Just for you** always shows every product. **Show first on the home page** in the product form puts a product at the front.

## Start again with an empty shop

> **Warning: this deletes everything in the database, for ever.** All orders, customers, products, reviews, settings and admin logins are lost. Never do this on the live shop after real orders have come in.

**On your computer**, in the project folder:

```sh
php artisan migrate:fresh --seed
php artisan shop:owner you@example.com --name="Your name"
```

The first line empties the database and puts the starting products and pages back. The second line prints a link where you choose a new admin password.

**On the live shop**, only before it opens:

1. Make a backup first: **hPanel > Databases > phpMyAdmin**, choose the shop's database, then press **Export**.
2. Sign in to the server with SSH and run:

   ```sh
   cd ~/domains/your-domain.com/shop
   php artisan migrate:fresh --seed
   php artisan shop:owner you@example.com --name="Your name"
   ```

3. It asks if you are sure, because this is the live shop. Read the warning above again before you choose **Yes**.

---

# Setup and reference

## Set up on a new computer

You need PHP 8.4.1 or newer, Composer, Node.js 22 or newer, and MySQL or MariaDB (XAMPP has it).

1. Create a database and a user that can only open that database. In phpMyAdmin, run this with your own password:

   ```sql
   CREATE DATABASE musufi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'musufi_app'@'localhost' IDENTIFIED BY 'choose-a-long-password';
   GRANT ALL PRIVILEGES ON musufi.* TO 'musufi_app'@'localhost';
   ```

2. Copy `.env.example` to `.env` and write the database password in it.
3. Run these one after another:

   ```sh
   composer install
   npm install
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   npm run build
   ```

## Start the shop

```sh
php artisan serve
```

Open http://localhost:8000. While you change the design, also run `npm run dev` in a second window.

If the page has no styling, `npm run dev` was closed badly: delete the file `public/hot`.

## Make the owner account

Nobody can sign up as staff on the website. Run this and open the link it prints:

```sh
php artisan shop:owner you@example.com --name="Your name"
```

Choose a password, sign in, and turn on two-step login with an app such as Google Authenticator. The admin is at `/admin`. Add other staff from **Admin > Staff**.

These are the starting roles. Change them or add your own in **Admin > Roles**. The Owner role cannot be changed.

| Role | Can do |
| --- | --- |
| Owner | Everything |
| Manager | Everything except staff and settings |
| Order staff | Orders, and viewing customers and products |
| Content editor | Products, banners and pages |

## Email

Order emails go out from `no-reply@your-domain.com`. Create that mailbox with your hosting company, then put its details in `.env`:

```
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=your mail server
MAIL_PORT=465
MAIL_USERNAME=no-reply@your-domain.com
MAIL_PASSWORD=its password
```

Restart the shop, then press **Send a test email to me** in **Admin > Settings**. Until then, emails are only written to `storage/logs/laravel.log`. Ask your hosting company to set up SPF and DKIM for the domain, or emails may land in spam.

## Connect outside services

The owner does this in **Admin > Shop > Connections**. No code and no `.env` changes are needed. Until a service is switched on, customers see nothing of it.

1. Open an account with the company. Each box on the page has a link and says which key to look for.
2. Paste the keys, tick **Switched on** and save.

| Service | What it does | Good to know |
| --- | --- | --- |
| SSLCommerz, PayStation, aamarPay, shurjoPay, bKash | Customers pay online, and the order is marked as paid by itself | One is enough. Start in **Test** mode, which only staff can see. If the page shows an IPN URL, send it to the company. Then enter the live keys and choose **Live**. |
| BD Courier | Shows on an order how many parcels this phone number received or sent back | It only informs, it never blocks an order. The free plan has a daily limit, so an answer is used again for 24 hours. |
| Facebook ads | Reports visits and sales from the browser and from the server | Visitors are asked first. Without a yes, nothing is sent. |
| SMS and Google | Sign-in by mobile code or Google account | See below. |

If a service stops working, its box shows **Problem** and the reason. The privacy page names the services that are on.

Keys are stored encrypted with `APP_KEY` from `.env`. If that key changes, type the service keys in again. To add another service, add a case to `app/Enums/Service.php` and a class in `app/Services` that uses its keys.

### Other ways to pay

**Admin > Shop > Payment methods** shows every way to pay in one place. With **New payment method** the owner adds Rocket, Upay, a bank account or anything else: customers send the money, type the transaction ID, and staff check that it came.

Every payment company has its own rules, so a company that is not in the list needs a developer once. Copy a class in `app/Services/Payments`, then add a case to `app/Enums/Service.php` and `app/Enums/PaymentMethod.php`. Checkout, the admin and the safety checks need no change, and `PaymentTest` checks the new company once you add it there.

## Sign-in by mobile code and Google

Customers can always sign in with a password. The other two ways show on the live shop once their keys are in **Admin > Connections**. Keys in `.env` also work:
- **Mobile code**: open an account with sms.net.bd, then set `SMS_DRIVER=sms.net.bd` and `SMS_API_KEY`. To use another SMS company, add it in `app/Services/Sms.php`. **Admin > Settings > Sign-in codes by SMS** limits how many codes go out, because each one costs money.
- **Google**: make an OAuth client at https://console.cloud.google.com/apis/credentials with the address `https://your-shop/login/google/callback`, then set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`.

On your own computer the codes are written to `storage/logs` instead of being sent. Staff always sign in with their password and two-step login.

## Questions page

Write the questions on `/faq` in **Admin > FAQ**. The answers about delivery charges and payment follow **Admin > Settings** by themselves.

## Fake orders and activity

**Admin > Settings > Fake order protection** sets how many website orders one IP address and one phone number may place in 24 hours (3 to start with). **Admin > Activity log** shows sign-ins, orders, refused orders and every change by staff. Lines older than a year are removed.

## Being found by Google and AI assistants

Titles, descriptions, product data, the sitemap (`/sitemap.xml`), `/robots.txt` and `/llms.txt` are made from the catalogue by themselves. After the shop is live:

1. Add the shop to [Google Search Console](https://search.google.com/search-console) and [Bing Webmaster Tools](https://www.bing.com/webmasters). Paste their codes in **Admin > Settings > Google and Bing**, then send them the address of the sitemap.
2. Add real photos to every product. Google does not list products without one.
3. Write the questions customers really ask, with short answers, in each product's questions section.

### Assistants that shop for people

AI assistants can use the shop as well as read it. All of it follows the catalogue and the settings by itself:

| Address | What it is |
| --- | --- |
| `/mcp` | Tools to search products and read prices, stock and delivery charges. They read only, and need no sign-in. |
| `/.well-known/mcp/server-card.json` | Tells assistants where `/mcp` is. |
| Any public page, asked for with `Accept: text/markdown` | The page as short text instead of HTML. |

An assistant inside the browser also gets these tools on every page (WebMCP), and one that fills the cart. The customer always places the order. To add a tool, write a class in `app/Mcp/Tools` and add it to `App\Mcp\ShopServer`.

`/robots.txt` says that AI companies may show and quote the shop, but not train on it. Change `content_signal` in `config/shop.php` if you want something else.

## Before opening to customers

- In **Admin > Settings**, check the phone, address and delivery charges, and add your DBID.
- In **Admin > Pages**, read the return, privacy and terms pages and change what is not right for you.
- Add real product photos, your cost prices and stock.

## Put it on a live server

Follow [docs/hostinger.md](docs/hostinger.md). On any other server the same rules hold:

- Point the web address at the `public` folder, never at the project folder.
- Start from `.env.hostinger.example`.
- `bash deploy/update.sh` puts the newest code from GitHub live. Run `npm run build` and commit `public/build` before you push.
- If the server sits behind a proxy such as Cloudflare, put its IP addresses in `SHOP_TRUSTED_PROXIES` in `.env`. Without this, all customers seem to share one IP address and the whole shop stops at 3 orders a day.
- Run `php artisan schedule:run` every minute with cron. It removes old activity lines.
- Back up the database, `storage/app/public` and `.env` every day.

## Tests

```sh
php artisan test
```

They use their own temporary database, so your shop's data is not touched.

## Credits

District and upazila names are in `resources/data/bd-geo`, with their licence.
