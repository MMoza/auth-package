<?php

declare(strict_types=1);

namespace PhpAuth\Oidc\Provider;

use PhpAuth\Core\Domain\Identity\ProviderId;
use PhpAuth\Oidc\Exception\ProviderConfigurationException;
use PhpAuth\Oidc\Exception\UnknownProviderException;

/**
 * The providers the application can authenticate against, by identifier.
 */
final class ProviderRegistry
{
    /** @var array<string, OidcProvider> */
    private array $providers = [];

    /**
     * @param iterable<OidcProvider> $providers
     */
    public function __construct(iterable $providers = [])
    {
        foreach ($providers as $provider) {
            $key = $provider->id->toString();

            if (isset($this->providers[$key])) {
                throw new ProviderConfigurationException(sprintf('The provider "%s" is registered twice.', $key));
            }

            $this->providers[$key] = $provider;
        }
    }

    public function get(ProviderId $id): OidcProvider
    {
        return $this->providers[$id->toString()]
            ?? throw new UnknownProviderException(sprintf('The provider "%s" is not registered.', $id->toString()));
    }
}
