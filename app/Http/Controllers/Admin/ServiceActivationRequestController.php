<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Core\ServiceActivationRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceActivationRequestController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', ServiceActivationRequest::STATUS_PENDING_REVIEW);
        abort_unless($status === ServiceActivationRequest::STATUS_PENDING_REVIEW, 404);

        $requests = ServiceActivationRequest::query()
            ->with(['requestedBy', 'tenant', 'product'])
            ->where('status', ServiceActivationRequest::STATUS_PENDING_REVIEW)
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.service-activation-requests.index', compact('requests'));
    }
}
