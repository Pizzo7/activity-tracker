# Applications Support Activity Tracker

A web app for an applications support team. The team shares one daily list of activities, records what was done, and hands over unfinished work to the next shift.

## What it does

| Requirement | How the app meets it |
|---|---|
| Input daily activities | An admin adds an activity once, and it appears on the board every day. |
| Update an activity to done or pending, with a remark | Every person can save an update. A pending update must have a remark, so the next person knows why. |
| Capture who made the update and when | The person comes from the login, never from the form. The time is saved with each update. |
| Daily view of all updates, for handover | The daily board shows each activity's status, with a filter and a search, then every update of the day with the person's name, job title, staff ID and phone. |
| Report on histories over a custom period | The report filters by any two dates and by status, searches by activity, remark, name or staff ID, and downloads as a CSV file. It also lists the days when nobody updated an activity. |
| A quick overview (extra) | The dashboard shows today's numbers, what needs attention and how the last 7 days went. |
| News from colleagues (extra) | The bell and the notifications page say when work is left pending, finished or added. |
| Authentication | People log in with email and password. There is no public registration; an admin creates the accounts. |

## Who can do what

| | Support staff | Admin |
|---|---|---|
| Use the daily board and the reports | Yes | Yes |
| Add, edit and switch off activities | No | Yes |
| Add, edit and switch off staff accounts, and keep the list of job titles | No | Yes |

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

Create an empty MySQL database called `activity_tracker`. Then copy `.env.example` to `.env` and put your MySQL username and password in it (`DB_USERNAME` and `DB_PASSWORD`).

Create the secret key, the tables and the demo data. Then build the pages and start the app:

```bash
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Open http://localhost:8000.

### Email

Email is used for "Forgot password" and to send new staff their login details. Without email settings, "Forgot password" writes its email to `storage/logs/laravel.log`, and the admin sees a new person's temporary password on the screen instead.

To send real email with [Resend](https://resend.com), which also works on hosts that block SMTP:

```
MAIL_MAILER=resend
RESEND_API_KEY=your-api-key
MAIL_FROM_ADDRESS=no-reply@your-verified-domain.com
```

Or use any mail server:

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

On your own computer, the password for all three is `Password#2026`. It works only when `APP_ENV` is `local` or `testing`, because everyone can read it here.

Adding the demo data is safe to repeat: it only fills an empty database, and never changes one that is already in use.

## Put it online

Run only this on every deployment. It updates the tables and keeps the data:

```bash
php artisan migrate --force
```

A new site is empty. Start it in one of two ways, once:

**For real use**, create one admin. The command asks for the details and does not show the password. That admin then signs in and adds the activities and all the other people.

```bash
php artisan app:create-admin
```

**For a demonstration**, add the demo data. First set `DEMO_PASSWORD` in the host's settings to a private password (at least 12 characters, with capital and small letters, a number and a symbol). Then run this once:

```bash
php artisan db:seed --force
```

## Run the checks

```bash
composer test
```

This checks the code style and the types, then runs the tests.

## How the data is organised

- **activities**: the kinds of work, such as "Check SMS gateway connectivity".
- **activity_updates**: one row for every update, with the activity, the person, the day it belongs to, the status and the remark.
- **users**: the staff, with their staff ID, phone, job title and role.
- **notifications**: one row for each person who gets one (the standard Laravel table).
- **job_titles**: the list of job titles that an admin keeps. A job title says what someone does; the role (admin or support staff) decides what they can do in the app.

The status of an activity on a day is not stored anywhere. It is worked out from the last update of that day, so the status and the history can never disagree.

## Design decisions

- **Updates are only ever added.** The app never changes or deletes one. If Ama marks an activity pending and Kofi later marks it done, both stay. A mistake is corrected with a new update. This gives accountability, honest reports and a clear handover.
- **Activities are shared, not assigned.** Work passes between shifts, so it must not wait for one person to come back.
- **Pending work never disappears.** It is carried to the next day, however old it is. If an admin switches off an activity that is still pending, it stays on the board, marked "Switched off", until someone finishes it.
- **Only you know your password.** A new person gets a temporary password by email. It works for 3 days, and they must choose their own before they can open any page. So an update really comes from the person whose name is on it.
- **A staff ID is fixed after the first update.** It stands next to every update in the history, so changing it later would confuse old reports. Until then, an admin can correct a mistake.
- **Not every update sends a notification.** Colleagues hear only when work is left pending, when pending work is finished, and when an activity is added. Notifications can be deleted, because they are only messages; the update itself stays.
- **Nothing with history is deleted.** Activities and staff are switched off instead, so old reports stay complete. An activity that was added by mistake and never updated can be deleted.
- **The app asks before it takes something away.** Switching someone or something off, deleting, sending a new password and turning off two-factor authentication open a "No / Yes" window first. Actions that are easy to undo, such as switching on, do not ask: when an app asks too often, people click "Yes" without reading.
- **Only admins change names.** The name shows who did the work, so staff can change only their own phone number.
- **The app warns before a mistake.** A page left open overnight moves to the new day before it saves. If a colleague updated the same activity while the form was open, the app says so first.
- **Admin changes are recorded.** The Activities and Staff pages show who changed what, but never a password.
- **An update stores two dates.** `work_date` is the day the work belongs to, and `created_at` is the moment it was saved. A night shift can finish yesterday's list after midnight.
- **Only today and yesterday can be updated.** Older days are read-only, so nobody can rewrite the past.

## Known limits

- The totals in the report count updates, and one activity can have several on the same day. The dashboard and the daily board count activities.
- If an activity is switched off and on again, the days in between show it as if it was on the list.
- If an activity is renamed, old reports show the new name.
- A person's job title and phone are shown as they are today, not as they were when the update was made.
- If someone with two-factor authentication loses both their phone and their recovery codes, an admin cannot switch it off for them in the app.
- All times use one time zone, UTC, which is the same as Ghana time.

## Author

Dzineli Sampson Wovenu
