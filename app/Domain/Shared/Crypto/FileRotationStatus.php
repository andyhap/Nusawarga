<?php

namespace App\Domain\Shared\Crypto;

enum FileRotationStatus: string
{
    case Rotated = 'rotated';
    case Skipped = 'skipped';
    case Missing = 'missing';
}
