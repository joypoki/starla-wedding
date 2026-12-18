<?php

namespace App\Http\Controllers;

use App\Http\Requests\Event\AssignEventStaffRequest;
use App\Http\Requests\Event\AssignEventVendorRequest;
use App\Http\Requests\Event\StoreChecklistItemRequest;
use App\Http\Requests\Event\StoreRundownItemRequest;
use App\Http\Requests\Event\StoreRundownRequest;
use App\Http\Requests\Event\StoreTimelineRequest;
use App\Models\ChecklistItem;
use App\Models\Event;
use App\Models\EventStaff;
use App\Models\EventVendor;
use App\Models\Rundown;
use App\Models\RundownItem;
use App\Models\Timeline;
use App\Services\EventManagementService;
use App\Services\EventOperationsService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventOperationsController extends Controller
{
    public function __construct(
        protected EventManagementService $eventManager,
        protected EventOperationsService $operations
    ) {}

    // ════════════════════════════════════════════
    //  Team / Wedding Planner Assignment
    // ════════════════════════════════════════════

    public function assignStaff(AssignEventStaffRequest $request, Event $event): RedirectResponse
    {
        $this->authorize('manageTeam', $event);
        $validated = $request->validated();

        try {
            $this->eventManager->assignStaff(
                $event,
                $request->user(),
                (int) $validated['staff_id'],
                $validated['assignment'],
                $validated['status'] ?? 'assigned',
                $request->ip()
            );
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'team'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'team'])
            ->with('status', 'Staf / Wedding Planner berhasil ditugaskan.');
    }

    public function updateStaff(Request $request, Event $event, EventStaff $eventStaff): RedirectResponse
    {
        $this->authorize('manageTeam', $event);

        $validated = $request->validate([
            'assignment' => ['required', 'string', 'max:150'],
            'status'     => ['required', 'string', Rule::in(['assigned', 'active', 'completed'])],
        ]);

        try {
            $this->eventManager->updateStaffAssignment(
                $event,
                $eventStaff,
                $request->user(),
                $validated['assignment'],
                $validated['status'],
                $request->ip()
            );
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'team'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'team'])
            ->with('status', 'Penugasan staf berhasil diperbarui.');
    }

    public function removeStaff(Request $request, Event $event, EventStaff $eventStaff): RedirectResponse
    {
        $this->authorize('manageTeam', $event);

        try {
            $this->eventManager->removeStaff($event, $eventStaff, $request->user(), $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'team'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'team'])
            ->with('status', 'Penugasan staf dilepas dari event.');
    }

    // ════════════════════════════════════════════
    //  Checklist Management
    // ════════════════════════════════════════════

    public function storeChecklist(StoreChecklistItemRequest $request, Event $event): RedirectResponse
    {
        $this->authorize('manageOperations', $event);

        $this->operations->createChecklistItem($event, $request->user(), $request->validated(), $request->ip());

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'checklist'])
            ->with('status', 'Item checklist berhasil ditambahkan.');
    }

    public function updateChecklist(StoreChecklistItemRequest $request, Event $event, ChecklistItem $checklistItem): RedirectResponse
    {
        $this->authorize('manageOperations', $event);

        try {
            $this->operations->updateChecklistItem($event, $checklistItem, $request->user(), $request->validated(), $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'checklist'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'checklist'])
            ->with('status', 'Item checklist berhasil diperbarui.');
    }

    public function destroyChecklist(Request $request, Event $event, ChecklistItem $checklistItem): RedirectResponse
    {
        $this->authorize('manageOperations', $event);

        try {
            $this->operations->deleteChecklistItem($event, $checklistItem, $request->user(), $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'checklist'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'checklist'])
            ->with('status', 'Item checklist dihapus.');
    }

    public function applyChecklistTemplates(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('manageOperations', $event);

        $added = $this->operations->applyTemplates($event, $request->user(), $request->ip());

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'checklist'])
            ->with('status', $added > 0 ? "{$added} checklist dari template berhasil diterapkan." : 'Seluruh template checklist aktif sudah diterapkan.');
    }

    // ════════════════════════════════════════════
    //  Timeline Management
    // ════════════════════════════════════════════

    public function storeTimeline(StoreTimelineRequest $request, Event $event): RedirectResponse
    {
        $this->authorize('manageOperations', $event);

        $this->operations->createTimeline($event, $request->user(), $request->validated(), $request->ip());

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'timeline'])
            ->with('status', 'Aktivitas timeline berhasil ditambahkan.');
    }

    public function updateTimeline(StoreTimelineRequest $request, Event $event, Timeline $timeline): RedirectResponse
    {
        $this->authorize('manageOperations', $event);

        try {
            $this->operations->updateTimeline($event, $timeline, $request->user(), $request->validated(), $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'timeline'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'timeline'])
            ->with('status', 'Aktivitas timeline berhasil diperbarui.');
    }

    public function destroyTimeline(Request $request, Event $event, Timeline $timeline): RedirectResponse
    {
        $this->authorize('manageOperations', $event);

        try {
            $this->operations->deleteTimeline($event, $timeline, $request->user(), $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'timeline'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'timeline'])
            ->with('status', 'Aktivitas timeline dihapus.');
    }

    // ════════════════════════════════════════════
    //  Rundown & Items Management
    // ════════════════════════════════════════════

    public function storeRundown(StoreRundownRequest $request, Event $event): RedirectResponse
    {
        $this->authorize('manageOperations', $event);

        $this->operations->createRundown($event, $request->user(), $request->validated(), $request->ip());

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'rundown'])
            ->with('status', 'Rundown acara berhasil dibuat.');
    }

    public function updateRundown(StoreRundownRequest $request, Event $event, Rundown $rundown): RedirectResponse
    {
        $this->authorize('manageOperations', $event);

        try {
            $this->operations->updateRundown($event, $rundown, $request->user(), $request->validated(), $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'rundown'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'rundown'])
            ->with('status', 'Rundown acara berhasil diperbarui.');
    }

    public function storeRundownItem(StoreRundownItemRequest $request, Event $event, Rundown $rundown): RedirectResponse
    {
        $this->authorize('manageOperations', $event);

        try {
            $this->operations->addRundownItem($event, $rundown, $request->user(), $request->validated(), $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'rundown'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'rundown'])
            ->with('status', 'Item kegiatan rundown berhasil ditambahkan.');
    }

    public function updateRundownItem(StoreRundownItemRequest $request, Event $event, Rundown $rundown, RundownItem $item): RedirectResponse
    {
        $this->authorize('manageOperations', $event);

        try {
            $this->operations->updateRundownItem($event, $rundown, $item, $request->user(), $request->validated(), $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'rundown'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'rundown'])
            ->with('status', 'Item kegiatan rundown berhasil diperbarui.');
    }

    public function destroyRundownItem(Request $request, Event $event, Rundown $rundown, RundownItem $item): RedirectResponse
    {
        $this->authorize('manageOperations', $event);

        try {
            $this->operations->deleteRundownItem($event, $rundown, $item, $request->user(), $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'rundown'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'rundown'])
            ->with('status', 'Item kegiatan rundown dihapus.');
    }

    public function printRundown(Event $event, Rundown $rundown): View
    {
        $this->authorize('printRundown', [$event, $rundown]);

        $rundown->load('items');
        $event->load(['booking.customer.user']);

        return view('events.rundown-print', compact('event', 'rundown'));
    }

    // ════════════════════════════════════════════
    //  Vendor Assignment
    // ════════════════════════════════════════════

    public function assignVendor(AssignEventVendorRequest $request, Event $event): RedirectResponse
    {
        $this->authorize('manageVendors', $event);

        try {
            $this->eventManager->assignVendor($event, $request->user(), $request->validated(), $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'vendors'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'vendors'])
            ->with('status', 'Vendor berhasil ditugaskan ke event.');
    }

    public function updateVendor(Request $request, Event $event, EventVendor $eventVendor): RedirectResponse
    {
        $this->authorize('manageVendors', $event);

        $validated = $request->validate([
            'service_description' => ['nullable', 'string', 'max:1000'],
            'agreed_price'        => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'status'              => ['required', 'string', Rule::in(['assigned', 'confirmed', 'completed'])],
        ]);

        try {
            $this->eventManager->updateVendor($event, $eventVendor, $request->user(), $validated, $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'vendors'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'vendors'])
            ->with('status', 'Penugasan vendor diperbarui.');
    }

    public function removeVendor(Request $request, Event $event, EventVendor $eventVendor): RedirectResponse
    {
        $this->authorize('manageVendors', $event);

        try {
            $this->eventManager->removeVendor($event, $eventVendor, $request->user(), $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('events.show', ['event' => $event, 'tab' => 'vendors'])
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', ['event' => $event, 'tab' => 'vendors'])
            ->with('status', 'Vendor dilepas dari event tanpa menghapus data master vendor.');
    }
}
