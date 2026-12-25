<?php

namespace App\Services;

use App\Models\GoogleCalendarIntegration;
use App\Models\Schedule;
use App\Models\ScheduleEvent;
use Carbon\Carbon;

class GoogleCalendarSyncService
{
    public function __construct(
        private GoogleCalendarIntegration $integration
    ) {}

    /**
     * Sincronización bidireccional: (1) leer de Google y actualizar/crear schedule_events,
     * (2) enviar eventos locales sin google_event_id a Google y actualizar los que sean más recientes localmente.
     *
     * @param int $companyId
     * @param int $userId
     * @param Carbon $timeMin
     * @param Carbon $timeMax
     */
    public function sync(int $companyId, int $userId, Carbon $timeMin, Carbon $timeMax): bool
    {
        if (!$this->integration->is_enabled || (int) $this->integration->user_id !== $userId
            || (int) $this->integration->company_id !== $companyId) {
            return false;
        }

        $service = new GoogleCalendarService($this->integration);
        $schedules = Schedule::query()->forCompany($companyId)
            ->where(fn ($query) => $query->where('owner_id', $userId)
                ->orWhereHas('authorizedUsers', fn ($users) => $users->whereKey($userId)
                    ->where('schedule_user.role', Schedule::ROLE_EDITOR)))
            ->whereNotNull('google_calendar_id')
            ->where('google_calendar_id', '!=', '')
            ->get();

        $complete = true;
        foreach ($schedules as $schedule) {
            try {
                $items = $service->listEvents($schedule->google_calendar_id, $timeMin->toRfc3339String(), $timeMax->toRfc3339String());
                if (!$this->syncSchedule($service, $schedule, $userId, $items)) {
                    $complete = false;
                }
            } catch (\Throwable $e) {
                report($e);
                $complete = false;
            }
        }

        if ($complete) {
            $this->integration->update(['last_synced_at' => now()]);
        }

        return $complete;
    }

    private function syncSchedule(GoogleCalendarService $service, Schedule $schedule, int $userId, array $items): bool
    {
        $calendarId = $schedule->google_calendar_id;
        $companyId = (int) $schedule->company_id;
        $complete = true;
        $seen = [];
        foreach ($items as $item) {
            $id = $item['id'] ?? null;
            if (!$id) {
                $complete = false;
                continue;
            }

            $seen[$id] = true;
            $local = $schedule->events()->forCompany($companyId)
                ->where('google_calendar_id', $calendarId)->where('google_event_id', $id)->first();
            if ($local) {
                $this->reconcile($service, $local, $item);
                continue;
            }

            // El índice global también reserva los identificadores de bajas lógicas.
            if (ScheduleEvent::withTrashed()->where('google_event_id', $id)->exists()) {
                $complete = false;
                continue;
            }
            $this->createScheduleEventFromGoogle($companyId, $schedule->id, $userId, $calendarId, $item);
        }

        foreach ($schedule->events()->forCompany($companyId)->get() as $event) {
            if ($event->google_calendar_id && $event->google_calendar_id !== $calendarId) {
                $complete = false;
                continue;
            }
            if (!$event->google_event_id) {
                $id = $service->createEvent($calendarId, $this->scheduleEventToGooglePayload($event));
                if ($id === '' || ScheduleEvent::withTrashed()->where('google_event_id', $id)->exists()) {
                    $complete = false;
                    continue;
                }
                $event->update(['google_event_id' => $id, 'google_calendar_id' => $calendarId]);
                continue;
            }
            if (!$event->google_calendar_id) {
                $complete = false;
                continue;
            }
            if (isset($seen[$event->google_event_id])) {
                continue;
            }

            // Conservar la comprobación de eventos locales fuera del intervalo inicial.
            $nearby = $service->listEvents($calendarId, $event->starts_at->copy()->subDay()->toRfc3339String(),
                $event->ends_at->copy()->addDay()->toRfc3339String());
            foreach ($nearby as $item) {
                if (($item['id'] ?? null) === $event->google_event_id) {
                    $this->reconcile($service, $event, $item);
                    break;
                }
            }
        }

        return $complete;
    }

    private function reconcile(GoogleCalendarService $service, ScheduleEvent $event, array $item): void
    {
        if (!isset($item['updated']) || !$event->updated_at) {
            return;
        }

        $updated = Carbon::parse($item['updated']);
        if ($updated->gt($event->updated_at)) {
            $this->applyGoogleEventToScheduleEvent($event, $item);
            $event->save();
        } elseif ($event->updated_at->gt($updated)) {
            $service->updateEvent($event->google_calendar_id, $event->google_event_id, $this->scheduleEventToGooglePayload($event));
        }
    }

    private function createScheduleEventFromGoogle(int $companyId, int $scheduleId, int $userId, string $calendarId, array $item): void
    {
        $ev = new ScheduleEvent();
        $ev->company_id = $companyId;
        $ev->schedule_id = $scheduleId;
        $ev->created_by = $userId;
        $ev->google_event_id = $item['id'] ?? null;
        $ev->google_calendar_id = $calendarId;
        $this->applyGoogleEventToScheduleEvent($ev, $item);
        $ev->save();
    }

    private function applyGoogleEventToScheduleEvent(ScheduleEvent $ev, array $item): void
    {
        $ev->title = $item['summary'] ?? '';
        $ev->description = $item['description'] ?? null;
        $ev->location = $item['location'] ?? null;
        $start = $item['start'] ?? [];
        $end = $item['end'] ?? [];
        if (isset($start['dateTime'])) {
            $ev->starts_at = Carbon::parse($start['dateTime']);
            $ev->ends_at = isset($end['dateTime']) ? Carbon::parse($end['dateTime']) : $ev->starts_at->copy()->addHour();
            $ev->all_day = false;
        } else {
            $ev->starts_at = Carbon::parse($start['date'] ?? 'now');
            $ev->ends_at = Carbon::parse($end['date'] ?? $start['date'] ?? 'now');
            $ev->all_day = true;
        }
    }

    private function scheduleEventToGooglePayload(ScheduleEvent $ev): array
    {
        $payload = [
            'summary'     => $ev->title,
            'description' => $ev->description,
            'location'    => $ev->location,
        ];
        if ($ev->all_day) {
            $payload['start'] = ['date' => $ev->starts_at->format('Y-m-d')];
            $payload['end'] = ['date' => $ev->ends_at->format('Y-m-d')];
        } else {
            $payload['start'] = ['dateTime' => $ev->starts_at->toRfc3339String(), 'timeZone' => config('app.timezone', 'Europe/Madrid')];
            $payload['end'] = ['dateTime' => $ev->ends_at->toRfc3339String(), 'timeZone' => config('app.timezone', 'Europe/Madrid')];
        }
        return $payload;
    }
}
