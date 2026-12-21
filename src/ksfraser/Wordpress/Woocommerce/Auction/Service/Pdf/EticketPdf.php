<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Service\Pdf;

/**
 * An e-ticket PDF document.
 *
 * Contains the rendered PDF content ready for email attachment or download.
 *
 * @requirement FR-403
 * @babok FR-403
 */
final class EticketPdf
{
    /** @var string */
    private $content;

    /** @var string */
    private $filename;

    public function __construct(string $content, string $filename)
    {
        if ($content === '') {
            throw new \InvalidArgumentException('PDF content cannot be empty');
        }
        if ($filename === '') {
            throw new \InvalidArgumentException('PDF filename cannot be empty');
        }

        $this->content = $content;
        $this->filename = $filename;
    }

    public function content(): string
    {
        return $this->content;
    }

    public function filename(): string
    {
        return $this->filename;
    }

    public function size(): int
    {
        return strlen($this->content);
    }

    public function base64(): string
    {
        return base64_encode($this->content);
    }

    public function dataUri(): string
    {
        return 'data:application/pdf;base64,' . $this->base64();
    }
}
