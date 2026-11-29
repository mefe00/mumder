<?php

/*
 * Only what differs from vendor/blade-ui-kit/blade-icons/config/blade-icons.php.
 *
 * The package registers a dynamic <x-icon> tag. The site's own anonymous component
 * resources/views/components/icon.blade.php uses that name, and a registered component wins
 * over an anonymous one, so the package tag is switched off. Nothing in the panel uses it:
 * Filament renders its icons through svg() and its own <x-filament::icon>.
 */
return [
    'components' => [
        'disabled' => false,
        'default' => false,
    ],
];
