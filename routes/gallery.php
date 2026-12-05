<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studeo\IdentityLivewire\Gallery\GalleryController;

Route::middleware('web')->get('identity-livewire-gallery', GalleryController::class)->name('identity-livewire-gallery.index');
