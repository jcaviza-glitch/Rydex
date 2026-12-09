# Rydex demo walkthrough

A guided tour of the seeded shop. Each step says what to do and what you should see.

**Before you start:** run `php artisan migrate:fresh --seed`, then open the app (see [README](README.md#getting-started-windows--laragon)). The demo is built around **the day you seed it**, called *today* below. Reservation codes (`RX-…`) are random on every seed, so the steps refer to customers and plates instead.

| Role | Email | Password |
|---|---|---|
| Admin (Marisol Dizon) | `admin@rydex.test` | `password` |
| Staff (Paolo Santos) | `staff@rydex.test` | `password` |

---

## 1. The shop at a glance

Sign in as **admin**. The dashboard should show:

| Tile | Value |
|---|---|
| Available now | 9 |
| On rent | 3 |
| In maintenance | 2 |
| Overdue | 1 (red marker) |
| Pick-ups today | 2 |
| Returns today | 1 |
| Pending online | 4 |

- **Pick-ups today:** Danica Flores (NMX 5521) and Hannah Lim (NMX 6042).
- **Returns today:** Benjamin Tan (NCK 3307).
- **Overdue rentals:** Carlo Mendoza (NBT 1876), 2 days late.
- **Pending online bookings:** Marco Domingo, Rafael Torres, Oliver Fernandez, Patricia Cruz.
- The charts show about six months of revenue (the current month in red), reservations by status, the five most-rented bikes, and 30 days of fleet utilisation. Open **View as table** under any chart to see the numbers.
- The **Reservations** item in the menu shows a **4** badge for the pending requests.

---

## 2. Check out a rental

1. Under **Pick-ups today**, open **Danica Flores**.
   - Expected: 3 days × ₱800.00 = **₱2,400.00**; Payments shows **₱800.00** paid (GCash deposit) and a **₱1,600.00** balance.
2. **Record payment** and enter `5000`.
   - Expected: refused with *"₱5,000.00 is more than the balance of ₱1,600.00."*
3. **Record payment** again and leave the amount at ₱1,600.00, method Cash.
   - Expected: *"Received ₱1,600.00 by Cash … Balance: ₱0.00."* The badge turns **Paid**.
4. **Check out**, enter an odometer reading (e.g. `9500`) and confirm.
   - Expected: *"NMX 5521 is out with Danica Flores, due back …"*. The status is **On rent**, and the History card shows who checked it out and the odometer.

## 3. A licence that expires too soon

1. Open **Hannah Lim**'s pick-up (NMX 6042, 4 days).
   - Expected: a red note: *"Check-out will be refused: Hannah Lim's licence expires on (tomorrow), before the return date …"*
2. Try **Check out** anyway.
   - Expected: refused with the same plain-English reason. Nothing changes.
3. Open **Hannah Lim** (Customer card) → **Edit**, set the licence expiry to a date next year, and save.
4. Back on the reservation, **Check out** now succeeds.

## 4. Record returns

1. Open **Benjamin Tan**'s rental from **Returns today** (NCK 3307, 4 days × ₱550.00 = ₱2,200.00, ₱1,000.00 deposit paid).
2. **Record return** with an odometer higher than the one shown (the form shows the check-out reading).
   - Expected: no late fee; *"NCK 3307 is back. Total due: ₱2,200.00."* The balance is ₱1,200.00, so the badge reads **Partially paid**.
3. Open **Carlo Mendoza**'s overdue rental (NBT 1876, 5 days × ₱450.00 = ₱2,250.00, paid in full).
   - Expected: red **Overdue** badge and *"Late fee if returned today (2 days): ₱900.00"*. The badge still says Paid, because the late fee is only charged when the bike comes back.
4. **Record return**, add a damage fee of `300` and a note such as *Scratched mirror*.
   - Expected: total **₱3,450.00** (₱2,250 + ₱900 late + ₱300 damage), balance **₱1,200.00**, **Partially paid**.
5. Try a return with an odometer **lower** than the check-out reading on another rental.
   - Expected: *"The odometer reading (… km) cannot be lower than at check-out (… km)."*

## 5. Missed pick-up: mark a no-show

1. **Reservations → Upcoming**: **Isidro Navarro**'s Honda CB500X (CBX 5005) started **yesterday** and was never collected.
2. Open it and choose **Mark as no-show**.
   - Expected: status **No-show**; the bike's dates are freed. It now appears under the **Cancelled** tab.

## 6. Confirm online requests

1. **Reservations → Pending** lists the four online requests.
2. Click **Confirm** on **Marco Domingo** (Yamaha Sniper 155, 3 days, ₱2,100.00).
   - Expected: *"… is confirmed."* You stay on the Pending tab; the menu badge drops to **3**.
3. Click **Cancel** on **Oliver Fernandez**, give a reason (e.g. *Could not reach the customer*) and confirm.
   - Expected: cancelled, with the reason shown on the reservation.

## 7. Double-booking is impossible

1. **New reservation** → pick any customer → choose **Yamaha NMAX 155 (NMX 5521)**.
   - Expected: under the bike list, *Already booked in the next 90 days* shows Danica's dates.
2. Set a start date of **today** and a return date of **tomorrow**.
   - Expected: the summary warns that the dates clash. If you submit anyway: *"NMX 5521 is already booked for … (RX-…). Choose other dates or another motorcycle."*
3. Change the start date to the day **after** Danica's return date and submit.
   - Expected: booked and **Confirmed** (dates are inclusive; the next day is free).

## 8. Walk-in rental

1. **Walk-in rental** → search **Gabriel** and pick **Gabriel Ramos** → choose **Honda XR150L (XRL 1503)** → return date in two days → odometer `15000`.
   - Expected: the summary shows 3 days × ₱950.00 = ₱2,850.00. After **Check out now**: *"XRL 1503 is out with Gabriel Ramos, due back …"*.
2. Or switch to **New customer** and type a mobile number as `+63 917 555 0101`.
   - Expected: it is saved as `0917 555 0101`.

## 9. Cancellations and refunds

1. **Reservations → Cancelled**: **Tristan Rivera**'s booking (NCK 2148) shows **Refunded in full**: ₱550.00 received, ₱550.00 refunded.
2. Open **Lorraine Gonzales**'s upcoming booking (XRM 8812, ₱1,000.00 card deposit) and **Cancel** it with a reason.
   - Expected: the cancel dialog mentions the ₱1,000.00 already paid.
3. On the cancelled booking choose **Give refund**, enter `700`, method Card, reason *Cancellation fee of ₱300 kept*.
   - Expected: Received ₱1,000.00, Refunded ₱700.00, Kept ₱300.00, badge **Partly refunded**.
4. Try to refund `500` more.
   - Expected: *"₱500.00 is more than the ₱300.00 paid and not yet refunded."*
5. **Payments → Refunds** lists both refunds; the totals at the top show received, refunded and net.

## 10. Maintenance

1. **Maintenance** shows two jobs **In progress**: Yamaha Mio i 125 (MIO 3390, brake pads) and Kawasaki Barako II 175 (BRK 1750, engine noise).
2. Open **MIO 3390** → **Mark as done**, final cost `1350`.
   - Expected: *"MIO 3390 is back in service."* The bike is **Available** and appears in booking pickers again.
3. Open **NCK 2148** (out with Ana Reyes) → **Start maintenance**.
   - Expected: *"NCK 2148 is out on rent (RX-…). Record the return before starting maintenance."*

## 11. Fleet rules for admins

1. **Fleet** → filter **Status: On rent**.
   - Expected: only bikes out with customers, each with an **On rent** badge.
2. Open **Yamaha Aerox 155 (AEX 7719)** → **Retire**.
   - Expected: *"AEX 7719 has 1 upcoming booking. Cancel them or move them to another motorcycle before retiring it."*
3. Open **Honda TMX 125 Alpha (TMX 2290)**: it is **Retired**, keeps its rental history, and offers **Return to service**.
4. Try **Delete** on any bike with bookings.
   - Expected: *"… has bookings on record, so it cannot be deleted. Retire it instead."*

## 12. Customers and licences

1. **Customers → Licence: Expired** lists Francesca Aquino, Nicole Pascual and Ysabel Mercado.
2. **Licence: Expiring soon** lists Hannah Lim (until you renewed it in step 3), Samantha Uy and Kim Ignacio.
3. Search part of a customer's mobile number as shown (e.g. the first seven digits with spaces) or part of a licence number: phone searches ignore spaces.

## 13. Reports

1. **Reports** opens on **this month**. Try **Last 30 days** or **This year**.
   - Expected: revenue per day with cash, GCash, card, refunds and net, plus totals.
2. Switch to **Rentals**: every booking starting in the range, with rentals, rental days, charged and collected totals. Cancelled bookings are listed but not counted.
3. Click **Print** (or press Ctrl+P).
   - Expected: a white page with the shop name, report title, date range and who printed it; menus and filters are hidden.

## 14. Staff and permissions

1. As admin, open **Staff accounts** → **Add account** for a new staff member, then sign in as them.
2. Back as admin, open **your own** account.
   - Expected: the role is locked (*Another admin must change your role*) and there is no Deactivate option.
3. **Deactivate** Paolo Santos.
   - Expected: if Paolo is signed in elsewhere, his next click signs him out with *"Your account has been deactivated…"*. **Reactivate** restores access.
4. Sign in as **staff** (`staff@rydex.test`):
   - **Staff accounts** is not in the menu; visiting `/admin/staff` shows a 403 page.
   - Editing a motorcycle shows the daily rate as read-only: *Only admins can change the daily rate.*
   - There is no Retire or Delete on bike pages.

## 15. The public site

1. Sign out (or open a private window) and go to the home page.
   - Expected: hero, *How it works*, and a fleet grid of the **12 bookable** bikes (13 if you finished the Mio's maintenance in step 10). Bikes in maintenance and the retired TMX are not listed. Filter by **Big bike** to see the Ninja 400 and CB500X.
2. Open **Honda XR150L**.
   - Expected: a 60-day availability calendar with booked days struck through, and a list of booked dates.
3. Tap two free days on the calendar.
   - Expected: they fill the Pick-up and Return fields, and the price appears (e.g. 2 days × ₱950.00 = ₱1,900.00).
4. Fill in a name, a mobile number, a licence number and an expiry **next year**, then **Request booking**.
   - Expected: *"Thanks, …. Your request is in."* with an `RX-…` code. Back in the staff side, it appears under **Pending** and the menu badge goes up by one.
5. Try dates that clash with a booked day.
   - Expected: *"This motorcycle is already booked on some of those dates…"*. No other customer's details or codes are shown.
6. Enter a licence expiry in the past.
   - Expected: *"Your licence has expired. A valid licence is needed to rent."*
7. Book with the same licence number again.
   - Expected: no duplicate customer is created; the request is attached to the existing customer.
