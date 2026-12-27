# PeopleDesk: HR and employee management system

Employees clock in, ask for leave and read their payslips. HR manages people, attendance, leave and payroll.

**Built with:** PHP 8.3+, Laravel 13, MySQL, Blade, Bootstrap 5

![Payroll](docs/screenshot.png)

## Features

- Employees with code, department, salary, joining and leaving dates
- Clock in and clock out, with corrections by HR
- Leave requests with a yearly balance. HR approves or rejects them
- Monthly payroll with unpaid days, EPF and ETF, and a printable payslip
- Reports for employees, attendance and payroll, exported as PDF, Excel or CSV
- Admin, HR and employee roles

## How the code works

| Part | File | What it does |
| --- | --- | --- |
| Pay calculation | `app/Support/Payroll.php` | `calculate()` works out one month from three numbers. `run()` finds those numbers for each employee |
| Rates | `config/payroll.php` | EPF and ETF percentages |
| Days and hours | `app/Support/WorkTime.php` | Counts working days and hours |
| Employee screens | `app/Http/Controllers/SelfServiceController.php` | Clock, leave and payslips for yourself |
| HR screens | `app/Http/Controllers/HrController.php` | Leave decisions, attendance and payroll |
| Leave balance | `app/Models/Employee.php` | `leaveLeft()` |

Four decisions worth knowing:

1. **A payslip is a copy, not a calculation.** It stores the figures of that month, so a later salary change does not alter old payslips.
2. **Payroll can run twice.** People who already have a payslip for the month are skipped. The database also allows only one per person and month.
3. **Part months are handled.** Days before joining, after leaving and on unpaid leave are taken off. Leave that crosses into the next month is split.
4. **Nobody approves their own leave.** This also holds for HR and admins.

## Run it

You need PHP 8.3 or newer (with `pdo_mysql`, `gd`, `zip` and `intl`), Composer and MySQL.

```
composer install
cp .env.example .env
php artisan key:generate
```

Create a MySQL database called `peopledesk`. In `.env`, fill in `DB_USERNAME`, `DB_PASSWORD` and a `SEED_PASSWORD` of your choice. Then:

```
php artisan migrate --seed
php artisan serve
```

Open http://localhost:8000 and log in as `admin@example.com`, `hr@example.com` or `employee@example.com` with your `SEED_PASSWORD`. All sample data is made up.

## Tests

```
php artisan test
```

The tests use SQLite in memory (`pdo_sqlite`). The migrations and sample data were also run on MySQL 8.0.

## Limits

- Payroll has no income tax, overtime or allowances. The EPF and ETF rates are Sri Lanka's standard ones. Check them before real use.
- Working days are Monday to Friday. Public holidays are not taken into account.
- Night shifts that pass midnight are not supported.
