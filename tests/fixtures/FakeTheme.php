<?php

declare(strict_types=1);

namespace RAN\BoosterWpPusherMigrator\Tests;

/** Shared minimal WP_Theme stand-in for standalone test execution. */
final class FakeTheme {

	public function __construct( private string $stylesheet, private bool $exists ) {
	}

	public function exists(): bool {
		return $this->exists;
	}

	public function get( string $field ): string {
		return 'Name' === $field && 'booster-fixture-theme' === $this->stylesheet ? 'Fixture Theme' : '';
	}
}
