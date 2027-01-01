<?php

namespace App\Http\Controllers;

use App\Models\HrTicket;
use App\Models\HrTicketReply;
use App\Models\User;
use App\Notifications\GenericNotification;
use Illuminate\Http\Request;

/** Tiket layanan HR — pengganti chat WhatsApp yang tercecer: status jelas + batas waktu. */
class HrTicketController extends Controller
{
    private function isHr(Request $r): bool
    {
        return (bool) $r->user()->can('employee-master.edit');
    }

    private function hrUsers()
    {
        return User::whereHas('roles', fn ($q) => $q->whereIn('name', ['hr_manager', 'hr_admin']))->get();
    }

    private function authorizeTicket(Request $r, HrTicket $ticket): void
    {
        abort_unless($this->isHr($r) || $ticket->employee_id === $r->user()->employee?->id, 403);
    }

    public function index(Request $request)
    {
        $me = $request->user()->employee;
        abort_unless($me, 403, __('Akun Anda belum terhubung ke data karyawan.'));

        $tickets = HrTicket::where('employee_id', $me->id)->withCount('replies')->latest()->get();

        return view('tickets.index', ['tickets' => $tickets, 'isHr' => $this->isHr($request)]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->employee, 403, __('Akun Anda belum terhubung ke data karyawan.'));

        return view('tickets.create', ['categories' => HrTicket::$categories, 'preset' => $request->query('kategori')]);
    }

    public function store(Request $request)
    {
        $me = $request->user()->employee;
        abort_unless($me, 403);

        $data = $request->validate([
            'category' => 'required|in:' . implode(',', array_keys(HrTicket::$categories)),
            'subject'  => 'required|string|max:160',
            'body'     => 'required|string|max:4000',
        ]);

        $rule = \App\Models\HrTicketRule::with('assignee')->where('category', $data['category'])->first();
        $ticket = HrTicket::create($data + [
            'employee_id' => $me->id,
            'user_id'     => $request->user()->id,
            'status'      => 'open',
            'due_at'      => now()->addWeekdays(3)->endOfDay(),
            'assigned_to_user_id' => $rule?->assigned_to_user_id,
        ]);

        foreach ($rule?->assignee ? collect([$rule->assignee]) : $this->hrUsers() as $u) {
            $u->notify(new GenericNotification(__('Tiket HR baru'), $me->name . ': ' . $ticket->subject, route('tickets.show', $ticket), 'gd-comment'));
        }

        return redirect()->route('tickets.show', $ticket)->with('status', __('Tiket terkirim. HR akan menjawab paling lambat :d.', ['d' => $ticket->due_at->format('d/m/Y')]));
    }

    public function manage(Request $request)
    {
        abort_unless($this->isHr($request), 403);

        $status = $request->query('status', 'active');
        $q = trim((string) $request->query('q', ''));

        $query = HrTicket::with(['employee:id,name', 'assignee:id,name'])->withCount('replies')
            ->when($status === 'active', fn ($x) => $x->whereIn('status', ['open', 'in_progress']))
            ->when(in_array($status, array_keys(HrTicket::$statuses), true), fn ($x) => $x->where('status', $status))
            ->when($request->filled('kategori'), fn ($x) => $x->where('category', $request->kategori))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('subject', 'like', "%{$q}%")->orWhereHas('employee', fn ($e) => $e->where('name', 'like', "%{$q}%"))))
            ->orderByRaw("FIELD(status,'open','in_progress','resolved','closed')")->orderBy('due_at');

        $counts = HrTicket::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $overdue = HrTicket::whereIn('status', ['open', 'in_progress'])->where('due_at', '<', now())->count();

        return view('tickets.manage', ['tickets' => $query->get(), 'counts' => $counts, 'overdue' => $overdue, 'status' => $status, 'q' => $q, 'kategori' => $request->query('kategori')]);
    }

    public function show(Request $request, HrTicket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        $isHr = $this->isHr($request);
        $ticket->load(['employee:id,name', 'assignee:id,name', 'replies.user:id,name']);
        $replies = $ticket->replies->filter(fn ($r) => $isHr || ! $r->is_internal);

        $macros = $isHr ? \App\Models\HrTicketMacro::where(fn ($q) => $q->whereNull('category')->orWhere('category', $ticket->category))->orderBy('sort_order')->orderBy('title')->get() : collect();

        return view('tickets.show', ['macros' => $macros, 'ticket' => $ticket, 'replies' => $replies, 'isHr' => $isHr, 'isOwner' => $ticket->employee_id === $request->user()->employee?->id]);
    }

    public function reply(Request $request, HrTicket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        $isHr = $this->isHr($request);
        $isOwner = $ticket->employee_id === $request->user()->employee?->id;
        abort_if($ticket->status === 'closed', 422, __('Tiket sudah ditutup.'));

        $data = $request->validate(['body' => 'required|string|max:4000', 'internal' => 'nullable|boolean']);
        $internal = $isHr && ! $isOwner && $request->boolean('internal');

        HrTicketReply::create(['hr_ticket_id' => $ticket->id, 'user_id' => $request->user()->id, 'body' => $data['body'], 'is_internal' => $internal]);

        if ($isHr && ! $isOwner) {
            if (! $ticket->assigned_to_user_id) {
                $ticket->assigned_to_user_id = $request->user()->id;
            }
            if ($ticket->status === 'open') {
                $ticket->status = 'in_progress';
            }
            $ticket->save();
            if (! $internal) {
                $ticket->user?->notify(new GenericNotification(__('HR membalas tiket Anda'), $ticket->subject, route('tickets.show', $ticket), 'gd-comment'));
            }
        } else {
            // Pemilik membalas → buka kembali bila sudah selesai, kabari penanggung jawab/HR.
            if ($ticket->status === 'resolved') {
                $ticket->update(['status' => 'open', 'resolved_at' => null]);
            }
            $to = $ticket->assignee ? collect([$ticket->assignee]) : $this->hrUsers();
            foreach ($to as $u) {
                $u->notify(new GenericNotification(__('Balasan baru di tiket'), $ticket->employee?->name . ': ' . $ticket->subject, route('tickets.show', $ticket), 'gd-comment'));
            }
        }

        return back()->with('status', $internal ? __('Catatan internal disimpan.') : __('Balasan terkirim.'));
    }

    public function status(Request $request, HrTicket $ticket)
    {
        abort_unless($this->isHr($request), 403);
        $data = $request->validate(['status' => 'required|in:open,in_progress,resolved,closed']);

        $ticket->status = $data['status'];
        $ticket->resolved_at = in_array($data['status'], ['resolved', 'closed'], true) ? ($ticket->resolved_at ?? now()) : null;
        if (! $ticket->assigned_to_user_id) {
            $ticket->assigned_to_user_id = $request->user()->id;
        }
        $ticket->save();

        if ($data['status'] === 'resolved') {
            $ticket->user?->notify(new GenericNotification(__('Tiket Anda selesai'), $ticket->subject, route('tickets.show', $ticket), 'gd-check'));
        }

        return back()->with('status', __('Status tiket diperbarui.'));
    }

    public function close(Request $request, HrTicket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        $ticket->update(['status' => 'closed', 'resolved_at' => $ticket->resolved_at ?? now()]);

        return back()->with('status', __('Tiket ditutup.'));
    }
}
