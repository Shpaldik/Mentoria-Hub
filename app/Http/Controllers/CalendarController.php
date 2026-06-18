<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class CalendarController extends Controller
{
    public function saved(Request $request): Response
    {
        $events = $request->user()
            ->savedOpportunities()
            ->whereDate('deadline', '>=', now())
            ->orderBy('deadline')
            ->get()
            ->map(fn (Opportunity $opportunity) => $this->opportunityEvent($opportunity));

        return $this->calendarResponse(__('messages.brand').' deadlines', $events->all(), 'mentoria-deadlines.ics');
    }

    public function opportunity(Opportunity $opportunity): Response
    {
        return $this->calendarResponse(
            $opportunity->title,
            [$this->opportunityEvent($opportunity)],
            Str::slug($opportunity->title).'.ics',
        );
    }

    private function opportunityEvent(Opportunity $opportunity): array
    {
        return [
            'uid' => 'opportunity-'.$opportunity->id.'@mentoria-hub.local',
            'title' => $opportunity->title,
            'description' => trim(strip_tags($opportunity->description."\n\n".$opportunity->requirements)),
            'date' => $opportunity->deadline,
            'url' => route('opportunities.show', $opportunity),
        ];
    }

    /**
     * @param  array<int, array{uid:string,title:string,description:string,date:\DateTimeInterface|string,url:string}>  $events
     */
    private function calendarResponse(string $name, array $events, string $filename): Response
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Mentoria Hub//Deadlines//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->escape($name),
        ];

        foreach ($events as $event) {
            $date = Carbon::parse($event['date']);
            $lines = array_merge($lines, [
                'BEGIN:VEVENT',
                'UID:'.$event['uid'],
                'DTSTAMP:'.now('UTC')->format('Ymd\THis\Z'),
                'DTSTART;VALUE=DATE:'.$date->format('Ymd'),
                'DTEND;VALUE=DATE:'.$date->copy()->addDay()->format('Ymd'),
                'SUMMARY:'.$this->escape($event['title']),
                'DESCRIPTION:'.$this->escape($event['description']),
                'URL:'.$event['url'],
                'BEGIN:VALARM',
                'TRIGGER:-P7D',
                'ACTION:DISPLAY',
                'DESCRIPTION:'.$this->escape(__('messages.calendar_reminder_alarm')),
                'END:VALARM',
                'END:VEVENT',
            ]);
        }

        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function escape(string $value): string
    {
        return str_replace(
            ["\\", ';', ',', "\n", "\r"],
            ['\\\\', '\;', '\,', '\n', ''],
            $value,
        );
    }
}
