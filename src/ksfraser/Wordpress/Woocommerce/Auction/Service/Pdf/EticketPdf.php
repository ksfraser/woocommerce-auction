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

    /**
     * @param string $content   PDF content
     * @param string $filename  PDF filename
     * @babok FR-403
     * @requirement FR-403
     */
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

    /**
     * Get PDF content.
     *
     * @return string
     * @babok FR-403
     * @requirement FR-403
     */
    public function content(): string
    {
        return $this->content;
    }

    /**
     * Get PDF filename.
     *
     * @return string
     * @babok FR-403
     * @requirement FR-403
     */
    public function filename(): string
    {
        return $this->filename;
    }

    /**
     * Get PDF size in bytes.
     *
     * @return int
     * @babok FR-403
     * @requirement FR-403
     */
    public function size(): int
    {
        return strlen($this->content);
    }

    /**
     * Get PDF content base64-encoded.
     *
     * @return string
     * @babok FR-403
     * @requirement FR-403
     */
    public function base64(): string
    {
        return base64_encode($this->content);
    }

    /**
     * Get PDF content as data URI.
     *
     * @return string
     * @babok FR-403
     * @requirement FR-403
     */
    public function dataUri(): string
    {
        return 'data:application/pdf;base64,' . $this->base64();
    }
}
