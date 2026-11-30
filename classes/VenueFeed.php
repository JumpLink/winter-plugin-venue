<?php namespace JumpLink\Venue\Classes;

use Event;
use JumpLink\Venue\Models\Faq;
use JumpLink\Venue\Models\Menu;
use JumpLink\Venue\Models\OpeningHours;
use JumpLink\Venue\Models\Settings;

/** The feed of this site: reads the records and hands them to the FeedBuilder. */
class VenueFeed
{
    /** Fired with `[&$feed]` after the feed is built; listeners of other plugins add parts to it. */
    public const EXTEND_EVENT = 'jumplink.venue.extendFeed';

    public static function current(): array
    {
        $settings = Settings::instance();
        $hours = OpeningHours::ordered()->get();

        $feed = FeedBuilder::build(
            [
                'name' => $settings->name,
                'description' => $settings->description,
                'url' => $settings->url,
                'street' => $settings->street,
                'postal_code' => $settings->postal_code,
                'locality' => $settings->locality,
                'time_zone' => $settings->time_zone,
                'language' => $settings->language,
                'currency' => $settings->currency,
            ],
            $hours->where('kind', 'regular')->toArray(),
            $hours->where('kind', 'exception')->toArray(),
            Menu::isActive()->ordered()->get()->toArray(),
            Faq::isActive()->ordered()->get()->toArray()
        );

        return self::extend($feed);
    }

    /**
     * Hands the feed to the listeners of `jumplink.venue.extendFeed` by reference and returns it.
     * `$events` is only for tests: any object with `dispatch($event, array $payload)`; by default
     * the application's `Event::fire` is used.
     */
    public static function extend(array $feed, $events = null): array
    {
        if ($events === null) {
            Event::fire(self::EXTEND_EVENT, [&$feed]);
        } else {
            $events->dispatch(self::EXTEND_EVENT, [&$feed]);
        }

        return $feed;
    }
}
