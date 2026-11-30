<?php namespace JumpLink\Venue\Tests;

use JumpLink\Venue\Classes\FeedBuilder;
use JumpLink\Venue\Classes\VenueFeed;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../classes/FeedBuilder.php';
require_once __DIR__ . '/../classes/VenueFeed.php';

/** Calls listeners the way Winter's dispatcher does: `call_user_func_array($listener, $payload)`. */
class FakeEvents
{
    public array $listeners = [];
    public array $fired = [];

    public function listen(string $event, callable $listener): void
    {
        $this->listeners[$event][] = $listener;
    }

    public function dispatch(string $event, array $payload): void
    {
        $this->fired[] = $event;
        foreach ($this->listeners[$event] ?? [] as $listener) {
            call_user_func_array($listener, $payload);
        }
    }
}

class VenueFeedTest extends TestCase
{
    private function feed(): array
    {
        return FeedBuilder::build(['name' => 'Seaside Rooms', 'time_zone' => 'Europe/Berlin'], [], [], [], []);
    }

    public function testTheEventNameIsTheContract(): void
    {
        $this->assertSame('jumplink.venue.extendFeed', VenueFeed::EXTEND_EVENT);
    }

    public function testListenersAddPartsByReference(): void
    {
        $events = new FakeEvents();
        $events->listen('jumplink.venue.extendFeed', function (array &$feed) {
            $feed['checkinTime'] = '15:00';
            $feed['containsPlace'][] = ['@type' => 'HotelRoom', 'name' => 'Double', 'description' => 'Sea view.'];
        });

        $feed = VenueFeed::extend($this->feed(), $events);

        $this->assertSame(['jumplink.venue.extendFeed'], $events->fired);
        $this->assertSame('Seaside Rooms', $feed['name']);
        $this->assertSame('15:00', $feed['checkinTime']);
        $this->assertSame('Double', $feed['containsPlace'][0]['name']);
    }

    public function testWithoutListenersTheFeedStaysAsBuilt(): void
    {
        $this->assertSame($this->feed(), VenueFeed::extend($this->feed(), new FakeEvents()));
    }
}
