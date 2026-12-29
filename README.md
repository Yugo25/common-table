# Common Table

A web app that helps McGill students find cheap food near campus, and people to eat it with.

Built by a team of three for COMP 307 (Principles of Web Development) at McGill University, Fall 2026.
**I designed and built Meal Groups, both front end and back end.**

![Creating a meal group, then joining another one](docs/meal-groups-demo.gif)

## Features

- **Meal Groups**: create a group at a place and time, join or leave it, cancel it as the host, report it to an admin
- **Eat & Drink**: about 200 cafés, restaurants, fast-food spots and dépanneurs from OpenStreetMap, with the median price reported by students
- **Favorites**: star places and filter the list down to them
- **Admin**: import places from OpenStreetMap, review reports, close groups

![Eat & Drink page](docs/eat-and-drink.png)

*Accounts, groups and prices in these images are sample data.*

## My part: Meal Groups

| Layer | Files |
| --- | --- |
| API (PHP) | `api/groups.php`, `create_group.php`, `join_group.php`, `leave_group.php`, `cancel_group.php`, `report_group.php` |
| UI (JavaScript) | `js/groups/GroupForm.js`, `js/groups/GroupList.js` |
| Page and styles | `groups.html`, `css/groups.css` |

The group list updates without reloading the page, sorts groups into Today, Tomorrow and Upcoming, and shows each student the one action open to them: Join, Leave, Cancel (host only) or Group Full. The layout adapts to phone screens. It runs on the login, places data and request helpers my teammates built.

Problems I worked through:

- **Two people taking the last seat.** `join_group.php` opens a `BEGIN IMMEDIATE` transaction before it counts members, so joins run one at a time and a group cannot go over its limit. Creating a group and adding its host as the first member also happen in one transaction, so there is never a group without a host. A unique constraint on `(group_id, user_id)` backs up the check for joining twice.
- **Never trusting the browser.** The form limits what can be entered, and the server checks everything again: login, host permission, group size, text length, start time, and whether the group is still open. Each failure returns a matching status code (400, 401, 403, 404, 405, 409).
- **Time zones.** "Now", "Today" and "Tomorrow" are worked out in Montréal time on both the server and the client, wherever the user's device is set.
- **Slow replies arriving out of order.** The form warns when the chosen date is a Quebec public holiday, and keeps each year's list so it is fetched only once. If the date changes while a lookup is running, the old answer is ignored. If the holiday API is down, the form still works.

**Testing.** I tested by hand with Chrome DevTools, sending requests the form would not allow: past dates, oversized groups, unknown places, joining twice, creating a group while logged out, and cancelling someone else's group.

## Tech stack

- **Front end:** HTML, CSS, JavaScript (ES modules, no framework)
- **Back end:** PHP 8, Apache, SQLite through PDO prepared statements
- **Auth:** `password_hash` / `password_verify`, random session token in an HttpOnly, SameSite cookie
- **External data:** OpenStreetMap Overpass API, Nager.Date holiday API

## Run it locally

You need PHP 8 with `pdo_sqlite`, and the `sqlite3` command.

```bash
git clone https://github.com/Yugo25/common-table.git
cd common-table
php setup_db.php                                  # create the tables
sqlite3 includes/app.db < sql/seed_places.sql     # load places near campus
php -S localhost:8000
```

Open http://localhost:8000 and register with any address ending in `@mail.mcgill.ca`. No email is sent.
To use `admin.html`, put your address in `includes/config.php` first.

## Known limitations

- Email addresses are not verified, so anyone can register with a McGill-style address.
- When many people join at the same instant, some get a server error instead of "Group is full". The seat limit still holds.
- There are no automated tests yet.

## Credits

- Two teammates built the rest: accounts, Eat & Drink and admin; and favorites. Each source file is labelled with its author (teammates as "Teammate A" and "Teammate B").
- Place data © [OpenStreetMap contributors](https://www.openstreetmap.org/copyright), under the ODbL.
- Icons from [Bootstrap Icons](https://icons.getbootstrap.com) (MIT). Font: Source Sans 3.
