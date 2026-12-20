<?php

declare(strict_types=1);

namespace ksfraser\Wordpress\Woocommerce\Auction\Domain;

/**
 * Provides the Buy-Now link to the product that was cloned to create an auction item.
 *
 * @requirement FR-201
 * @babok FR-201
 */
final class BuyNowLinkProvider
{
    /** @var callable */
    private $findParentProductId;

    /** @var string */
    private $baseUrl;

    /**
     * @param callable $findParentProductId object(product): ?int parent product id
     */
    public function __construct(callable $findParentProductId, string $baseUrl = 'https://store.example.com')
    {
        $this->findParentProductId = $findParentProductId;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function provide(object $auctionProduct): ?BuyNowLink
    {
        $parentId = ($this->findParentProductId)($auctionProduct);

        if ($parentId === null) {
            return null;
        }

        return new BuyNowLink(
            (int) $parentId,
            $this->baseUrl . '/product/' . (int) $parentId,
            'Buy Now'
        );
    }
}
