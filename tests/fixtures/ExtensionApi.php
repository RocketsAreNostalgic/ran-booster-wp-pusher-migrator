<?php

declare(strict_types=1);

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- This fixture must occupy the exact Core namespace to intercept the existing host contract.
namespace RAN\Extension;

final readonly class ExtensionMetadata {

	/**
	 * @param list<string|array{d: string, fill_rule?: 'nonzero'|'evenodd', tone?: 'primary'|'secondary'}>|null $icon_paths
	 */
	public function __construct(
		public ?string $version = null,
		public ?string $homepage_url = null,
		public ?string $support_url = null,
		public ?array $icon_paths = null,
		public string $icon_view_box = '0 0 24 24',
		public ?string $primary_color = null,
		public ?string $secondary_color = null
	) {
	}
}
