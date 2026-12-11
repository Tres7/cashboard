<?php

namespace App\Enum;

use OpenApi\Spec as OA;

#[OA\Schema(type: 'string')]
enum CategoryKind: string
{
    case INCOME = 'income';
    case EXPENSE = 'expense';
}
