<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain\Event;

/**
 * Immutable result of a check-in attempt.
 *
 * @requirement FR-404
 * @babok FR-404
 */
final class TicketCheckInResult
{
    /** @var bool */
    private $success;

    /** @var Ticket|null */
    private $ticket;

    /** @var string|null */
    private $message;

    /** @var string|null */
    private $errorCode;

    private function __construct(bool $success, ?Ticket $ticket, ?string $message, ?string $errorCode)
    {
        $this->success = $success;
        $this->ticket = $ticket;
        $this->message = $message;
        $this->errorCode = $errorCode;
    }

    /**
     * @param Ticket $ticket
     * @param string $message
     * @return self
     * @babok FR-404
     * @requirement FR-404
     */
    public static function success(Ticket $ticket, string $message = 'Ticket checked in successfully'): self
    {
        return new self(true, $ticket, $message, null);
    }

    /**
     * @param string $message
     * @param string $errorCode
     * @return self
     * @babok FR-404
     * @requirement FR-404
     */
    public static function failure(string $message, string $errorCode = 'unknown'): self
    {
        return new self(false, null, $message, $errorCode);
    }

    /**
     * @return bool
     * @babok FR-404
     * @requirement FR-404
     */
    public function isSuccess(): bool
    {
        return $this->success;
    }

    /**
     * @return ?Ticket
     * @babok FR-404
     * @requirement FR-404
     */
    public function getTicket(): ?Ticket
    {
        return $this->ticket;
    }

    /**
     * @return ?string
     * @babok FR-404
     * @requirement FR-404
     */
    public function getMessage(): ?string
    {
        return $this->message;
    }

    /**
     * @return ?string
     * @babok FR-404
     * @requirement FR-404
     */
    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }
}
