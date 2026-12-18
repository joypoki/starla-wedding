<?php

namespace App\Services;

use App\Models\ChecklistItem;
use App\Models\ChecklistTemplate;
use App\Models\Event;
use App\Models\Rundown;
use App\Models\RundownItem;
use App\Models\Timeline;
use App\Models\User;
use App\Notifications\EventActivityNotification;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class EventOperationsService
{
    public function __construct(
        protected EventManagementService $eventManager
    ) {}

    // ════════════════════════════════════════════
    //  Checklist & Actual Progress
    // ════════════════════════════════════════════

    public function recalculateProgress(Event $event): int
    {
        $total     = $event->checklistItems()->count();
        $completed = $total > 0
            ? $event->checklistItems()->where('status', ChecklistItem::STATUS_COMPLETED)->count()
            : 0;

        $progress = $total > 0 ? (int) round(($completed / $total) * 100) : 0;
        $event->update(['progress' => $progress]);

        return $progress;
    }

    public function createChecklistItem(Event $event, User $actor, array $data, ?string $ipAddress = null): ChecklistItem
    {
        $item = DB::transaction(function () use ($event, $actor, $data, $ipAddress): ChecklistItem {
            $status = $data['status'] ?? ChecklistItem::STATUS_PENDING;

            $item = ChecklistItem::create([
                'event_id'            => $event->id,
                'category'            => $data['category'] ?? null,
                'title'               => $data['title'],
                'description'         => $data['description'] ?? null,
                'due_date'            => $data['due_date'] ?? null,
                'priority'            => $data['priority'] ?? 'medium',
                'assigned_to'         => $data['assigned_to'] ?? null,
                'status'              => $status,
                'notes'               => $data['notes'] ?? null,
                'is_customer_visible' => (bool) ($data['is_customer_visible'] ?? false),
                'completed_at'        => $status === ChecklistItem::STATUS_COMPLETED ? now() : null,
            ]);

            $this->recalculateProgress($event);

            $this->eventManager->recordActivity(
                $event,
                $actor,
                'checklist_created',
                "Checklist baru ditambahkan: '{$item->title}'.",
                customerVisible: $item->is_customer_visible,
                ipAddress: $ipAddress
            );

            return $item->load('assignee');
        });

        if ($item->assignee) {
            $item->assignee->notify(new EventActivityNotification(
                $event,
                'Tugas Checklist Baru',
                "Anda ditugaskan untuk pekerjaan '{$item->title}' pada event {$event->event_name}."
            ));
        }

        return $item;
    }

    public function updateChecklistItem(Event $event, ChecklistItem $item, User $actor, array $data, ?string $ipAddress = null): ChecklistItem
    {
        if ((int) $item->event_id !== (int) $event->id) {
            throw new DomainException('Item checklist tidak sesuai dengan event ini.');
        }

        $wasCompleted = $item->status === ChecklistItem::STATUS_COMPLETED;

        $updated = DB::transaction(function () use ($event, $item, $actor, $data, $ipAddress): ChecklistItem {
            $nextStatus = $data['status'] ?? $item->status;

            $item->update([
                'category'            => $data['category'] ?? $item->category,
                'title'               => $data['title'] ?? $item->title,
                'description'         => $data['description'] ?? $item->description,
                'due_date'            => array_key_exists('due_date', $data) ? $data['due_date'] : $item->due_date,
                'priority'            => $data['priority'] ?? $item->priority,
                'assigned_to'         => array_key_exists('assigned_to', $data) ? $data['assigned_to'] : $item->assigned_to,
                'status'              => $nextStatus,
                'notes'               => array_key_exists('notes', $data) ? $data['notes'] : $item->notes,
                'is_customer_visible' => array_key_exists('is_customer_visible', $data) ? (bool) $data['is_customer_visible'] : $item->is_customer_visible,
                'completed_at'        => $nextStatus === ChecklistItem::STATUS_COMPLETED ? ($item->completed_at ?? now()) : null,
            ]);

            $progress = $this->recalculateProgress($event);

            $this->eventManager->recordActivity(
                $event,
                $actor,
                'checklist_updated',
                "Checklist '{$item->title}' diperbarui ke status '{$item->status}' (Progres: {$progress}%).",
                customerVisible: $item->is_customer_visible,
                ipAddress: $ipAddress
            );

            return $item->fresh('assignee');
        });

        if (! $wasCompleted && $updated->status === ChecklistItem::STATUS_COMPLETED && $event->booking?->customer?->user && $updated->is_customer_visible) {
            $event->booking->customer->user->notify(new EventActivityNotification(
                $event,
                'Checklist Persiapan Selesai',
                "Pekerjaan '{$updated->title}' untuk {$event->event_name} telah selesai."
            ));
        }

        return $updated;
    }

    public function deleteChecklistItem(Event $event, ChecklistItem $item, User $actor, ?string $ipAddress = null): void
    {
        if ((int) $item->event_id !== (int) $event->id) {
            throw new DomainException('Item checklist tidak sesuai dengan event ini.');
        }

        DB::transaction(function () use ($event, $item, $actor, $ipAddress): void {
            $title = $item->title;
            $item->delete();
            $this->recalculateProgress($event);

            $this->eventManager->recordActivity(
                $event,
                $actor,
                'checklist_deleted',
                "Checklist '{$title}' dihapus.",
                customerVisible: false,
                ipAddress: $ipAddress
            );
        });
    }

    /**
     * Apply active ChecklistTemplate records idempotently based on event start_date.
     */
    public function applyTemplates(Event $event, User $actor, ?string $ipAddress = null): int
    {
        $templates = ChecklistTemplate::where('is_active', true)->orderBy('sort_order')->get();
        if ($templates->isEmpty()) {
            return 0;
        }

        return DB::transaction(function () use ($event, $templates, $actor, $ipAddress): int {
            $added = 0;

            foreach ($templates as $template) {
                $exists = ChecklistItem::where('event_id', $event->id)
                    ->where('template_id', $template->id)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $dueDate = $event->start_date
                    ? $event->start_date->copy()->subDays((int) $template->days_before_event)->format('Y-m-d')
                    : null;

                ChecklistItem::create([
                    'event_id'            => $event->id,
                    'template_id'         => $template->id,
                    'category'            => 'Persiapan Awal',
                    'title'               => $template->title,
                    'description'         => $template->description,
                    'due_date'            => $dueDate,
                    'priority'            => 'medium',
                    'status'              => ChecklistItem::STATUS_PENDING,
                    'is_customer_visible' => false,
                ]);
                $added++;
            }

            if ($added > 0) {
                $this->recalculateProgress($event);
                $this->eventManager->recordActivity(
                    $event,
                    $actor,
                    'checklist_templates_applied',
                    "{$added} item checklist dari template ditambahkan ke event.",
                    customerVisible: false,
                    ipAddress: $ipAddress
                );
            }

            return $added;
        });
    }

    // ════════════════════════════════════════════
    //  Timeline
    // ════════════════════════════════════════════

    public function createTimeline(Event $event, User $actor, array $data, ?string $ipAddress = null): Timeline
    {
        $timeline = DB::transaction(function () use ($event, $actor, $data, $ipAddress): Timeline {
            $timeline = Timeline::create([
                'event_id'            => $event->id,
                'assigned_to'         => $data['assigned_to'] ?? null,
                'title'               => $data['title'],
                'description'         => $data['description'] ?? null,
                'start_at'            => $data['start_at'],
                'end_at'              => $data['end_at'] ?? null,
                'status'              => $data['status'] ?? Timeline::STATUS_SCHEDULED,
                'is_customer_visible' => (bool) ($data['is_customer_visible'] ?? false),
            ]);

            $this->eventManager->recordActivity(
                $event,
                $actor,
                'timeline_created',
                "Aktivitas timeline ditambahkan: '{$timeline->title}'.",
                customerVisible: $timeline->is_customer_visible,
                ipAddress: $ipAddress
            );

            return $timeline;
        });

        $this->notifyTeamAndCustomerIfVisible($event, $timeline->is_customer_visible, 'Timeline Diperbarui', "Aktivitas baru pada timeline {$event->event_name}: {$timeline->title}.");

        return $timeline;
    }

    public function updateTimeline(Event $event, Timeline $timeline, User $actor, array $data, ?string $ipAddress = null): Timeline
    {
        if ((int) $timeline->event_id !== (int) $event->id) {
            throw new DomainException('Aktivitas timeline tidak sesuai dengan event ini.');
        }

        $updated = DB::transaction(function () use ($event, $timeline, $actor, $data, $ipAddress): Timeline {
            $timeline->update([
                'assigned_to'         => array_key_exists('assigned_to', $data) ? $data['assigned_to'] : $timeline->assigned_to,
                'title'               => $data['title'] ?? $timeline->title,
                'description'         => array_key_exists('description', $data) ? $data['description'] : $timeline->description,
                'start_at'            => $data['start_at'] ?? $timeline->start_at,
                'end_at'              => array_key_exists('end_at', $data) ? $data['end_at'] : $timeline->end_at,
                'status'              => $data['status'] ?? $timeline->status,
                'is_customer_visible' => array_key_exists('is_customer_visible', $data) ? (bool) $data['is_customer_visible'] : $timeline->is_customer_visible,
            ]);

            $this->eventManager->recordActivity(
                $event,
                $actor,
                'timeline_updated',
                "Aktivitas timeline '{$timeline->title}' diperbarui ({$timeline->status}).",
                customerVisible: $timeline->is_customer_visible,
                ipAddress: $ipAddress
            );

            return $timeline->fresh();
        });

        $this->notifyTeamAndCustomerIfVisible($event, $updated->is_customer_visible, 'Timeline Diperbarui', "Timeline {$event->event_name} diperbarui: {$updated->title}.");

        return $updated;
    }

    public function deleteTimeline(Event $event, Timeline $timeline, User $actor, ?string $ipAddress = null): void
    {
        if ((int) $timeline->event_id !== (int) $event->id) {
            throw new DomainException('Aktivitas timeline tidak sesuai dengan event ini.');
        }

        DB::transaction(function () use ($event, $timeline, $actor, $ipAddress): void {
            $title = $timeline->title;
            $timeline->delete();

            $this->eventManager->recordActivity(
                $event,
                $actor,
                'timeline_deleted',
                "Aktivitas timeline '{$title}' dihapus.",
                customerVisible: false,
                ipAddress: $ipAddress
            );
        });
    }

    // ════════════════════════════════════════════
    //  Rundown & Items
    // ════════════════════════════════════════════

    public function createRundown(Event $event, User $actor, array $data, ?string $ipAddress = null): Rundown
    {
        $rundown = DB::transaction(function () use ($event, $actor, $data, $ipAddress): Rundown {
            $rundown = Rundown::create([
                'event_id'    => $event->id,
                'title'       => $data['title'],
                'description' => $data['description'] ?? null,
                'status'      => $data['status'] ?? Rundown::STATUS_DRAFT,
            ]);

            $this->eventManager->recordActivity(
                $event,
                $actor,
                'rundown_created',
                "Rundown dibuat: '{$rundown->title}' ({$rundown->status}).",
                customerVisible: $rundown->isPublished(),
                ipAddress: $ipAddress
            );

            return $rundown;
        });

        if ($rundown->isPublished()) {
            $this->notifyTeamAndCustomerIfVisible($event, true, 'Rundown Dipublikasikan', "Rundown acara '{$rundown->title}' untuk {$event->event_name} telah dipublikasikan.");
        }

        return $rundown;
    }

    public function updateRundown(Event $event, Rundown $rundown, User $actor, array $data, ?string $ipAddress = null): Rundown
    {
        if ((int) $rundown->event_id !== (int) $event->id) {
            throw new DomainException('Rundown tidak sesuai dengan event ini.');
        }

        $updated = DB::transaction(function () use ($event, $rundown, $actor, $data, $ipAddress): Rundown {
            $rundown->update([
                'title'       => $data['title'],
                'description' => $data['description'] ?? null,
                'status'      => $data['status'],
            ]);

            $this->eventManager->recordActivity(
                $event,
                $actor,
                'rundown_updated',
                "Rundown '{$rundown->title}' diperbarui (status: {$rundown->status}).",
                customerVisible: $rundown->isPublished(),
                ipAddress: $ipAddress
            );

            return $rundown->fresh();
        });

        $this->notifyTeamAndCustomerIfVisible($event, $updated->isPublished(), 'Rundown Diperbarui', "Rundown '{$updated->title}' pada {$event->event_name} telah diperbarui.");

        return $updated;
    }

    public function addRundownItem(Event $event, Rundown $rundown, User $actor, array $data, ?string $ipAddress = null): RundownItem
    {
        if ((int) $rundown->event_id !== (int) $event->id) {
            throw new DomainException('Rundown tidak sesuai dengan event ini.');
        }

        return DB::transaction(function () use ($event, $rundown, $actor, $data, $ipAddress): RundownItem {
            $nextSort = $data['sort_order'] ?? (($rundown->items()->max('sort_order') ?? 0) + 1);

            $item = RundownItem::create([
                'rundown_id'       => $rundown->id,
                'activity'         => $data['activity'],
                'location'         => $data['location'] ?? null,
                'start_time'       => $data['start_time'],
                'end_time'         => $data['end_time'] ?? null,
                'person_in_charge' => $data['person_in_charge'] ?? null,
                'notes'            => $data['notes'] ?? null,
                'sort_order'       => (int) $nextSort,
            ]);

            $this->eventManager->recordActivity(
                $event,
                $actor,
                'rundown_item_added',
                "Kegiatan '{$item->activity}' ditambahkan ke rundown '{$rundown->title}'.",
                customerVisible: $rundown->isPublished(),
                ipAddress: $ipAddress
            );

            return $item;
        });
    }

    public function updateRundownItem(Event $event, Rundown $rundown, RundownItem $item, User $actor, array $data, ?string $ipAddress = null): RundownItem
    {
        if ((int) $rundown->event_id !== (int) $event->id || (int) $item->rundown_id !== (int) $rundown->id) {
            throw new DomainException('Item rundown tidak sesuai dengan event atau rundown ini.');
        }

        return DB::transaction(function () use ($event, $rundown, $item, $actor, $data, $ipAddress): RundownItem {
            $item->update([
                'activity'         => $data['activity'],
                'location'         => $data['location'] ?? null,
                'start_time'       => $data['start_time'],
                'end_time'         => $data['end_time'] ?? null,
                'person_in_charge' => $data['person_in_charge'] ?? null,
                'notes'            => $data['notes'] ?? null,
                'sort_order'       => (int) ($data['sort_order'] ?? $item->sort_order),
            ]);

            $this->eventManager->recordActivity(
                $event,
                $actor,
                'rundown_item_updated',
                "Kegiatan rundown '{$item->activity}' diperbarui.",
                customerVisible: $rundown->isPublished(),
                ipAddress: $ipAddress
            );

            return $item->fresh();
        });
    }

    public function deleteRundownItem(Event $event, Rundown $rundown, RundownItem $item, User $actor, ?string $ipAddress = null): void
    {
        if ((int) $rundown->event_id !== (int) $event->id || (int) $item->rundown_id !== (int) $rundown->id) {
            throw new DomainException('Item rundown tidak sesuai dengan event atau rundown ini.');
        }

        DB::transaction(function () use ($event, $rundown, $item, $actor, $ipAddress): void {
            $activity = $item->activity;
            $item->delete();

            $this->eventManager->recordActivity(
                $event,
                $actor,
                'rundown_item_deleted',
                "Kegiatan '{$activity}' dihapus dari rundown '{$rundown->title}'.",
                customerVisible: false,
                ipAddress: $ipAddress
            );
        });
    }

    protected function notifyTeamAndCustomerIfVisible(Event $event, bool $customerVisible, string $title, string $message): void
    {
        $recipients = collect($event->staff)->filter(fn (User $u) => $u->is_active);
        if ($customerVisible && $event->booking?->customer?->user && $event->booking->customer->user->is_active) {
            $recipients->push($event->booking->customer->user);
        }

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients->unique('id'), new EventActivityNotification($event, $title, $message));
        }
    }
}
