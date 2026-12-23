<?php

namespace Tests\Feature\Hub;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    public function test_the_scheduler_reads_the_shops_and_drains_the_queue_every_minute(): void
    {
        $events = collect($this->app->make(Schedule::class)->events());

        $poll = $events->first(fn (Event $event) => str_contains($event->command, 'hub:poll'));
        $worker = $events->first(fn (Event $event) => str_contains($event->command, 'queue:work'));

        $this->assertSame('* * * * *', $poll->expression);
        $this->assertSame('* * * * *', $worker->expression);
        $this->assertStringContainsString('--stop-when-empty', $worker->command);
        $this->assertTrue($worker->withoutOverlapping);
    }

    public function test_the_catalog_examples_are_refreshed_once_a_week_through_the_queue(): void
    {
        $import = collect($this->app->make(Schedule::class)->events())
            ->first(fn (Event $event) => str_contains($event->command, 'hub:import-catalog'));

        $this->assertSame('10 3 * * 0', $import->expression);
        $this->assertStringContainsString('--queue', $import->command);
    }

    public function test_a_reserved_job_is_not_handed_out_again_while_it_can_still_be_running(): void
    {
        $this->assertGreaterThan(900, config('queue.connections.database.retry_after'));
    }
}
