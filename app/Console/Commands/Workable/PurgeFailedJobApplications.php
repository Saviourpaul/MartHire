<?php

namespace App\Console\Commands\Workable;

use App\Models\JobApplication;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeFailedJobApplications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'job-applications:purge-failed
                            {--dry-run : Show what would be purged without making changes}
                            {--days= : Override retention days (default from config)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Purge PII payload from failed job applications older than retention period';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $retentionDays = (int) ($this->option('days') ?? config('workable.application.payload_retention_days', 30));
        $dryRun = (bool) $this->option('dry-run');

        $cutoff = now()->subDays($retentionDays);

        // Terminal failure statuses that should have payload purged
        $terminalStatuses = [
            'failed_permanent',
            'failed_credentials',
            'failed_job_closed',
            'failed_retryable',
            'needs_review',
        ];

        $query = JobApplication::withoutGlobalScope(\App\Models\Scopes\OrganizationScope::class)
            ->whereIn('status', $terminalStatuses)
            ->whereNotNull('payload')
            ->where('updated_at', '<', $cutoff);

        $count = $query->count();

        if ($count === 0) {
            $this->info("No failed applications older than {$retentionDays} days to purge.");
            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->info("[DRY RUN] Would purge payload from {$count} failed applications (older than {$retentionDays} days).");
            $this->table(
                ['ID', 'Status', 'Email', 'Updated At'],
                $query->limit(10)->get(['id', 'status', 'email', 'updated_at'])->toArray()
            );
            if ($count > 10) {
                $remaining = $count - 10;
                $this->info("... and {$remaining} more.");
            }
            return self::SUCCESS;
        }

        $disk = Storage::disk(config('workable.application.disk', 'local'));
        $purgedFiles = 0;
        $errors = 0;

        $query->chunkById(100, function ($applications) use ($disk, &$purgedFiles, &$errors): void {
            foreach ($applications as $application) {
                // Delete associated files from storage
                foreach (($application->payload['files'] ?? []) as $ref) {
                    if (isset($ref['path'])) {
                        try {
                            $disk->delete($ref['path']);
                            $purgedFiles++;
                        } catch (\Throwable $e) {
                            $this->warn("Failed to delete file {$ref['path']} for application {$application->id}: {$e->getMessage()}");
                            $errors++;
                        }
                    }
                }

                // Null the payload (PII)
                $application->update(['payload' => null]);
            }
        });

        $this->info("Purged payload from {$count} failed applications ({$purgedFiles} files deleted, {$errors} errors).");

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}