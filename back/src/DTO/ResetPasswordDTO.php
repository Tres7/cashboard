<?php

namespace App\DTO;

use App\Validator\PasswordRequirements;

class ResetPasswordDTO
{
    #[PasswordRequirements]
    public string $newPassword;
}