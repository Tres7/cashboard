<?php

namespace App\Exception;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class ApiProblem extends HttpException
{
    /** @param array<string, list<string>> $errors */
    public function __construct(
        int $status,
        public readonly string $problemCode,
        public readonly string $title,
        string $detail,
        public readonly array $errors = [],
    ) {
        parent::__construct($status, $detail);
    }
}
