<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\RecruitmentRequest;
use App\Models\ApprovalPlan;
use Carbon\Carbon;

class CloseExpiredRecruitmentRequests extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'recruitment:close-expired-fptk';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto close FPTKs that have passed 6 months of active (non-hold) time since approval.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = Carbon::now();

        // Approved only — on_hold FPTKs are skipped until unhold
        $fptks = RecruitmentRequest::where('status', RecruitmentRequest::STATUS_APPROVED)
            ->with('holds')
            ->get();

        $closed = 0;
        foreach ($fptks as $fptk) {
            // Find the final approval timestamp based on approval plans
            $approvedAt = ApprovalPlan::where('document_type', 'recruitment_request')
                ->where('document_id', $fptk->id)
                ->where('status', 1) // approved
                ->max('updated_at');

            if (!$approvedAt) {
                continue; // skip if not determinable
            }

            $startedAt = max(Carbon::parse($approvedAt), Carbon::parse($fptk->closures()->max('reopened_at') ?? $approvedAt));
            // Hold intervals after $startedAt extend the deadline (do not count toward 6 months)
            $expiry = $fptk->autoCloseAt($startedAt, $now);
            if ($now->greaterThan($expiry)) {
                $fptk->closeWith('expired');
                $closed++;
                Log::info('Auto-closed FPTK after 6 months active time', [
                    'fptk_id' => $fptk->id,
                    'approved_at' => $approvedAt,
                    'started_at' => $startedAt->toDateTimeString(),
                    'expiry_at' => $expiry->toDateTimeString(),
                    'closed_at' => $now->toDateTimeString(),
                ]);
            }
        }

        $this->info("Closed {$closed} FPTK(s) that exceeded 6 months of active time since approval.");
        return Command::SUCCESS;
    }
}
