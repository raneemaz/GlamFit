<p align="center">
  <img src="assets/img/favicon.png" alt="GlamFit logo" width="120">
</p>

# GlamFit

GlamFit is the website of a gym. Visitors can see its classes, coaches and membership plans. Members book classes and pay online, and the staff run the gym from their own dashboards.

## Live demo

**[glamfit.42web.io](https://glamfit.42web.io)**

Try it from three sides. The login pages have a "Use this account" button that fills these in:

| Role | Email | Password | Where to log in |
|---|---|---|---|
| Member | `member@glamfit.com` | `demo1234` | Login |
| Instructor | `ethan@glamfit.com` | `demo1234` | Join Now → Instructor |
| Admin | `admin@glamfit.com` | `demo1234` | Join Now → Admin |

Payments are simulated, and the demo data resets every day.

## What it does

**For visitors and members**
- Browse classes with their days, times, coach and price
- Book a class by picking a day and time; full sessions can't be booked
- Buy a monthly or yearly membership (Basic, Silver or Gold); Silver and Gold include classes for free
- Pay with Whish Money, OMT or Bank of Beirut and get a receipt
- See their classes, membership, payments and activity in one place, and cancel a booking
- Send the gym a message through the contact form

**For instructors**
- A dashboard with today's classes, enrolled members and earnings charts
- Add and edit their own classes and see who booked them

**For admins**
- A dashboard with revenue, bookings and membership charts
- Manage classes, instructors and members, and freeze, unfreeze or cancel memberships
- Track subscriptions, payments, instructor payouts and monthly earnings

## Built with

PHP 8 and MySQL/MariaDB, plain HTML, CSS and JavaScript, and Chart.js for the dashboard charts.

The site works on phones as well as computers. Passwords are hashed, forms are protected against forged requests, and every page checks who is allowed to see it.
