<?php

declare(strict_types=1);

namespace Lochmueller\HttpRange\Header;

@trigger_error(
    \sprintf('The "%s" interface is deprecated, use "%s" instead. The alias will be removed in the next major version.', HeaderInterace::class, HeaderInterface::class),
    \E_USER_DEPRECATED
);

// Loading HeaderInterface registers the alias (see HeaderInterface.php).
interface_exists(HeaderInterface::class);

// Declaration for IDEs and static analysis only, never executed.
if (false) { // @phpstan-ignore if.alwaysFalse
    /**
     * Misspelled name of HeaderInterface, kept for backwards compatibility.
     *
     * @deprecated use HeaderInterface instead, will be removed in the next major version
     */
    interface HeaderInterace extends HeaderInterface {}
}
