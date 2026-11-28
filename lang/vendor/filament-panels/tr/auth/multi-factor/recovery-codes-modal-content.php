<?php

/*
 * Overrides the filament/filament Turkish file, which leaves the connecting word untranslated
 * ("Tüm kodları kopyalamak or indirmek için tıklayın."). Laravel merges this over the package file,
 * so only the changed key is listed; the position is the one the package reads (actions.1).
 */
return [

    'actions' => [
        1 => 'ya da',
    ],

];
