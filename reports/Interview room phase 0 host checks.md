# Interview room: Phase 0 host checks (gates G2 and G3)

These checks prove the cPanel host can run the background queue and talk to LiveKit and Anthropic. They need no SSH and **no application code changes**: every step is a cPanel setting, a cron job, or a one-off Artisan command run from a cron job.

- **Where:** the cPanel **test** deployment, not a live production site.
- **Who:** the account owner (Claude has no access to the host).
- **Time needed:** about 30 minutes, plus a few minutes' wait between steps.

Replace these placeholders throughout:

| Placeholder | Meaning | Example |
|---|---|---|
| `APP` | The Laravel folder on the host | `/home/marthire/marthire` |
| `PHP` | The CLI PHP 8.3 binary. Find it in cPanel → MultiPHP Manager, or under the cron PHP path | `/opt/cpanel/ea-php83/root/usr/bin/php` or `/usr/local/bin/php` |
| `HOST` | The test site's domain | `test.marthire.example` |
| `LKHOST` | The LiveKit Cloud project host (after creating the project) | `marthire-xxxx.livekit.cloud` |

**Running a one-off command without SSH.**
1. In cPanel → **Cron Jobs**, add a job for "Once per minute".
2. Enter the command.
3. After it has run once, delete it.

Each command writes its output to `APP/storage/logs/phase0.log`, which you can open in **File Manager**.

---

## Step 0: Before you start

1. **Confirm PHP 8.3 for cron.** Add this one-off cron job:
   ```
   PHP -v >> APP/storage/logs/phase0.log 2>&1
   ```
   The log must show `PHP 8.3.x`. The web PHP was confirmed as 8.3; this confirms that cron uses 8.3 too.
2. **Check the queue tables exist.** In phpMyAdmin, look for `jobs`, `job_batches` and `failed_jobs`. Migration `0001_01_01_000002_create_jobs_table` creates them, so they should already be there.
3. **Check the cache store.** `CACHE_STORE` in the host's `.env` should be `database` (the default). The scheduler's `withoutOverlapping()->onOneServer()` locks need it.

> **Important side effect.** The test host currently has `QUEUE_CONNECTION=sync`, so queued work runs inside the web request. These classes already implement `ShouldQueue`:
> - verification, welcome and security-challenge emails;
> - interview emails and workflow notifications;
> - account-deletion warnings and file purges;
> - Workable submission and sync;
> - several notifications.
>
> After you switch to `database` (Step 1), **these only run while the cron worker runs.** If the worker cron is missing or failing, sign-up verification emails stop being sent. Keep the worker cron in place for as long as `QUEUE_CONNECTION=database` is set.

## Step 1: Switch the test host to the database queue (G2)

1. Edit `APP/.env`: set `QUEUE_CONNECTION=database`.
2. Add a one-off cron job to clear the cached config:
   ```
   cd APP && PHP artisan config:clear >> storage/logs/phase0.log 2>&1
   ```
3. Add the **permanent** worker cron, set to run every minute:
   ```
   cd APP && PHP artisan queue:work database --stop-when-empty --max-time=55 --tries=3 --backoff=10 --sleep=3 >> storage/logs/queue-cron.log 2>&1
   ```
   `--stop-when-empty` and `--max-time=55` make each run finish before the next one starts.
4. Keep the existing `schedule:run` cron exactly as it is.

## Step 2: Prove that jobs run, retry and fail visibly (G2)

Add these as **one-off** cron jobs, one at a time.

1. **A job that succeeds:**
   ```
   cd APP && PHP artisan tinker --execute="dispatch(function () { logger()->info('phase0: queue ok at '.now()); });" >> storage/logs/phase0.log 2>&1
   ```
   **Pass:** within 2 minutes, `storage/logs/laravel.log` contains `phase0: queue ok`.

