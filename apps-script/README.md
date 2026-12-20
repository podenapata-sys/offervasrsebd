# Order backend: Google Sheet + Apps Script (free)

Orders from the website land in a Google Sheet. The Sheet is your order admin. You get an email for every order, plus an optional Telegram message.

## One-time setup (about 10 minutes)

1. Go to **sheets.google.com** and create a blank sheet named **Offer Verse BD Orders**.
2. In the sheet: **Extensions → Apps Script**. Delete everything in `Code.gs`, paste in the whole of [`Code.gs`](Code.gs) from this folder, then click **Save** (💾).
   - `SITE_URL` at the top must be your website address (already set to `https://podenapata-sys.github.io/offervasrsebd`).
3. At the top, pick the function **setup**, then click **Run**. Google asks for permission: **Review permissions → your account → Advanced → Go to … (unsafe) → Allow**. It's your own script, so this is normal. An **Orders** sheet with coloured headers appears.
4. **Deploy → New deployment → ⚙ → Web app**
   - Execute as: **Me**
   - Who has access: **Anyone**
   - Click **Deploy** and copy the **Web app URL** (`https://script.google.com/macros/s/…/exec`).
5. On GitHub, open `docs/js/config.js` → ✏️ Edit, paste the URL between the quotes:
   `window.OV_API = "https://script.google.com/macros/s/…/exec";` → **Commit changes**.
   Also paste it in the local admin (Settings → Website), so the next export keeps it.
6. Wait about 1 minute, then place a test order on your website. A row should appear in **Orders** and an email should arrive. Afterwards, set that row's status to `cancelled`.

## Daily use

- **Status** column dropdown: `pending` → `confirmed` (after you call the customer) → `shipped` → `delivered`, or `cancelled` / `returned`. Customers see this on the website's "অর্ডার ট্র্যাক করুন" page.
- Fill in **Courier** and **Tracking code** once a parcel is booked; customers see them too.
- Menu **Offer Verse → Courier sheet (confirmed orders)** builds a sheet to download as CSV (File → Download) for bulk upload to Steadfast. Check the column names match your courier's template.
- Menu **Offer Verse → Today's sales summary**.
- The Google Sheets phone app works for all of this.


## Abandoned carts

When a visitor types a valid phone number on an order form but doesn't confirm, their name, phone, address and chosen bundle are saved in the **Abandoned** sheet (created by itself). One row per visitor, kept up to date while they type.

- Call the **new** rows (orange). Afterwards set Status to `called` or `not interested`.
- If that phone number places an order later, the row turns `ordered` (green) by itself, with the order number in **Note**.
- Menu **Offer Verse → Abandoned carts to call** shows how many are waiting.

## Telegram alerts (optional)

1. In Telegram, talk to **@BotFather** → `/newbot` → copy the bot token.
2. Send any message to your new bot, then open `https://api.telegram.org/bot<TOKEN>/getUpdates` and copy `chat.id`.
3. Apps Script → **Project Settings (⚙) → Script Properties** → add `TELEGRAM_BOT_TOKEN` and `TELEGRAM_CHAT_ID`. Don't paste the token into `Code.gs`.

## When you change Code.gs later

**Deploy → Manage deployments → ✏️ → Version: New version → Deploy.** The URL stays the same. If you skip this, the website keeps using the old code.

## How it stays safe

- Prices come from the website's `catalog.json`, never from the browser, so a customer can't order at ৳1. After you publish new prices, the script picks them up within 5 minutes.
- At most 5 orders per phone number per 10 minutes. A double-tap within 2 minutes returns the same order instead of a second one. A hidden form field catches simple bots.
- Tracking needs both the order number and the phone number.
