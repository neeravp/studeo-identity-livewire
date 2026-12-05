<?php

declare(strict_types=1);

return [

    /*
    | The view that every screen of this package is shown in. The default is the
    | layout of the package (the Vite entries of a standard Laravel application,
    | the toast region, the progress bar rule and Livewire's assets). A host with
    | other entries or another shell names its own view here.
    */
    'layout' => 'identity-livewire::layouts.app',

    /*
    | The list of roles grows with the number of roles: up to this many roles it
    | is a plain table, over it the list has a search, an order and a filter by
    | tier.
    */
    'roles_search_above' => 10,

    /*
    | Over this many roles the list has pages as well, of this many roles each.
    */
    'roles_paginate_above' => 25,

];
