<?php

namespace App\Enum;

/** The value is the folder name inside the private storage. */
enum StorageFolder: string
{
    case Covers = 'covers';
    case Brochures = 'brochures';
    case Cvs = 'cvs';
    case Reports = 'reports';
}
