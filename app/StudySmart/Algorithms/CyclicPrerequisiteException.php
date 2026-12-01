<?php

declare(strict_types=1);

namespace App\StudySmart\Algorithms;

use RuntimeException;

/**
 * Raised when published topic prerequisites contain a cycle or a self-link (FR-02, Algorithm 1).
 */
final class CyclicPrerequisiteException extends RuntimeException
{
}
