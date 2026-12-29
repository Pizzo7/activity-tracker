# Applications Support Activity Tracker

A web app for an applications support team. The team shares one daily list of activities, records what was done, and hands over unfinished work to the next shift.

## What it does

| Requirement | How the app meets it |
|---|---|
| Input daily activities | An admin adds an activity once, and it appears on the board every day. |
| Update an activity to done or pending, with a remark | Every person can save an update. A pending update must have a remark, so the next person knows why. |
| Capture who made the update and when | The person comes from the login, never from the form. The time is saved with each update. |
| Daily view of all updates, for handover | The daily board shows each activity's status, then every update of the day with the person's name, job title, staff ID and phone. |
| Report on histories over a custom period | The report filters by any two dates, activity, person and status, and downloads as a CSV file. |
| A quick overview (extra) | The dashboard shows today's numbers, what needs attention and how the last 7 days went. |
| Authentication | People log in with email and password. There is no public registration; an admin creates the accounts. |

## Who can do what

| | Support staff | Admin |
|---|---|---|
| Use the daily board and the reports | Yes | Yes |
| Add, edit and switch off activities | No | Yes |
| Add, edit and switch off staff accounts | No | Yes |

The server checks these permissions on every request. Hiding a button is not the protection.

## Technology, and why

| Choice | Reason |
|---|---|
| Laravel 13 (PHP 8.4 or newer) | It comes with tested login, validation and database tools, so the code can focus on the activities. |
| Livewire 4 and Flux UI | Pages update without a reload, while the logic stays in PHP. There is no separate front-end app to maintain. |
| Tailwind CSS 4 | One set of colours and sizes keeps every page consistent. |
| MySQL 8 | The data is made of related records (people, activities, updates), and the database itself protects those links. |
| Pest, Larastan and Pint | They test the behaviour, find type mistakes and keep one code style. |

## Set it up on your computer

You need PHP 8.4 or newer, Composer, Node.js 22 or newer, and MySQL 8.

```bash
git clone https://github.com/Pizzo7/activity-tracker.git
cd activity-tracker
composer install
npm install
```

Copy `.env.example` to `.env`. Create an empty MySQL database, then put its details in `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=activity_tracker
DB_USERNAME=your-username
DB_PASSWORD=your-password
```

Create the secret key, the tables and the demo data. Then build the pages and start the app:

```bash
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Open http://localhost:8000.

### Email, for "Forgot password"

Without email settings, Laravel writes each email to `storage/logs/laravel.log` instead of sending it. To send real email, put the details of your email service in `.env`:

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-password
MAIL_FROM_ADDRESS=your-email@example.com
```

### Demo accounts

| Email | Type |
|---|---|
| admin@example.com | Admin |
| ama@example.com | Support staff |
| kofi@example.com | Support staff |

The password for all three is `Password#2026`. These accounts are for demonstration only. Remove them before real use.

## Run the checks

```bash
composer test
```

This checks the code style and the types, then runs the tests.

## How the data is organised

- **activities**: the kinds of work, such as "Check SMS gateway connectivity".
- **activity_updates**: one row for every update, with the activity, the person, the day it belongs to, the status and the remark.
- **users**: the staff, with their staff ID, phone, job title and role.

The status of an activity on a day is not stored anywhere. It is worked out from the last update of that day, so the status and the history can never disagree.

## Design decisions

- **Updates are only ever added.** The app never changes or deletes one. If Ama marks an activity pending and Kofi later marks it done, both stay. This gives accountability, honest reports and a clear handover.
- **Activities are shared, not assigned.** Work passes between shifts, so it must not wait for one person to come back.
- **Pending work never disappears.** It is carried to the next day, however old it is. If an admin switches off an activity that is still pending, it stays on the board, marked "Switched off", until someone finishes it.
- **Nothing with history is deleted.** Activities and staff are switched off instead, so old reports stay complete.
- **An update stores two dates.** `work_date` is the day the work belongs to, and `created_at` is the moment it was saved. A night shift can finish yesterday's list after midnight.
- **Only today and yesterday can be updated.** Older days are read-only, so nobody can rewrite the past.

## Known limits

- The report lists updates. An activity that nobody updated on a day has no row in the report, but the daily board for that day shows it as pending.
- If an activity is renamed, old reports show the new name.
- A person's job title and phone are shown as they are today, not as they were when the update was made.
- All times use one time zone, UTC, which is the same as Ghana time.

## Author

Dzineli Sampson Wovenu
