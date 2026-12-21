<?php

namespace App\Support;

/**
 * SVG path data for the prototype icon set (24x24 stroke icons).
 */
final class Icons
{
    /**
     * @var array<string, string>
     */
    public const PATHS = [
        'chart' => 'M4 20V10M10 20V4M16 20v-7M21 20H3',
        'layers' => 'M12 3l9 5-9 5-9-5 9-5zM3 13l9 5 9-5',
        'users' => 'M16 19v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 17.5V19M10 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7M20 19v-1.5a3.5 3.5 0 0 0-2.5-3.35M15.5 4.2a3.5 3.5 0 0 1 0 6.6',
        'calendar' => 'M4 6.5h16V20H4zM4 10.5h16M8 3.5v4M16 3.5v4',
        'inbox' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM8 12.5l3 3 5-6',
        'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7v5l3 2',
        'home' => 'M4 11l8-7 8 7M6 9.5V20h12V9.5',
        'trophy' => 'M8 4h8v5a4 4 0 0 1-8 0zM8 6H4.5v1.5A3 3 0 0 0 8 10.5M16 6h3.5v1.5a3 3 0 0 1-3.5 3M12 13v4M8.5 20h7',
        'book' => 'M5 4.5h10a3 3 0 0 1 3 3V20H8a3 3 0 0 1-3-3zM5 17a3 3 0 0 1 3-3h10',
        'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4.5 20a7.5 7.5 0 0 1 15 0',
        'menu' => 'M4 7h16M4 12h16M4 17h16',
        'moon' => 'M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z',
        'compass' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM15.5 8.5l-2 5-5 2 2-5z',
        'check' => 'M5 12.5l4.5 4.5L19 7.5',
        'cross' => 'M6 6l12 12M18 6L6 18',
    ];
}
