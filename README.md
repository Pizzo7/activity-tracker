# Applications Support Activity Tracker

A web app for an applications support team. People with the same job title share one daily list of activities, record what was done, and hand over unfinished work to the next shift.

**[Open the live site](https://activity-tracker-production-5ff996e3.up.railway.app)** (the login details are shared privately)

**[Watch the demo video](https://drive.google.com/file/d/1Gfx7F2TGX0f-ilAHM8abFVDPI6AN3647/view?usp=sharing)** (3 minutes, with captions and no sound)

![The daily board, with a filter, a search and the status of each activity](docs/images/daily-board.webp)

The [technical documentation](docs/technical-documentation.md) explains the problem, the requirements, the architecture, the database, the design decisions, how each feature works, the security and the known limits.

## What it does

| Requirement | How the app meets it |
|---|---|
| Input daily activities | An admin adds an activity once and chooses the job title that does the work. It then appears on the board every day. |
| Update an activity to done or pending, with a remark | Every person can save an update. A pending update must have a remark, so the next person knows why. |
| Capture who made the update and when | The person comes from the login, never from the form. The time is saved with each update. |
| Daily view of all updates, for handover | The daily board shows each activity's status, with a filter and a search, then every update of the day with the person's name, job title, staff ID and phone. |
| Report on histories over a custom period | The report filters by any two dates, by job title and by status, searches by activity, remark, name or staff ID, and downloads as a CSV file. It also lists the days when nobody updated an activity. |
| The whole story of an activity (extra) | A click on a row opens a details page with the instructions, the totals and the complete history. |
| Only your own work (extra) | People see the activities of their job title and those for everyone. An admin sees everything and can filter by job title. |
| A quick overview (extra) | The dashboard shows today's numbers, what needs attention and how the last 7 days went. |
| Everything that everyone did (extra) | The logs show admins every update, every change and every sign-in, with the person and the time. |
| News from colleagues (extra) | The bell and the notifications page say when work is left pending, finished or added. |
| Authentication | People log in with email and password. There is no public registration; an admin creates the accounts. |

## Who can do what

| | Support staff | Admin |
|---|---|---|
| Use the daily board and the reports | For their own job title | For all job titles |
| Add, edit and switch off activities | No | Yes |
| Add, edit and switch off staff accounts, and keep the list of job titles | No | Yes |
| See the logs of everything that everyone did | No | Yes |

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

| Email | Type | Job title |
|---|---|---|
| admin@example.com | Admin | Support Team Lead |
| ama@example.com | Support staff | Applications Support Analyst |
| kofi@example.com | Support staff | Applications Support Analyst |
| esi@example.com | Support staff | Systems Administrator |

On your own computer, the password for all four is `Password#2026`. It works only when `APP_ENV` is `local` or `testing`, because everyone can read it here.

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

## Author

Dzineli Sampson Wovenu
