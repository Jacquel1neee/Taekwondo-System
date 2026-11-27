# Taekwondo Tournament System

Real-time competition management for Taekwondo tournaments. Built with Laravel 13, Livewire 3, Laravel Reverb and Tailwind CSS.

It supports:

- **Sparring (GTF rules)**: judges add 1 point per valid technique, majority decision, warnings and fouls deducted by the Chef, Golden Kick and disqualification decided by the Chef. Every action is recorded in an audit log.
- **Pattern / Poomsae**: judges choose an overall score from the allowed list, with Top 3 ranking and playoff detection.
- **Multiple rings** running at the same time, each with its own Chef console, judge PIN, scoreboard and TV display.
- **Public TV display** at `/display/ring/{id}` for projectors.

## Requirements

- PHP 8.3 or newer, with `pdo_sqlite`, `mbstring`, `openssl` and `curl`
- Composer 2
- Node.js 20.19+ or 22.12+, with npm
- SQLite (the default database, no separate server needed)

## Setup

```bash
# 1. Clone and enter the project
git clone https://github.com/Jacquel1neee/Taekwondo-System.git
cd Taekwondo-System

# 2. Install PHP and JavaScript dependencies
composer install
npm install

# 3. Create the environment file and application key
cp .env.example .env
php artisan key:generate

# 4. Create the SQLite database file (git ignores it, so it is missing after cloning)
touch database/database.sqlite

# 5. Generate Reverb credentials and paste them into .env
php -r "echo 'REVERB_APP_ID=', random_int(100000, 999999), PHP_EOL, 'REVERB_APP_KEY=', bin2hex(random_bytes(10)), PHP_EOL, 'REVERB_APP_SECRET=', bin2hex(random_bytes(16)), PHP_EOL;"

# 6. Set the Chef login email in .env (comma-separated for several Chefs)
#    CHEF_EMAILS=chef@example.com

# 7. Create the tables and load test data
php artisan migrate:fresh --seed

# 8. Build the frontend assets
npm run build
```

### Chef password

Seeding creates the Chef account from `CHEF_EMAILS` (default `chef@example.com`) with a **random password, printed once in the console**. Copy it, or set your own:

```bash
php artisan tinker --execute="App\Models\User::where('email','chef@example.com')->update(['password'=>Illuminate\Support\Facades\Hash::make('your-strong-password')]);"
```

Do not keep weak passwords outside local testing.

## Running

Start these in separate terminals:

```bash
php artisan serve            # Web app at http://localhost:8000
php artisan reverb:start     # Realtime server on port 8080
npm run dev                  # Vite dev server (or run npm run build once instead)
```

If you change `REVERB_*` or `VITE_*` values in `.env`, run `npm run build` again, because the frontend reads them at build time.

## Pages

| Page | URL | Who can open it |
|---|---|---|
| Chef login | `/chef/login` | Chef accounts listed in `CHEF_EMAILS` |
| Chef console | `/chef/ring/{ringId}` | The Chef assigned to that ring |
| Judge check-in | `/judge/join` | Anyone with the ring PIN |
| Judge panel | `/judge/panel/{ringId}` | Approved judges only |
| TV display | `/display/ring/{ringId}` | Public, fullscreen 16:9 |

Seed data creates **Ring 1** (Sparring) and **Ring 2** (Pattern), both assigned to the Chef account.

## Quick walkthrough

1. Log in as the Chef and open `/chef/ring/1`.
2. Click **Generate PIN**.
3. On other devices, open `/judge/join` and enter the PIN and a name. Each judge needs their own browser or device, because one browser shares one judge session.
4. The Chef clicks **Approve**, and the judge's screen moves to the panel automatically.
5. The Chef clicks **Start**. Judges add points, and the scoreboard and TV display update live.
6. **End Match**, then judges may add final points, then **Confirm Result** locks the match. Then **Next Match**.

## Testing

```bash
php artisan test         # Feature tests (in-memory SQLite)
vendor/bin/pint --test   # Code style check
npm run build            # Frontend build
```

## Project notes

- Tournament rules are in `config/tournament.php`. Each bout selects a rule key (`sparring_gtf` or `pattern_gtf`). Judge counts are set with `GTF_SPARRING_JUDGES` and `GTF_PATTERN_JUDGES`.
- All match state is stored in the database, not in the cache, so restarting the server does not lose the current match.
- Every judge and Chef action is written to the `match_actions` audit table.
- No queue worker is needed: broadcast events are sent immediately (`ShouldBroadcastNow`).
- Before a real tournament, test on the actual phones and projector, and change all default passwords.
