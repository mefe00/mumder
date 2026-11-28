<?php

namespace App\Models\Contracts;

/**
 * A model that can be previewed on the site before it is published.
 *
 * The preview page reads the `title` (or `name`) and `body` attributes, so
 * implementers only need to produce the signed URL, usually via
 * PreviewController::urlFor($this).
 */
interface Previewable
{
    /**
     * Signed URL, valid for 30 minutes.
     */
    public function previewUrl(): string;
}
