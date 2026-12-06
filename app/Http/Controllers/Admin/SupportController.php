<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\Security\SecurityActivityService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    /**
     * Display all customer & merchant support tickets.
     */
    public function index(Request $request): View
    {
        $query = SupportTicket::with(['user', 'business'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'ilike', "%{$search}%")
                  ->orWhere('message', 'ilike', "%{$search}%")
                  ->orWhere('sender_name', 'ilike', "%{$search}%")
                  ->orWhere('sender_email', 'ilike', "%{$search}%");
            });
        }

        $tickets = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => SupportTicket::count(),
            'open' => SupportTicket::where('status', 'open')->count(),
            'in_progress' => SupportTicket::where('status', 'in_progress')->count(),
            'resolved' => SupportTicket::where('status', 'resolved')->count(),
        ];

        return view('admin.support.index', compact('tickets', 'stats'));
    }

    /**
     * Update ticket status or resolution note.
     */
    public function updateStatus(Request $request, SupportTicket $ticket, SecurityActivityService $securityActivity): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:open,in_progress,resolved,closed'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $previousStatus = $ticket->status;
        $updateData = [
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? $ticket->admin_notes,
        ];

        if ($validated['status'] === 'resolved' && !$ticket->resolved_at) {
            $updateData['resolved_at'] = now();
        }

        $ticket->update($updateData);

        $securityActivity->record(
            $request->user(),
            'platform_support_ticket_updated',
            $request,
            [
                'ticket_id' => $ticket->id,
                'previous_status' => $previousStatus,
                'new_status' => $validated['status'],
            ],
            $ticket->business_id
        );

        return back()->with('success', "Ticket '{$ticket->subject}' updated to {$validated['status']}.");
    }
}
