<?php
declare(strict_types=1);

final class ExternalApiException extends RuntimeException
{
    public function __construct(
        string $message,
        int $httpStatus = 0,
        public readonly int $curlCode = 0,
        public readonly array $causeCodes = [],
    ) {
        parent::__construct($message, $httpStatus);
    }
}
