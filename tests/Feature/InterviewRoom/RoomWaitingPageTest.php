<?php

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

require_once dirname(__DIR__, 2).'/Support/InterviewRoomHelpers.php';

beforeEach(function () {
    Queue::fake();
    Mail::fake();
});

test('the waiting page counts down and opens the room by itself, using the server clock', function () {
    [$owner, $applicant, , $interview] = roomPage();
    $this->travelTo($interview->start_at->subHour());

    foreach ([
        $this->actingAs($owner)->get(route('organisations.interviews.room.show', $interview)),
        $this->actingAs($applicant)->get($interview->roomLink()),
    ] as $response) {
        $response->assertOk()
            ->assertSee('data-room-wait', false)
            ->assertSee('data-opens-at="'.$interview->joinWindowOpensAt()->toIso8601String().'"', false)
            ->assertSee('data-server-now="'.now()->toIso8601String().'"', false)
            ->assertSee('data-room-countdown', false)
            ->assertSee('interview-room-wait', false)
            ->assertDontSee('data-interview-room', false);
    }
});

test('after the window closes the page says so, rather than when it opens', function () {
    [$owner, , , $interview] = roomPage();
    $this->travelTo($interview->joinWindowClosesAt()->addMinute());

    $this->actingAs($owner)->get(route('organisations.interviews.room.show', $interview))->assertOk()
        ->assertSee(__('The room for this interview has closed.'))
        ->assertDontSee(__('The room opens at :time', ['time' => '09:45']))
        ->assertDontSee('data-room-wait', false)
        ->assertDontSee('data-interview-room', false);
});
