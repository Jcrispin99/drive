<?php

namespace App\Http\Controllers;

use App\Plan;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    /**
     * What each plan offers and how to pay for Básico.
     */
    public function __invoke(): Response
    {
        return Inertia::render('Plan', [
            'trial' => [
                'days' => config('drive.trial_days'),
                'retentionDays' => Plan::Trial->retentionDays(),
                'storageQuota' => Plan::Trial->storageQuotaBytes(),
            ],
            'basic' => [
                'monthlyPrice' => config('drive.basic.monthly_price'),
                'retentionDays' => Plan::Basic->retentionDays(),
                'storageQuota' => Plan::Basic->storageQuotaBytes(),
                'maxFileMb' => config('drive.max_upload_size_mb'),
            ],
            'contact' => [
                'email' => config('drive.contact.email'),
                'whatsapp' => config('drive.contact.whatsapp'),
            ],
        ]);
    }
}
