# Real-World Projects with Laravel + React — Book Repository

The working project for every chapter of the book lives in this repository.

| Chapter | Project | Folder | Tag |
|---|---|---|---|
| 1 | QR Menu | `projects/01-qr-menu` | `chapter-01` |
| 2 | Digital Business Card SaaS | `projects/02-business-card` | `chapter-02` |
| 3 | Booking System | `projects/03-booking` | `chapter-03` |
| 4 | Repair Tracker | `projects/04-repair-tracker` | `chapter-04` |
| 5 | Invoicing and Bookkeeping | `projects/05-invoicing` | `chapter-05` |

More chapters are added as the English edition progresses.

## Running a project

```bash
cd projects/01-qr-menu
composer install
npm install
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
composer run dev
```

Open `http://localhost:8000` in your browser. Sign in with `test@example.com` / `password`.

Run the checks before you push:

```bash
php artisan test
npm run types:check
```
