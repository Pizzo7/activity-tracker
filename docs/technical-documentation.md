# Technical documentation

**Applications Support Activity Tracker**, by Dzineli Sampson Wovenu

This document explains the problem, what the system must do, how it is designed and built, and why it is built that way. To install or deploy the app, see the [README](../README.md).

## Contents

1. [The problem](#1-the-problem)
2. [The solution](#2-the-solution)
3. [Users and permissions](#3-users-and-permissions)
4. [Functional requirements](#4-functional-requirements)
5. [Non-functional requirements](#5-non-functional-requirements)
6. [Architecture](#6-architecture)
7. [Database design](#7-database-design)
8. [Main design decisions, and why](#8-main-design-decisions-and-why)
9. [How each feature works](#9-how-each-feature-works)
10. [Security](#10-security)
11. [User interface](#11-user-interface)
12. [Testing and code quality](#12-testing-and-code-quality)
13. [Deployment](#13-deployment)
14. [Known limits and next steps](#14-known-limits-and-next-steps)

---

## 1. The problem

An applications support team repeats the same checks every day, for example "Compare daily SMS count with SMS count from logs". Several people share this work, and it passes from one shift to the next.

Without one shared record, these questions are hard to answer:

- What still has to be done today, and which part of it is mine?
- Who did this check, and at what time?
- Why is this work not finished, and who knows more about it?
- What happened last week, or last month?

The most dangerous moment is the **handover**. When one shift leaves and the next one starts, unfinished work can be forgotten.

## 2. The solution

The app gives each group of colleagues one shared list for each day.

1. An admin adds an activity **once** and chooses the **job title** that does this work. It then appears every day on the list of those people.
2. During the day, anyone with that job title marks an activity as **done** or **pending**, with a remark.
3. The app saves who did it and when. It takes both by itself, so nobody can type another name or time.
4. Work that is still pending **moves to the next day** with its remark, until someone finishes it.
5. Reports show the full history between any two dates.
6. The logs show an admin everything that everyone did in the app.

![The dashboard, with today's numbers, the work that needs attention and the last 7 days](images/dashboard.webp)

## 3. Users and permissions

There are two roles.

| Action | Support staff | Admin |
|---|:---:|:---:|
| See and update the activities of their own job title, and those for everyone | Yes | Yes |
| See and update the activities of **all** job titles | No | Yes |
| See the dashboard, the daily board, the reports and their own notifications | Yes | Yes |
| Change their own phone number, password and two-factor login | Yes | Yes |
| Add, edit, switch off and delete activities | No | Yes |
| Add, edit and switch off people, and send them a new password | No | Yes |
| Manage the list of job titles | No | Yes |
| See the logs of everyone | No | Yes |

Two things decide what a person can do:

- The **role** decides which pages and buttons they have.
- The **job title** (such as "Systems Administrator") decides which activities they see.

## 4. Functional requirements

### Required by the assignment

| No. | Requirement | How the app meets it | Main code |
|---|---|---|---|
| FR1 | Input the daily activities | Admins add activities on the Activities page and choose the job title that does the work. Each one appears every day on the board of those people. | [`ManageActivities`](../app/Livewire/Activities/ManageActivities.php) |
| FR2 | Update the status to done or pending, with a remark | An update window on the daily board. A pending update must have a remark. | [`DailyBoard`](../app/Livewire/DailyBoard.php) |
| FR3 | Capture the details of the person who updates, and the time | The person comes from the login and the time from the server. The board shows the name, job title, staff ID and phone. | [`ActivityUpdate`](../app/Models/ActivityUpdate.php) |
| FR4 | Show all updates of a day, for handover | The daily board shows the list with its status, then every update of that day. Pending work from earlier days is included. | [`DailyBoard`](../app/Livewire/DailyBoard.php) |
| FR5 | Report on activity histories over a custom period | Any two dates, with a search, filters for job title and status, and a CSV download. | [`ActivityReport`](../app/Livewire/Reports/ActivityReport.php) |
| FR6 | Authenticate users | Login with email and password. Every page needs a login. | [`FortifyServiceProvider`](../app/Providers/FortifyServiceProvider.php) |

### Added because daily use needs them

| No. | Feature | The problem it solves |
|---|---|---|
| FR7 | Details page for each activity | The tables stay short, and the whole story of an activity is in one place. |
| FR8 | Activities by job title | An organisation can have very many activities. People see only the work that is theirs. |
| FR9 | Dashboard | The state of the day is clear in a few seconds. |
| FR10 | Notifications | People hear about unfinished work without searching for it. |
| FR11 | Staff management | An admin controls who can log in. There is no public registration. |
| FR12 | Login details by email, and a password change at the first login | A new employee gets access quickly, but the admin never knows their final password. |
| FR13 | "Forgot password" by email | People can get back in without waiting for an admin. |
| FR14 | Two-factor login | A stolen password alone is not enough to log in. Each person can switch it on. |
| FR15 | Logs for admins | Everything that everyone did is in one list, with the person and the time. |
| FR16 | List of days without an update | A report also shows what was **not** done. |
| FR17 | "Are you sure?" window | It prevents mistakes with actions that take something away. |

## 5. Non-functional requirements

| Quality | What was done |
|---|---|
| **Security** | Permissions are checked on the server for every request. Passwords are hashed, login attempts are limited, and sessions end after 2 hours without use. See [section 10](#10-security). |
| **Accountability** | The app only adds updates and log lines. It never changes or deletes one. The database refuses to delete a person or an activity that has history. |
| **Reliability** | An update and its notifications are saved together or not at all. If an email fails, the admin sees the login details on the screen instead. |
| **Performance** | Indexes for the daily board and the reports, long lists divided into pages, and related records loaded together. The CSV file is written in parts, so a long report does not fill the memory. |
| **Usability** | Simple words, clear messages after each action, and a layout for phones as well as computers. |
| **Accessibility** | Buttons that show only an icon also have a name for screen readers. A status is always written as a word, never shown by colour alone. |
| **Maintainability** | Small methods with clear names, comments that explain why, one code style, and automatic checks. |
| **Testability** | More than 200 automatic tests that need no MySQL server and no internet. |
| **Portability** | All settings come from the environment, so the same code runs on a laptop and on a server. |

## 6. Architecture

### Overview

The app is a **monolith**: one Laravel application with one database. The browser gets ready-made HTML, and Livewire refreshes only the part of the page that changed.

```mermaid
flowchart LR
    Browser["Browser<br>(computer or phone)"]

    subgraph App["Laravel application"]
        Middleware["Middleware<br>login, account, session"]
        Livewire["Livewire components<br>one for each page"]
        Actions["Actions<br>tell the team, write CSV"]
        Models["Models<br>data and its rules"]
    end

    DB[("MySQL")]
    Mail["Resend<br>email service"]

    Browser -- "HTTPS" --> Middleware --> Livewire
    Livewire --> Actions --> Models
    Livewire --> Models
    Models --> DB
    Livewire -- "login details" --> Mail
```

### Why a monolith?

This is an internal tool for one organisation. One application is easier to build, test, deploy and understand than a separate front end and API. It also keeps the rules in one place. If a mobile app is needed later, an API can use the same models and actions.

### The parts of the code

| Folder | Its job |
|---|---|
| `routes/` | Which address opens which page, and who may open it |
| `app/Http/Middleware/` | Checks that run before a page opens |
| `app/Livewire/` | One class for each page: what it shows and what its buttons do |
| `app/Listeners/` | Writes sign-ins in the logs |
| `app/Models/` | The data, its relationships and its rules |
| `app/Actions/` | Tasks with one purpose, such as `TellTheTeam` |
| `app/Concerns/` | Small pieces that several pages share |
| `app/Notifications/` | The messages in the app and by email |
| `resources/views/` | The HTML of the pages |
| `database/migrations/` | The structure of the database, step by step |
| `tests/` | The automatic tests |

### What happens before a page opens

```mermaid
flowchart TD
    A["Request"] --> B{"Logged in?"}
    B -- No --> L["Login page"]
    B -- Yes --> C{"Account switched on?"}
    C -- No --> L
    C -- Yes --> D{"Used in the last 2 hours?"}
    D -- No --> L
    D -- Yes --> E{"Own password chosen?"}
    E -- No --> P["Choose your password"]
    E -- Yes --> F{"Role may open this page?"}
    F -- No --> X["403: not allowed"]
    F -- Yes --> G["The page opens"]
```

This shows the rules, simplified. In the code, each rule is a small class in `app/Http/Middleware/` or a permission in [`AppServiceProvider`](../app/Providers/AppServiceProvider.php).

### Technology, and why

| Choice | Why | What else was possible |
|---|---|---|
| **Laravel 13** | Login, validation, database and test tools are included and well tested. | Plain PHP would need all of this written by hand, with more risk. |
| **Livewire 4** | Pages react without a reload, while the logic stays in PHP. | React or Vue would need an API and a second set of rules to maintain. |
| **MySQL** | The data has clear relationships, and the database can protect them. | PostgreSQL would also fit. A document database would not protect the links between records. |
| **Flux UI and Tailwind CSS** | Accessible building blocks and one set of colours and sizes. | Hand-made components would take longer. |
| **Fortify** | Tested code for login, password reset and two-factor login. | Writing login code yourself is a common cause of security problems. |
| **Resend** | It sends email over HTTPS, so it also works on hosts that block SMTP. | Any SMTP server works too, by changing the settings. |

## 7. Database design

```mermaid
erDiagram
    JOB_TITLES |o--o{ USERS : "describes"
    JOB_TITLES |o--o{ ACTIVITIES : "does"
    USERS |o--o{ ACTIVITIES : "adds"
    USERS ||--o{ ACTIVITY_UPDATES : "makes"
    ACTIVITIES ||--o{ ACTIVITY_UPDATES : "has"
    USERS ||--o{ LOG_ENTRIES : "makes"
    USERS ||--o{ NOTIFICATIONS : "receives"

    USERS {
        bigint id PK
        string name
        string email UK
        string staff_id UK
        string phone
        bigint job_title_id FK
        string role "admin or support"
        boolean is_active
        string password "hashed"
        timestamp temporary_password_until
    }
    JOB_TITLES {
        bigint id PK
        string name UK
    }
    ACTIVITIES {
        bigint id PK
        string title UK
        text description
        bigint job_title_id FK "empty means everyone"
        boolean is_active
        timestamp switched_off_at
        bigint created_by FK
    }
    ACTIVITY_UPDATES {
        bigint id PK
        bigint activity_id FK
        bigint user_id FK
        date work_date
        string status "pending or done"
        text remark
        timestamp created_at
    }
    LOG_ENTRIES {
        bigint id PK
        bigint user_id FK
        string area "staff, accounts and so on"
        text description
        timestamp created_at
    }
    NOTIFICATIONS {
        uuid id PK
        bigint notifiable_id
        text data
        timestamp read_at
    }
```

The diagram shows the main columns. Laravel's own tables (sessions, cache, jobs and password resets) are left out.

### Rules in the database

- **Unique** values: a person's email and staff ID, an activity title and a job title.
- **No deleting with history**: the database refuses to delete an activity or a person that has updates, or a job title that a person or an activity still has.
- **Indexes** on `(work_date, activity_id)` and `(activity_id, work_date)`. The first one helps the reports and the daily board. The second one quickly finds the last update of each activity.

### Two dates on every update

- `work_date` is the **day the work belongs to**.
- `created_at` is the **moment it was saved**.

A night shift can finish yesterday's list at 00:30. The update then belongs to yesterday, but the real time is still visible.

## 8. Main design decisions, and why

### Updates are only added, never changed

If Ama marks an activity pending and Kofi later marks it done, both updates stay. A mistake is corrected with a new update. This gives a complete and honest history, which is the main purpose of the app.

*The other way:* one status field on the activity. It is simpler, but each change would erase the one before it, and requirements FR3 to FR5 would be impossible.

### The status is worked out, not stored

The status of an activity on a day is its last update of that day. No update means pending. Because the status is not saved a second time, it can never disagree with the history.

### Activities belong to a job title, not to one person

An organisation can have hundreds of activities, and a data scientist has no use for the list of a platform engineer. So each activity belongs to **one job title**, or to **everyone** when the whole team shares the work.

It is not given to one person, because work passes between shifts and must not wait for someone to come back. Everyone with the same job title can continue it, and the history shows who did.

The rule is in one place: `visibleTo()` in [`Activity`](../app/Models/Activity.php). The daily board, the dashboard, the reports and the CSV file all use it, and notifications follow the same rule. So the work of others is not only hidden from the screen: the server refuses it.

*The other way:* a separate list of categories. It would need a second list to maintain and to connect to people, while the job titles already say who does what.

### Pending work never disappears

It stays on the board until someone marks it done, however old it is. This is true even if an admin switches the activity off.

### Only today and yesterday can be updated

Yesterday stays open for the night shift. Older days are read-only, so nobody can rewrite the past.

### Things are switched off, not deleted

Old reports need the people and activities in them. Only an activity that was added by mistake and **never updated** can be deleted.

### A staff ID is fixed after the first update

The staff ID stands next to every update, so changing it later would confuse old reports. Until then, an admin can correct a typing mistake.

### Only admins change names

The name shows who did the work. Staff can change only their own phone number.

## 9. How each feature works

### Daily board

![The daily board, with a filter, a search and the status of each activity](images/daily-board.webp)

The board shows an activity on a day if at least one of these is true:

1. It was already added by that day, and was still switched on at the end of it.
2. Someone updated it on that day.
3. It was left pending before that day.

The third rule is the handover rule. All three are in one place: `scopeForDay()` in [`Activity`](../app/Models/Activity.php). The dashboard uses the same rule, so the two pages always agree.

Pending activities come first. A search and a filter (all, pending or done) make a long list short. Below the list are all updates of the day, with the person's name, job title, staff ID and phone, so the next shift knows whom to call.

### Saving an update

![The window to update an activity](images/update-form.webp)

```mermaid
sequenceDiagram
    actor Person
    participant Board as DailyBoard
    participant Team as TellTheTeam
    participant DB as MySQL

    Person->>Board: Save (status and remark)
    Board->>Board: Has a new day started?
    Board->>Board: Is this day still open?
    Board->>DB: Has a colleague updated it meanwhile?
    Board->>Board: Is the form correct?
    Board->>DB: Start a transaction
    Board->>DB: Add a new update
    Board->>Team: Is this news?
    Team->>DB: Add the notifications
    Board->>DB: Finish the transaction
    Board-->>Person: "Update saved"
```

Two of these checks prevent quiet mistakes:

- **The page was left open overnight.** The board moves to the new day and asks the person to check before saving.
- **A colleague was faster.** The app says, for example, "Kofi Mensah marked this done at 14:05", and asks the person to press Save again if their update is still right.

The board refreshes every 30 seconds, so everyone sees the same state.

### Dashboard

It answers three questions: how is today going, what needs attention, and how was the last week? Work left from earlier days comes first. A click on an activity opens the board and highlights that activity.

### The details of an activity

![The details page of one activity](images/activity-details.webp)

The tables show only a summary: the title, a short text, the status and the last update. A click on a row opens the details page, with the full instructions, the job title, who added it, today's status, the totals and the **whole history** with the details of each person.

A click on an update in a report opens the page of the history that holds it, and marks it. So a long history stays easy to use.

The code is in [`ShowActivity`](../app/Livewire/Activities/ShowActivity.php). People can open only the activities they may see.

### Reports

![The reports page, with a search, a job title, two dates and a status](images/reports.webp)

- Choose any two dates. The page starts with the last 7 days.
- Search by activity, remark, name or staff ID, and filter by job title and by status. The job title is the one of the activity, not of the person.
- The filters are in the page address, so a report can be shared as a link with a colleague.
- The table, the totals and the CSV file all use the same query (`results()`), so they always match.
- "Days without an update" lists the days when an activity was on the list but nobody updated it.
- In the CSV file, a remark that looks like an Excel formula is changed to plain text, so it cannot run on someone's computer.

### Activities

![The activities page for admins](images/activities.webp)

The newest activity comes first. For each new activity, the admin must choose a job title or "Everyone". Admins can search, filter by job title, by date added and by on or off, and change the order. The list shows 10 activities on a page. The page also shows the latest admin changes.

### Staff and job titles

![The staff page for admins](images/staff.webp)

Admins can search and filter people, and add or edit them. Every person must have a job title, because it decides which activities they see. The job titles have their own page, with a search and the number of people and activities for each title. A click on a number opens that list. A title that is still in use cannot be removed.

![The job titles page for admins](images/job-titles.webp)

Admins cannot switch off their own account or change their own role, so the app always keeps at least one admin.

### Logs

![The logs page for admins](images/logs.webp)

The logs show **everything that everyone did**, newest first. An admin can search them, and filter by person, by date and by subject:

| Subject | What is written |
|---|---|
| **Work** | Every update: which activity, done or pending, and the remark. A click opens it on the details page. |
| **Activities, Staff, Job titles** | Everything an admin added, changed, switched off or deleted |
| **Accounts** | Signing in and out, wrong passwords and codes, new passwords, two-factor login, phone numbers and downloaded reports |

The updates are not copied into the logs. They stay in their own table, and the page joins both lists when it opens. So the logs and the reports can never disagree, and the logs are complete from the first day of the app.

The app only adds lines: no page can change or delete one. A password or a code is never written. The code is in [`Logs`](../app/Livewire/Logs.php), and sign-ins are written by [`LogSignIns`](../app/Listeners/LogSignIns.php).

The logs differ from the **reports**: a report is about the work, and everyone can use it for their own job title. The logs are about the people, so only admins see them.

### New employees: from "Add person" to their first login

Nobody can register by themselves. An admin creates each account, and the app sends the login details to the new employee by email.

```mermaid
sequenceDiagram
    actor Admin
    participant App
    participant Email as Email (Resend)
    actor New as New employee

    Admin->>App: Add person (name, email, staff ID, phone, job title, role)
    App->>App: Make a random temporary password (works for 3 days)
    App->>Email: Send the login details
    Email-->>New: "Your Activity Tracker account"
    New->>App: Log in with the temporary password
    App-->>New: "Choose your password" (no other page opens)
    New->>App: Type a new password twice
    App-->>New: The app opens
```

1. **The admin fills in the form.** There is no password box, because an admin must not choose or know another person's password.
2. **The app makes a temporary password** of 14 random letters and numbers. The database keeps only a hash of it, together with the time when it stops working.
3. **The employee gets an email** with their email address, the temporary password, a "Sign in" button and the date when the password stops working.
4. **They log in and must choose their own password.** Until they do, every other page sends them back to "Choose your password". The temporary password is not accepted as the new one.
5. **The app opens** on the page they wanted, or on the dashboard.

After this, only the employee knows the password. This matters for the whole app: an update really comes from the person whose name is on it.

| What can go wrong | What the app does |
|---|---|
| The email cannot be sent | The account is still created. The admin sees the temporary password **once** on the screen and passes it on. |
| The employee waits more than 3 days | The temporary password stops working. They use "Forgot password", or an admin sends a new one. |
| The employee cannot log in later | An admin clicks "Send a new password". The old password stops working at once, and the same steps start again. |

<img src="images/email.webp" alt="The email with the login details" width="420">

The main code is in [`ManageStaff`](../app/Livewire/Staff/ManageStaff.php) (create and send), [`TemporaryPassword`](../app/Notifications/TemporaryPassword.php) (the email), [`EnsurePasswordIsOwn`](../app/Http/Middleware/EnsurePasswordIsOwn.php) (keeps the other pages closed) and [`ChoosePassword`](../app/Livewire/Auth/ChoosePassword.php) (the new password).

### Forgot password

1. The person types their email address on the login pages.
2. The app sends an email with a link. The link works **once**, for **60 minutes**.
3. The person chooses a new password and logs in with it. The old one no longer works.

The page gives the same answer for every address: "If this email has an account, we have sent it a link." The email is sent after the page has answered, so the waiting time gives nothing away either. Nobody can use this page to find out who works here.

### How email was integrated

The app sends two emails: the login details and the "Forgot password" link. News about the work stays inside the app, so inboxes do not fill up.

| Part | How it works |
|---|---|
| **Service** | [Resend](https://resend.com), through Laravel's own mail system. The code does not depend on it: another service needs only other settings. |
| **Why Resend** | It uses HTTPS. Many hosts, including the plan used for the live site, block SMTP, the usual way to send email. |
| **Sender** | An address on a verified domain, so email apps can check that the message is real. |
| **Secret key** | `RESEND_API_KEY` is only in the settings of the server, never in the code. |
| **Design** | One layout for both emails, in [`resources/views/vendor/mail`](../resources/views/vendor/mail). The picture loads from the site, so the email has no attachment. If pictures are blocked, the name of the app is shown instead. |
| **Without an email service** | A temporary password is shown to the admin and never written to a log file. On a live site, "Forgot password" tells people to ask an admin. |

### Notifications

![The notifications page](images/notifications.webp)

People get a notification only about activities they may see, and only when:

- work is left **pending**,
- pending work is **finished**,
- an admin **adds** an activity.

An ordinary "done" sends nothing. If the app sent too much news, people would stop reading it. Notifications are removed after 30 days. Deleting one never touches the update itself.

### "Are you sure?"

![The window that asks before an account is switched off](images/ask-first.webp)

Actions that take something away ask first. "No" is selected, so pressing Enter by accident changes nothing. Actions that are easy to undo, such as switching something on, do not ask.

One window in the layout serves the whole app ([`are-you-sure`](../resources/views/components/are-you-sure.blade.php)). A button becomes safe by putting [`<x-ask-first>`](../resources/views/components/ask-first.blade.php) around it.

## 10. Security

| Risk | Protection |
|---|---|
| Someone opens a page that is not for them | The route and the page both check the permission on the server. Hiding a button is not the protection. |
| Someone opens the activity of another job title with a changed request | The server looks only among the activities that this person may see, and answers "not found". |
| Someone makes themselves an admin with a changed form | `role` and `is_active` cannot be filled in from a form. Only the code sets them. |
| Someone saves an update in another person's name | The person always comes from the login. |
| Someone guesses passwords | At most 5 tries a minute for each email and network address. The two-factor code also has a limit of 5 tries a minute. Every wrong try for an existing account is in the logs. |
| Weak passwords | On a live site: at least 12 characters, with capital and small letters, a number and a symbol, and not in a known list of leaked passwords. |
| A stolen password | Two-factor login. A new password logs the person out on all other devices. |
| A person leaves the team | Switching off the account logs them out at their next click. |
| A computer is left open | The session ends after 2 hours without use. The automatic refresh does not count as use. |
| Someone tests which emails have an account | "Forgot password" gives the same answer for every email address. |
| SQL injection and scripts in a remark | Database values are sent separately from the query, and all text is escaped on the page. |
| Forged requests from another site | Laravel's CSRF token, and headers that stop other sites from showing the app inside theirs. |
| Passwords or keys in the code | Secrets exist only in the environment settings. Demo accounts on a live site need a private password. |
| Loss of data by mistake | Commands that empty the database are blocked in production. |

## 11. User interface

- **Simple words.** "Switch off" instead of "deactivate". Messages say what happened and to what: "Ama Owusu can no longer log in. Their history is kept."
- **One main colour.** Green is for the menu and the main buttons. Yellow is for pending work.
- **The important things first.** Pending before done, late work before new work, and the newest activity on top.
- **Phones.** Tables become simple lists, and the menu closes to one button.
- **Light and dark theme.** Each person chooses, or follows their device.
- **Return to your page.** After logging out and in again, a person goes back to the page they left, if they may still open it.

| Login | Phone |
|---|---|
| <img src="images/login.webp" alt="The login page" width="560"> | <img src="images/phone.webp" alt="The daily board on a phone" width="200"> |

## 12. Testing and code quality

```bash
composer test
```

This runs three checks:

| Tool | What it checks |
|---|---|
| **Pint** | One code style in every file |
| **Larastan** (level 7) | Type mistakes, found without running the code |
| **Pest** | More than 200 tests of what the app does |

The tests use a small database in memory, so they are fast. They cover the rules that matter most, for example:

- a pending update without a remark is refused,
- pending work appears the next day,
- a day older than yesterday cannot be changed,
- support staff cannot open the admin pages,
- nobody can see or update the activities of another job title,
- a link to an old update opens the right page of the history,
- the CSV file follows the search,
- the logs show the work, the changes and the sign-ins, and only to admins,
- a temporary password opens no page except "Choose your password".

GitHub Actions is set up to run the same checks on every push to `main` ([`tests.yml`](../.github/workflows/tests.yml)).

## 13. Deployment

```mermaid
flowchart LR
    Dev["Developer"] -- "git push" --> GitHub
    GitHub -- "new version" --> Railway
    subgraph Railway
        Web["Web service<br>Laravel"] --> DB[("MySQL")]
    end
    Web --> Resend["Resend (email)"]
    User["Team member"] -- "HTTPS" --> Web
```

1. A push to `main` starts a new deployment on Railway.
2. Railway installs the packages and builds the CSS and JavaScript.
3. `php artisan migrate --force` updates the tables and keeps the data.
4. Railway starts the new version.

The address `/up` answers when the app is running, so a host can check it.

These settings differ between computers and are never saved in the code:

| Setting | Purpose |
|---|---|
| `APP_ENV`, `APP_KEY`, `APP_URL` | The kind of environment, the secret key and the address |
| `DB_*` | The database connection |
| `MAIL_*`, `RESEND_API_KEY` | Email |
| `DEMO_PASSWORD` | A private password for the demo accounts, used once when the demo data is added |

The full steps are in the [README](../README.md#put-it-online).

## 14. Known limits and next steps

### Known limits

- The totals in a report count **updates**, and one activity can have several on the same day. The dashboard and the board count **activities**.
- If an activity is switched off and on again, the days in between show it as if it was on the list.
- Old reports show today's activity title, job title and phone number, not the ones from that day.
- If someone loses both their phone and their recovery codes, an admin cannot switch off two-factor login for them in the app.
- All times use one time zone, UTC, which is the same as Ghana time.
- "Updates are never changed" is a rule of the app. Someone with direct access to the database could still change a row.
- The logs show what people did, not which pages they only looked at.
- An activity has one job title or everyone, not two or three titles.
- When an activity moves to another job title, its history moves with it.

### Possible next steps

- Activities for certain days only, such as every Monday or once a month
- Several job titles for one activity
- A daily summary by email for the team lead
- Live updates with WebSockets instead of a refresh every 30 seconds, if the team grows