2. **A long job (checks the host doesn't kill a 40-second process):**
   ```
   cd APP && PHP artisan tinker --execute="dispatch(function () { sleep(40); logger()->info('phase0: long job ok'); });" >> storage/logs/phase0.log 2>&1
   ```
   **Pass:** `phase0: long job ok` appears. **Fail:** the line never appears, and the job is retried or ends up in `failed_jobs` because it timed out. That would mean the host kills long processes.

3. **A job that fails:**
   ```
   cd APP && PHP artisan tinker --execute="dispatch(function () { throw new RuntimeException('phase0: expected failure'); });" >> storage/logs/phase0.log 2>&1
   ```
   Wait about 2 minutes for the three tries. Then run this one-off:
   ```
   cd APP && PHP artisan queue:failed >> storage/logs/phase0.log 2>&1
   ```
   **Pass:** the list shows one failed job with `phase0: expected failure`.

4. **An existing queued email.** Request a password reset or a verification email for a test account. **Pass:** the email arrives within about 2 minutes.

5. **Clean up.** Run this one-off:
   ```
   cd APP && PHP artisan queue:flush >> storage/logs/phase0.log 2>&1
   ```
   It removes the failed test job. Check `failed_jobs` first, and run this only if the phase0 job is the only entry there.

**If any step fails:** set `QUEUE_CONNECTION=sync` again, run `config:clear`, and remove the worker cron. That puts the site back as it was. G2 then switches to option B (a small separate worker).

## Step 3: Outbound connections (G3)

Add these as one-off cron jobs. They use PHP's own curl, which is what Laravel uses.

1. **Anthropic:**
   ```
   PHP -r '$c=curl_init("https://api.anthropic.com/v1/models");curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>15]);curl_exec($c);echo "anthropic ",curl_getinfo($c,CURLINFO_HTTP_CODE)," ",curl_error($c),PHP_EOL;' >> APP/storage/logs/phase0.log 2>&1
   ```
   **Pass:** `anthropic 401`. A 401 means the host can reach Anthropic; the request is simply missing a key. `anthropic 0` plus an error means the host blocks outbound connections.

2. **LiveKit**, after the LiveKit project exists:
   ```
   PHP -r '$c=curl_init("https://LKHOST/");curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>15]);curl_exec($c);echo "livekit ",curl_getinfo($c,CURLINFO_HTTP_CODE)," ",curl_error($c),PHP_EOL;' >> APP/storage/logs/phase0.log 2>&1
   ```
   **Pass:** any non-zero HTTP code, for example 200 or 404.

## Step 4: Inbound webhooks (G3)

LiveKit and the transcription agent will `POST` JSON to the site. Some cPanel hosts run ModSecurity, which blocks unfamiliar POST requests before they reach Laravel.

1. From your own computer, run:
   ```powershell
   curl.exe -s -o NUL -w "%{http_code}`n" -X POST "https://HOST/webhooks/phase0-probe" -H "Content-Type: application/json" -d '{\"event\":\"room_started\",\"room\":{\"name\":\"probe\"}}'
   ```
2. Read the result:
   - **Pass:** `404` or `419` (Laravel's own response). The request reached the app.
   - **Fail:** `403` or `406`, usually with a host-branded page. Ask the host to allow POST requests to `/webhooks/*`, or check cPanel → ModSecurity.
3. Once the LiveKit project exists, also send a test webhook to the same URL from the LiveKit Cloud dashboard. Then look for the POST from LiveKit in cPanel → **Raw Access** logs.
4. If a CDN or WAF sits in front of the site (see `docs/production-waf-setup.md`), add a rule that lets `POST /webhooks/*` through without bot challenges or JavaScript checks. LiveKit and the transcription agent are servers, not browsers, so they can't solve a challenge. Laravel still verifies every request's signature.
5. Check that PHP's `bcmath` extension is enabled (cPanel → **Select PHP Version** → Extensions). The LiveKit PHP SDK needs it to decode webhook events.

## Record the results

| Check | Result | Notes |
|---|---|---|
| Cron PHP is 8.3 | | |
| Job succeeds within 2 minutes | | |
| 40-second job survives | | |
| Failed job retries and lands in `failed_jobs` | | |
| Existing queued email arrives | | |
| Anthropic reachable (401) | | |
| LiveKit reachable | | |
| Inbound POST reaches Laravel (404 or 419) | | |
| LiveKit test webhook seen in access log | | |
| CDN or WAF lets `POST /webhooks/*` through (if one is used) | | |
| `bcmath` enabled | | |

G2 is cleared when the first five rows pass. G3 is cleared when the last six rows pass.
