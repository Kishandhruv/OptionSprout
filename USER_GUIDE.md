# OptionSprout - User Guide

A step-by-step guide to installing OptionSprout and selling products with paid extra options such as gift wrap, engraving and ribbon colors. For developer documentation (hooks, architecture, tests) see [README.md](README.md).

---

## Contents

1. [Requirements](#1-requirements)
2. [Installation](#2-installation)
3. [Quick start: your first add-on in 2 minutes](#3-quick-start)
4. [The Add-ons tab, field by field](#4-the-add-ons-tab-field-by-field)
5. [The three add-on types with examples](#5-the-three-add-on-types-with-examples)
6. [What your customers see](#6-what-your-customers-see)
7. [Cart, checkout, orders and emails](#7-cart-checkout-orders-and-emails)
8. [Variable products, taxes and quantities](#8-variable-products-taxes-and-quantities)
9. [Common recipes](#9-common-recipes)
10. [Testing checklist](#10-testing-checklist)
11. [Troubleshooting](#11-troubleshooting)
12. [Uninstalling](#12-uninstalling)

---

## 1. Requirements

| | Minimum |
|---|---|
| WordPress | 6.5 |
| WooCommerce | 8.0 (must be installed and active) |
| PHP | 7.4 |

Works with classic and **block-based** Cart & Checkout, and with **HPOS** (High-Performance Order Storage) turned on or off.

## 2. Installation

1. Make sure **WooCommerce** is installed and active.
2. Download `optionsprout.zip` (GitHub **Releases** page).
3. **Plugins → Add New Plugin → Upload Plugin** → choose the zip → **Install Now** → **Activate**.

> If WooCommerce is not active you'll see: *"OptionSprout requires WooCommerce to be installed and active."*

## 3. Quick start

Let's add **Gift wrap (+$5)** to a product:

1. Go to **Products → All Products** and edit a product (simple or variable).
2. Scroll to the **Product data** box and click the new **Add-ons** tab.
3. Click **Add add-on**.
4. Fill in:
   - **Label:** `Gift wrap`
   - **Type:** `Checkbox`
   - **Price:** `5`
5. Click **Update**.
6. View the product. A **Gift wrap (+$5.00)** checkbox appears above the *Add to cart* button. Tick it and the price summary updates.

## 4. The Add-ons tab, field by field

| Field | Applies to | Description |
|---|---|---|
| **Label** | all | What the customer sees, e.g. "Engraving". Also shown in cart, order and emails. |
| **Type** | all | Checkbox, Text field or Dropdown (see section 5). |
| **Price** | checkbox, text | Extra cost **per item**. Leave empty or `0` for a free option. Use the same tax setting as your product prices. |
| **Price is charged** | text | **Once per item** (fixed price if anything is typed), or **Per character** (price × letters typed; spaces are free). |
| **Max length** | text | Maximum characters. Empty = unlimited. Customers see a "characters left" counter. |
| **Options** | dropdown | One option per line. Add a price after a `|`, e.g. `Red ribbon | 1.50`. Lines without a price are free. |
| **Description** | all | Optional help text under the field, e.g. "Max 15 letters, shown on the lid". |
| **Required** | all | Customer can't add to cart until this is filled / ticked / chosen. |

**Managing add-ons**
- **Reorder:** drag the ☰ handle on the left of each add-on. The order on the product page is the same.
- **Remove:** click **Remove** (you'll be asked to confirm). Remember to click **Update**.
- Changes only apply after you click **Update** / **Publish**.

## 5. The three add-on types with examples

### Checkbox: yes/no extras
> ☐ Gift wrap (+$5.00)

Use for gift wrap, express handling, extended warranty, or "Add a greeting card".

### Text field: personalisation
> Engraving (+$0.50 per character)
> `[ Happy Birthday      ]` *11 characters left*

| Setting | Customer types | Charged |
|---|---|---|
| $3 **once per item** | "Anna" | $3.00 |
| $0.50 **per character** | "Happy Birthday" | 13 letters × $0.50 = **$6.50** |

### Dropdown: choose one
Options textarea:
```
Red ribbon | 1.50
Gold ribbon | 2.50
No ribbon
```
> Ribbon: `[ Choose an option ▾ ]`: Red ribbon (+$1.50) / Gold ribbon (+$2.50) / No ribbon

## 6. What your customers see

On the product page:

1. The add-on fields above **Add to cart**, with prices next to each label.
2. A **live price summary** that appears as soon as a paid option is chosen:
   ```
   Product        $40.00
   Options        +$11.50
   Total (× 2)    $103.00
   ```
   It updates when they tick, type, pick a variation or change the quantity.
3. If a **required** field is missing, or text is too long, WooCommerce shows a red notice and **their input is kept**, so they don't have to type it again.

**In the shop / category pages**, products with add-ons show a **"Select options"** button that opens the product page. Customers can't skip the options by adding to cart from the list.

## 7. Cart, checkout, orders and emails

| Where | What appears |
|---|---|
| **Cart / mini cart / checkout** | Under the product name: `Gift wrap: Yes (+$5.00)`, `Engraving: Happy Birthday (+$6.50)`. The line price includes the options. |
| **Same product, different options** | Separate cart lines (e.g. one engraved "Anna", one engraved "Ben"). |
| **Admin → WooCommerce → Orders → order** | Each option is listed under the product, e.g. `Engraving (+$6.50): Happy Birthday`. |
| **Order emails** (new order, processing, completed, invoice) | Same details as the admin. |
| **My Account → Orders** | Same details for the customer. |
| **Order again** button | Puts the product back in the cart **with the same options**, at today's prices. Options you've since deleted are skipped. |

> Changing an add-on's price later **does not** change past orders. Orders keep the price that was paid.

## 8. Variable products, taxes and quantities

- **Variable products:** add-ons are set on the main product and apply to every variation. The price summary appears once a variation is chosen and uses that variation's price.
- **Taxes:** displayed prices follow **WooCommerce → Settings → Tax → Display prices in the shop** (incl./excl. tax). Enter add-on prices the same way you enter product prices.
- **Quantity:** add-on prices are **per item**. Gift wrap $5 × quantity 3 = $15.
- **Coupons:** percentage coupons apply to the full line price, including add-ons.

## 9. Common recipes

| Goal | Setup |
|---|---|
| Gift wrap | Checkbox, price 5 |
| Engraving, max 15 letters, $0.75 per letter | Text, price 0.75, *Per character*, max length 15 |
| Free personalised name (must be filled in) | Text, price empty, **Required** on |
| Size of print with price steps | Dropdown: `A4`, `A3 | 10`, `A2 | 25` |
| "I confirm the spelling is correct" | Checkbox, price empty, **Required** on |
| Gift message (free) + card (+$2) | Text "Gift message" (free, max 200) + Checkbox "Printed card" price 2 |

## 10. Testing checklist

Use this after installing, ideally on a staging site:

- [ ] Add 3 add-ons (checkbox, text per-character, dropdown) to a product → **Update**.
- [ ] Product page shows all fields with prices.
- [ ] Price summary updates when ticking, typing and changing quantity.
- [ ] Leave a **required** field empty → error notice, other inputs are kept.
- [ ] Add to cart → options shown under the product; line price is correct.
- [ ] Add the same product with different options → two cart lines.
- [ ] Place an order → options visible in **admin order**, **email** and **My Account**.
- [ ] My Account → order → **Order again** → options restored.
- [ ] Repeat with a **variable** product.
- [ ] Repeat with the **block-based** Cart & Checkout pages if your site uses them.

## 11. Troubleshooting

| Problem | Solution |
|---|---|
| No **Add-ons** tab | Only shown for simple and variable products (not grouped/external). Check OptionSprout is active. |
| Fields don't appear on the product page | Did you click **Update**? Does each add-on have a **Label**? Dropdowns need at least one option. Some page builders replace the product template. The fields hook into the standard *Add to cart* form. |
| Price summary doesn't appear | It only shows when a **paid** option is selected. For variable products, pick a variation first. Check the browser console (F12) for JavaScript errors from other plugins. |
| Price summary doesn't update with a caching plugin | Exclude `?wc-ajax=optionsprout_price` from caching (most caching plugins already skip `wc-ajax` requests). |
| Wrong price in cart | Another pricing plugin (dynamic pricing / bulk discounts) may also change the price. Try with other plugins disabled to find the conflict. |
| Options missing in emails | Some email customiser plugins hide item meta. Check their "show item meta" setting. |

## 12. Uninstalling

- **Deactivate:** add-ons disappear from product pages; nothing is deleted.
- **Delete:** add-on settings are removed from all products.
- **Orders are never touched.** Options on past orders stay visible in admin and emails, because orders are financial records.
