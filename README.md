# SafeSpace

A pseudonymous mental-health support platform for university students in Kenya. Students use aliases, never names, and get support in three ways:

- **Peers:** support rooms, one-to-one peer chat, trained peer supporters and mentors.
- **Counsellors:** ask for a counsellor or book a session (video, phone or in person), private counselling chat, "Ask a counsellor".
- **Tools:** mood check-ins, a private journal, coping toolbox, safety plan, guided programmes, calm tools and an offline safety kit.

Around that core: wellness events (students can post their own, with posters and moderator approval), a help directory of real Kenyan helplines, hospitals and clinics, an optional emergency contact, admin reports and insights, a peer supporter academy, accessibility settings and a Kiswahili (beta) interface.

Final-year project, BSc Information Technology, Mount Kenya University.

## Stack

Laravel 13, PHP 8.3 or newer, Blade views, SQLite for local development, Pest tests. Developed on Windows with Laravel Herd.

## Run it

```
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve        (or open it through Herd)
```

Add to `.env`:

```
APP_TIMEZONE=Africa/Nairobi
DEMO_CONTACT_PHONE=           # your own number, for the emergency-contact demo (never committed)
```

Run the tests with `php artisan test`.

## Demo accounts (password `password`)

| Alias | Role |
|---|---|
| DemoStudent | Student |
| DemoPeerSupporter, DemoMentor | Peer supporter, mentor |
| DemoCounsellor, DemoCounsellor2, DemoCounsellor3 | Counsellors, each with a profile and weekly hours |
| DemoModerator | Moderator |
| DemoAdmin | Admin |

`php artisan migrate:fresh --seed` resets the demo to a clean state at any time.

## Privacy rules the code enforces

- Pseudonymity only. SafeSpace never claims absolute anonymity.
- Roles are checked on the server for every request.
- Journals, mood notes, safety plans, counselling content and peer chats are encrypted. Moderators and admins have no access to them.
- Contact details are blocked in public posts, events and chats.
- Anything a staff member looks at that belongs to a student (emergency contact, a session phone number) is recorded and shown to the student under "Who has seen my data".
- Reports and insights show totals only. Figures from fewer than 10 students are hidden.
- No diagnosis anywhere. Safety levels are routing levels only.

## Things to review before any real use

These are written as editable settings or seed data, not hard-coded:

- `config/academic_calendar.php`: placeholder key dates.
- `config/training.php` and `config/programmes.php`: draft academy and programme wording (needs counsellor review).
- `config/safespace.php`: limits and defaults (chat retention, booking rules, minimum group size).
- Safety word list: development test words only.
- Help directory entries: each shows its source and date checked. Re-check them regularly. Admins can edit them under Admin, Help entries.
- Campus names: placeholders until the real list is confirmed.

## Structure

`app/Http/Controllers` request handling, grouped by who uses it (`Admin`, `Counsellor`, `Moderation`, `Settings`). `app/Services` business logic (safety screening, reports, insights, slot finding). `app/Models` data. `database/seeders` demo and public-directory data. `tests/Feature` Pest tests, one file per feature, including a smoke test that opens every page against the demo data.

## Roadmap

Multi-university onboarding, per-campus counselling teams, country-aware help resources, native-speaker review of Kiswahili, a usability study with students, and a data protection review.
