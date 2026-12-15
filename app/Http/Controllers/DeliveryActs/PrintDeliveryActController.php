<?php

declare(strict_types=1);

namespace App\Http\Controllers\DeliveryActs;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAct;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class PrintDeliveryActController extends Controller
{
    /**
     * Show the formal printable view for a delivery act.
     */
    public function __invoke(DeliveryAct $deliveryAct): View
    {
        Gate::authorize('view', $deliveryAct);

        $deliveryAct->load(['project:id,code,name,color', 'creator:id,name']);

        return view('delivery-acts.print', [
            'deliveryAct' => $deliveryAct,
        ]);
    }
}
