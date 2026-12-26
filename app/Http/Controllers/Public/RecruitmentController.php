<?php

namespace App\Http\Controllers\Public;

use App\Services\Recruitment;
use Inertia\Inertia;
use Inertia\Response;

class RecruitmentController
{
    public function __invoke(): Response
    {
        $url = Recruitment::publicUrl();

        return Inertia::render('Recruitment', [
            'recruitmentOpen' => $url !== null,
            'recruitmentUrl' => $url,
        ]);
    }
}
