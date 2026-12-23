<?php

namespace App\Hub\Connectors;

use App\Hub\Signing\RequestSigner;
use App\Models\Shop;

class ConnectorFactory
{
    public function __construct(private readonly RequestSigner $signer) {}

    public function for(Shop $shop): ShopConnector
    {
        return match ($shop->platform) {
            'prestashop' => new PrestaShopConnector($shop, $this->signer),
            default => throw new ConnectorException("Nessun connettore per la piattaforma {$shop->platform}."),
        };
    }
}
