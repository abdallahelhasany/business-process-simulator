# Business Process Simulator

Define a business process as ordered steps (name, parallel servers, service-time range), simulate N cases through it, and see where work piles up: average service time, average wait before each step, queue length and server utilization per step, the bottleneck with a written explanation, a timeline per case, and what-if re-runs compared side by side.

Laravel 13, PHP 8.3, SQLite for the demo (migrations are MySQL compatible), hand-written stylesheet in `public/css/app.css`, no build step.

## Run it

    composer install
    cp .env.example .env && php artisan key:generate
    touch database/database.sqlite
    php artisan migrate --seed
    php artisan serve

Sign in with `demo@example.com` / `password`. The seed creates a loan application process with a single-analyst credit check, a baseline run, a what-if with a second analyst, and a quiet-hours run.

    php artisan test

## How the simulation works

`App\Simulation\SimulationEngine` is a plain PHP class with no framework or database dependency.

- Steps form a tandem queue. Each step has `capacity` identical servers and one first-come-first-served line.
- Cases arrive as a Poisson process at the given rate per hour (exponential gaps). A rate of zero or less means every case is ready at time zero.
- Service time is uniform between the step's fastest and slowest time.
- Randomness comes from `SeededRandom` (Mulberry32 in explicit 32 bit arithmetic), so a seed reproduces a run on any platform. The seed is saved on each run.
- One uniform number is drawn per case and step, whatever the capacity. A what-if therefore sees the same arrivals and the same work, and any difference between two runs comes from the change you made.
- Steps are processed in order. For each step, cases are served in the order they became ready, each taking the server that frees up first.

Per step it reports average service time, average wait before the step, longest wait, average queue length (total waiting time divided by run length), peak queue length, and utilization (busy time divided by servers times run length).

The bottleneck is the step with the highest utilization (ties go to the longer average wait). The explanation names its utilization, waits, peak queue, share of all waiting time and, when the arrival rate is known, the offered load (arrival rate times mean service time divided by capacity). If cases never queued, the run says there is no real bottleneck at that load.

## What-if and comparison

`RunWhatIf` copies a saved run, changes server counts, and re-runs with the same seed, case count, arrival rate and service ranges. Runs and per-step stats are stored, so `RunComparison` is a SQL join between the two runs' stats: throughput, average and longest total time, per-step deltas, and whether the bottleneck moved.

## Layout

- `app/Simulation` engine, random generator, bottleneck analyzer
- `app/Actions` `SaveProcess`, `RunSimulation`, `RunWhatIf`
- `app/Services/RunComparison.php` comparison query
- `app/Policies` owners only
- `tests/Unit/SimulationEngineTest.php` engine in isolation, `tests/Feature/SimulatorTest.php` HTTP and persistence

Limits: up to 2000 cases and 12 steps per run, up to 50 servers per step. Times are in minutes.

Abdallah Elhasany | عبدالله الحسني
