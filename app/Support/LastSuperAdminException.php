<?php

namespace App\Support;

use RuntimeException;

/**
 * Thrown when a change would leave the system without an active super admin.
 */
class LastSuperAdminException extends RuntimeException {}
