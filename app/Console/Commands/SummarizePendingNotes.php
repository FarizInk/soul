<?php

namespace App\Console\Commands;

use App\Jobs\SummarizeLinkJob;
use App\Models\Note;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SummarizePendingNotes extends Command
{
    /**
     * Stop auto-retrying a link after this many fully failed jobs (each job
     * already retries SummarizeLinkJob::$tries times). A manual trigger or a
     * link change still summarizes it.
     */
    public const MAX_FAILURES = 3;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notes:summarize-pending';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch SummarizeLinkJob for notes that have a link but no link_summarize (backstop for failed/missed summarization)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $notes = Note::whereNotNull('link')
            ->where('link', '!=', '')
            ->whereNull('link_summarize')
            ->where('is_public', true) // Auto-summarize only public notes
            ->where('link_summarize_failures', '<', self::MAX_FAILURES)
            ->orderBy('created_at')
            ->get(['id', 'link', 'name']);

        if ($notes->isEmpty()) {
            $this->info('No pending notes to summarize.');

            return Command::SUCCESS;
        }

        $dispatched = 0;
        $skipped = 0;

        foreach ($notes as $note) {
            // Skip if a SummarizeLinkJob is already queued for this note
            $alreadyQueued = DB::table('jobs')
                ->where('payload', 'like', '%SummarizeLinkJob%')
                ->where('payload', 'like', '%'.$note->id.'%')
                ->exists();

            if ($alreadyQueued) {
                $skipped++;

                continue;
            }

            SummarizeLinkJob::dispatch($note->id, $note->link);
            $dispatched++;

            $this->line("Dispatched: <comment>{$note->name}</comment> ({$note->link})");
        }

        $this->newLine();
        $this->info("Done. Dispatched: {$dispatched}, skipped (already queued): {$skipped}.");

        return Command::SUCCESS;
    }
}
