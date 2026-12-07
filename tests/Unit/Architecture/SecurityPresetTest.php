<?php

/*
 * Apps that install the package run Pest's security preset from tests/Arch/StandardTest.php,
 * and the preset also reads the package's own classes.
 */
arch('the package passes the security preset that installed apps run')->preset()->security();
