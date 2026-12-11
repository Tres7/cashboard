<?php

namespace App\Enum;

enum CategoryKind: string
{
    case INCOME = 'income';
    case EXPENSE = 'expense';
}